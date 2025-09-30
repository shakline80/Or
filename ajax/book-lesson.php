<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/_bootstrap.php';

$u = require_role(['admin','staff','instructor','student']);
$r = request_data();

require_fields($r, ['student_id','instructor_id','start_time','end_time']);

$studentId    = (int)$r['student_id'];
$instructorId = (int)$r['instructor_id'];
$vehicleId    = isset($r['vehicle_id']) ? (int)$r['vehicle_id'] : 0;
$courseId     = isset($r['course_id'])  ? (int)$r['course_id']  : 0;
$notes        = (string)($r['notes'] ?? '');

try {
    $start = new DateTimeImmutable($r['start_time']);
    $end   = new DateTimeImmutable($r['end_time']);
    if ($start >= $end) json_fail('Start must be before end', 'VALIDATION');
} catch (Throwable $e) {
    json_fail('Invalid datetime format', 'VALIDATION');
}

// Student self-booking guard
$role = $u['role'] ?? ($u['user_type'] ?? '');
if ($role === 'student') {
    $pdoTmp = Database::pdo();
    $st = $pdoTmp->prepare('SELECT s.student_id FROM students s JOIN users u ON u.user_id=s.user_id WHERE u.user_id=:uid LIMIT 1');
    $st->execute(['uid' => (int)($u['id'] ?? $u['user_id'] ?? 0)]);
    $mySid = (int)($st->fetchColumn() ?: 0);
    if ($mySid !== $studentId) {
        json_fail('Students may only book for themselves.', 'FORBIDDEN', 403);
    }
}

$pdo = Database::pdo();

// Conflicts
$st = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE instructor_id=:iid AND NOT (end_time<=:s OR start_time>=:e)');
$st->execute(['iid'=>$instructorId,'s'=>$start->format('Y-m-d H:i:s'),'e'=>$end->format('Y-m-d H:i:s')]);
if ((int)$st->fetchColumn() > 0) json_fail('Instructor is busy during this time.', 'CONFLICT');

$st = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE student_id=:sid AND NOT (end_time<=:s OR start_time>=:e)');
$st->execute(['sid'=>$studentId,'s'=>$start->format('Y-m-d H:i:s'),'e'=>$end->format('Y-m-d H:i:s')]);
if ((int)$st->fetchColumn() > 0) json_fail('Student has another lesson during this time.', 'CONFLICT');

// Create lesson
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('INSERT INTO lessons
        (student_id,instructor_id,vehicle_id,course_id,start_time,end_time,status,notes,created_at)
        VALUES (:sid,:iid,:vid,:cid,:st,:et,"scheduled",:nt,NOW())');
    $stmt->execute([
        'sid'=>$studentId,
        'iid'=>$instructorId,
        'vid'=>$vehicleId ?: null,
        'cid'=>$courseId ?: null,
        'st'=>$start->format('Y-m-d H:i:s'),
        'et'=>$end->format('Y-m-d H:i:s'),
        'nt'=>$notes,
    ]);
    $lessonId = (int)$pdo->lastInsertId();
    $pdo->commit();

    if (function_exists('log_access')) {
        log_access("lesson created id={$lessonId}; student_id={$studentId}; instructor_id={$instructorId}");
    }

    json_ok(['lesson_id' => $lessonId], 201);
} catch (Throwable $e) {
    $pdo->rollBack();
    if (function_exists('log_exception')) { log_exception($e, 'book-lesson'); }
    json_fail('Failed to create lesson', 'SERVER_ERROR', 500);
}
