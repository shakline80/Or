<?php
declare(strict_types=1);

/**
 * AJAX: Check schedule/availability conflicts and suggest next free slots.
 *
 * Input (POST, application/x-www-form-urlencoded or JSON):
 *   - _token           : CSRF token (required)
 *   - instructor_id    : int (required)
 *   - date             : YYYY-MM-DD (required)
 *   - start_time       : HH:MM (24h) (required)
 *   - end_time         : HH:MM (24h) (optional if duration provided)
 *   - duration_minutes : int (optional; if present and end_time missing -> end = start + duration)
 *   - student_id       : int (optional; check student conflicts too)
 *
 * Output (JSON):
 *   {
 *     "ok": true/false,
 *     "message": "...",
 *     "inside_availability": true/false,
 *     "conflicts": {
 *       "instructor": [...],
 *       "student": [...]
 *     },
 *     "suggestions": [
 *       {"start":"YYYY-MM-DD HH:MM","end":"YYYY-MM-DD HH:MM","reason":"next-slot"},
 *       ...
 *     ]
 *   }
 */

use App\Database;

header('Content-Type: application/json; charset=utf-8');

$payload = $_POST;

/* Accept JSON body too */
if (empty($payload)) {
    $raw = file_get_contents('php://input');
    if ($raw) {
        $j = json_decode($raw, true);
        if (is_array($j)) { $payload = $j; }
    }
}

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    // CSRF
    if (!function_exists('csrf_check') || !csrf_check($payload['_token'] ?? '')) {
        echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token.']); exit;
    }

    $iid    = (int)($payload['instructor_id'] ?? 0);
    $date   = trim((string)($payload['date'] ?? ''));
    $stStr  = trim((string)($payload['start_time'] ?? ''));
    $etStr  = trim((string)($payload['end_time'] ?? ''));
    $durMin = (int)($payload['duration_minutes'] ?? 0);
    $sid    = (int)($payload['student_id'] ?? 0);

    if ($iid <= 0 || $date === '' || $stStr === '') {
        echo json_encode(['ok' => false, 'message' => 'Missing required fields.']); exit;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $stStr)) {
        echo json_encode(['ok' => false, 'message' => 'Invalid date/time format.']); exit;
    }
    if ($etStr === '' && $durMin > 0) {
        // compute end from duration
        $startDT = new DateTimeImmutable("$date $stStr:00");
        $endDT   = $startDT->modify("+{$durMin} minutes");
        $etStr   = $endDT->format('H:i');
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $etStr)) {
        echo json_encode(['ok' => false, 'message' => 'End time is required or provide duration_minutes.']); exit;
    }

    $start = new DateTimeImmutable("$date $stStr:00");
    $end   = new DateTimeImmutable("$date $etStr:00");
    if ($start >= $end) {
        echo json_encode(['ok' => false, 'message' => 'Start must be before end.']); exit;
    }

    $pdo = Database::pdo();

    /* -------- 1) Check within recurring availability -------- */
    $dowMap = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
    $dow    = $dowMap[(int)$start->format('N') - 1] ?? 'Mon';

    $stAvail = $pdo->prepare('SELECT start_time, end_time
                              FROM instructor_availability
                              WHERE instructor_id=:iid AND day_of_week=:d
                              LIMIT 1');
    $stAvail->execute([':iid' => $iid, ':d' => $dow]);
    $avail = $stAvail->fetch(PDO::FETCH_ASSOC);

    $insideAvailability = false;
    if ($avail) {
        $aStart = substr((string)$avail['start_time'], 0, 5); // HH:MM
        $aEnd   = substr((string)$avail['end_time'],   0, 5);
        $insideAvailability = ($stStr >= $aStart && $etStr <= $aEnd);
    }

    /* -------- 2) Overlap conflicts (instructor & student) -------- */
    $sSQL = 'SELECT l.lesson_id, l.start_time, l.end_time, l.student_id, l.instructor_id, u.first_name, u.last_name
             FROM lessons l
             LEFT JOIN students s ON s.student_id = l.student_id
             LEFT JOIN users u ON u.user_id = s.user_id
             WHERE %s AND NOT (l.end_time <= :s OR l.start_time >= :e)
             ORDER BY l.start_time
             LIMIT 10';

    // Instructor conflicts
    $stI = $pdo->prepare(sprintf($sSQL, 'l.instructor_id = :iid'));
    $stI->execute([
        ':iid' => $iid,
        ':s'   => $start->format('Y-m-d H:i:s'),
        ':e'   => $end->format('Y-m-d H:i:s'),
    ]);
    $iConf = $stI->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Student conflicts (optional)
    $sConf = [];
    if ($sid > 0) {
        $stS = $pdo->prepare(sprintf($sSQL, 'l.student_id = :sid'));
        $stS->execute([
            ':sid' => $sid,
            ':s'   => $start->format('Y-m-d H:i:s'),
            ':e'   => $end->format('Y-m-d H:i:s'),
        ]);
        $sConf = $stS->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /* -------- 3) Suggest next free slots (same day) -------- */
    $suggestions = [];
    // We search in 15-min increments within any availability windows for that day
    if ($avail) {
        $winStart = new DateTimeImmutable($date . ' ' . substr((string)$avail['start_time'], 0, 8));
        $winEnd   = new DateTimeImmutable($date . ' ' . substr((string)$avail['end_time'],   0, 8));
        $slotLen  = (int)(($end->getTimestamp() - $start->getTimestamp()) / 60); // minutes
        $step     = 15;

        // Helper closure to test a proposed slot
        $slotOk = function(DateTimeImmutable $s, DateTimeImmutable $e) use ($pdo, $iid, $sid): bool {
            // instructor
            $qI = $pdo->prepare('SELECT COUNT(*) FROM lessons
                                 WHERE instructor_id=:iid AND NOT (end_time<=:s OR start_time>=:e)');
            $qI->execute([':iid'=>$iid, ':s'=>$s->format('Y-m-d H:i:s'), ':e'=>$e->format('Y-m-d H:i:s')]);
            if ((int)$qI->fetchColumn() > 0) return false;

            if ($sid > 0) {
                $qS = $pdo->prepare('SELECT COUNT(*) FROM lessons
                                     WHERE student_id=:sid AND NOT (end_time<=:s OR start_time>=:e)');
                $qS->execute([':sid'=>$sid, ':s'=>$s->format('Y-m-d H:i:s'), ':e'=>$e->format('Y-m-d H:i:s')]);
                if ((int)$qS->fetchColumn() > 0) return false;
            }
            return true;
        };

        // Start scanning from requested start or window start, whichever is later
        $cursor = $start > $winStart ? $start : $winStart;
        $limit  = 6; // up to 6 suggestions (e.g., next 1.5 hours at 15-min steps)
        while ($cursor < $winEnd && count($suggestions) < 3) {
            $candEnd = $cursor->modify("+{$slotLen} minutes");
            if ($candEnd <= $winEnd && $slotOk($cursor, $candEnd)) {
                $suggestions[] = [
                    'start'  => $cursor->format('Y-m-d H:i'),
                    'end'    => $candEnd->format('Y-m-d H:i'),
                    'reason' => 'next-slot',
                ];
            }
            $cursor = $cursor->modify("+{$step} minutes");
            if (--$limit <= 0) break;
        }
    }

    echo json_encode([
        'ok' => true,
        'message' => 'Checked.',
        'inside_availability' => (bool)$insideAvailability,
        'conflicts' => [
            'instructor' => array_map(function ($r) {
                return [
                    'lesson_id' => (int)$r['lesson_id'],
                    'start'     => substr((string)$r['start_time'], 0, 16),
                    'end'       => substr((string)$r['end_time'],   0, 16),
                    'student'   => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')),
                    'student_id'=> (int)($r['student_id'] ?? 0),
                ];
            }, $iConf),
            'student' => array_map(function ($r) {
                return [
                    'lesson_id' => (int)$r['lesson_id'],
                    'start'     => substr((string)$r['start_time'], 0, 16),
                    'end'       => substr((string)$r['end_time'],   0, 16),
                    'instructor_id'=> (int)($r['instructor_id'] ?? 0),
                ];
            }, $sConf),
        ],
        'suggestions' => $suggestions,
    ]);
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'ajax/check-availability'); }
    echo json_encode(['ok' => false, 'message' => 'Server error.']);
}
