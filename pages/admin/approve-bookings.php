<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Approve Bookings • Origin Driving School';

/* ---------- Access guard ---------- */
if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'admin') {
    function_exists('flash_set') && flash_set('error', 'Admins only.');
    function_exists('redirect') ? redirect('/auth/login') : http_response_code(403);
    exit;
}

/* ---------- Helpers ---------- */
if (!function_exists('e')) {
    function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

$ok = null;
$err = null;

try {
    $pdo = Database::pdo();
} catch (Throwable $e) {
    $err = 'Database connection error.';
}

/* ---------- Fetch lists for selects ---------- */
$instructors = [];
$vehicles    = [];
$courses     = [];

if (!$err) {
    try {
        $instructors = $pdo->query("SELECT i.instructor_id, u.first_name, u.last_name
                                    FROM instructors i
                                    JOIN users u ON u.user_id=i.user_id
                                    WHERE i.status='active'
                                    ORDER BY u.first_name, u.last_name")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $vehicles = $pdo->query("SELECT vehicle_id, make, model, plate_number, status
                                 FROM vehicles
                                 WHERE status IN ('active','maintenance')
                                 ORDER BY status DESC, make, model")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $courses  = $pdo->query("SELECT course_id, name, duration_minutes
                                 FROM courses
                                 WHERE is_active=1
                                 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        $err = 'Failed to load lists.';
    }
}

/* ---------- Approve/Reject actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$err) {
    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        $err = 'Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'reject') {
                $bid = (int)($_POST['booking_id'] ?? 0);
                if ($bid <= 0) throw new RuntimeException('Invalid booking.');
                $st = $pdo->prepare("UPDATE bookings SET status='rejected' WHERE booking_id=:id");
                $st->execute([':id' => $bid]);
                $ok = 'Booking rejected.';
            } elseif ($action === 'approve') {
                // Inputs
                $bid          = (int)($_POST['booking_id'] ?? 0);
                $studentId    = (int)($_POST['student_id'] ?? 0);
                $instructorId = (int)($_POST['instructor_id'] ?? 0);
                $vehicleId    = (int)($_POST['vehicle_id'] ?? 0);
                $courseId     = (int)($_POST['course_id'] ?? 0);
                $startRaw     = trim((string)($_POST['start_time'] ?? ''));
                $endRaw       = trim((string)($_POST['end_time'] ?? ''));
                $notes        = trim((string)($_POST['notes'] ?? ''));

                if ($bid <= 0 || $studentId <= 0 || $instructorId <= 0 || $startRaw === '' || $endRaw === '') {
                    throw new RuntimeException('Missing required fields.');
                }

                try {
                    $start = new DateTimeImmutable($startRaw);
                    $end   = new DateTimeImmutable($endRaw);
                    if ($start >= $end) throw new RuntimeException('Start must be before end.');
                } catch (Throwable $e) {
                    throw new RuntimeException('Invalid datetime format.');
                }

                // Validate booking exists & is pending
                $st = $pdo->prepare("SELECT status FROM bookings WHERE booking_id=:id");
                $st->execute([':id' => $bid]);
                $stRow = $st->fetch(PDO::FETCH_ASSOC);
                if (!$stRow || ($stRow['status'] ?? '') !== 'pending') {
                    throw new RuntimeException('Booking is not pending or does not exist.');
                }

                // Conflict checks: instructor and student
                $st = $pdo->prepare('SELECT COUNT(*) FROM lessons
                                     WHERE instructor_id=:iid AND NOT (end_time<=:s OR start_time>=:e)');
                $st->execute([':iid' => $instructorId, ':s' => $start->format('Y-m-d H:i:s'), ':e' => $end->format('Y-m-d H:i:s')]);
                if ((int)$st->fetchColumn() > 0) {
                    throw new RuntimeException('Instructor is busy during this period.');
                }

                $st = $pdo->prepare('SELECT COUNT(*) FROM lessons
                                     WHERE student_id=:sid AND NOT (end_time<=:s OR start_time>=:e)');
                $st->execute([':sid' => $studentId, ':s' => $start->format('Y-m-d H:i:s'), ':e' => $end->format('Y-m-d H:i:s')]);
                if ((int)$st->fetchColumn() > 0) {
                    throw new RuntimeException('Student has a conflicting lesson.');
                }

                // Create lesson & mark booking approved
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare('INSERT INTO lessons
                        (student_id,instructor_id,vehicle_id,course_id,start_time,end_time,status,notes,created_at)
                        VALUES (:sid,:iid,:vid,:cid,:st,:et,"scheduled",:nt,NOW())');
                    $stmt->execute([
                        ':sid' => $studentId,
                        ':iid' => $instructorId,
                        ':vid' => $vehicleId ?: null,
                        ':cid' => $courseId ?: null,
                        ':st'  => $start->format('Y-m-d H:i:s'),
                        ':et'  => $end->format('Y-m-d H:i:s'),
                        ':nt'  => $notes,
                    ]);
                    $lessonId = (int)$pdo->lastInsertId();

                    $st = $pdo->prepare("UPDATE bookings SET status='approved' WHERE booking_id=:id");
                    $st->execute([':id' => $bid]);

                    $pdo->commit();
                    $ok = "Booking approved and lesson #{$lessonId} created.";
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    throw $e;
                }
            }
        } catch (Throwable $e) {
            $err = $e->getMessage() ?: 'Operation failed.';
        }
    }
}

/* ---------- Fetch pending (and recent) bookings ---------- */
$tz = new DateTimeZone(date_default_timezone_get() ?: 'Australia/Sydney');
$pending = [];
$recent  = [];

if (!$err) {
    try {
        $sqlP = "SELECT b.booking_id, b.student_id, b.instructor_id, b.desired_time, b.status, b.created_at,
                        su.first_name AS s_first, su.last_name AS s_last
                 FROM bookings b
                 JOIN students s ON s.student_id=b.student_id
                 JOIN users su ON su.user_id=s.user_id
                 WHERE b.status='pending'
                 ORDER BY b.created_at ASC
                 LIMIT 200";
        $pending = $pdo->query($sqlP)->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $sqlR = "SELECT b.booking_id, b.student_id, b.instructor_id, b.desired_time, b.status, b.created_at,
                        su.first_name AS s_first, su.last_name AS s_last
                 FROM bookings b
                 JOIN students s ON s.student_id=b.student_id
                 JOIN users su ON su.user_id=s.user_id
                 WHERE b.status IN ('approved','rejected')
                 ORDER BY b.created_at DESC
                 LIMIT 50";
        $recent = $pdo->query($sqlR)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        $err = 'Failed to load bookings.';
    }
}

?>
<h1 class="mb-3">Approve Bookings</h1>

<?php if ($ok): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<?php if ($pending): ?>
  <div class="card mb-4">
    <div class="card-header fw-semibold">Pending Requests</div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Student</th>
              <th>Requested</th>
              <th>Approve</th>
              <th>Reject</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pending as $b): ?>
              <?php
                $desired = $b['desired_time'] ? (new DateTimeImmutable((string)$b['desired_time']))->setTimezone($tz)->format('Y-m-d H:i') : '-';
                $studentName = trim(($b['s_first'] ?? '').' '.($b['s_last'] ?? ''));
              ?>
              <tr>
                <td><?= e((string)$b['booking_id']) ?></td>
                <td><?= e($studentName) ?> (ID <?= e((string)$b['student_id']) ?>)</td>
                <td><?= e($desired) ?></td>
                <td style="min-width:420px;">
                  <form method="post" class="row g-2 align-items-end">
                    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="booking_id" value="<?= e((string)$b['booking_id']) ?>">
                    <input type="hidden" name="student_id" value="<?= e((string)$b['student_id']) ?>">
                    <div class="col-md-3">
                      <label class="form-label">Instructor</label>
                      <select class="form-select" name="instructor_id" required>
                        <option value="">Select…</option>
                        <?php foreach ($instructors as $i): ?>
                          <option value="<?= e((string)$i['instructor_id']) ?>">
                            <?= e(($i['first_name'] ?? '').' '.($i['last_name'] ?? '')) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-2">
                      <label class="form-label">Vehicle</label>
                      <select class="form-select" name="vehicle_id">
                        <option value="">(none)</option>
                        <?php foreach ($vehicles as $v): ?>
                          <option value="<?= e((string)$v['vehicle_id']) ?>">
                            <?= e(($v['make'] ?? '').' '.($v['model'] ?? '').' '.$v['plate_number']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-2">
                      <label class="form-label">Course</label>
                      <select class="form-select" name="course_id">
                        <option value="">(none)</option>
                        <?php foreach ($courses as $c): ?>
                          <option value="<?= e((string)$c['course_id']) ?>">
                            <?= e($c['name'] ?? '') ?><?= isset($c['duration_minutes']) ? ' · '.(int)$c['duration_minutes'].'m' : '' ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-2">
                      <label class="form-label">Start</label>
                      <input type="datetime-local" class="form-control" name="start_time"
                             value="<?= e($b['desired_time'] ? (new DateTimeImmutable((string)$b['desired_time']))->format('Y-m-d\TH:i') : '') ?>" required>
                    </div>
                    <div class="col-md-2">
                      <label class="form-label">End</label>
                      <input type="datetime-local" class="form-control" name="end_time" required>
                    </div>
                    <div class="col-md-12">
                      <input type="text" class="form-control" name="notes" placeholder="Notes (optional)">
                    </div>
                    <div class="col-md-12">
                      <button class="btn btn-sm btn-success">Approve & Create Lesson</button>
                    </div>
                  </form>
                </td>
                <td>
                  <form method="post" onsubmit="return confirm('Reject this booking?');">
                    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="booking_id" value="<?= e((string)$b['booking_id']) ?>">
                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php else: ?>
  <div class="alert alert-info">No pending booking requests.</div>
<?php endif; ?>

<div class="card">
  <div class="card-header fw-semibold">Recent Decisions</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Student</th>
            <th>Requested</th>
            <th>Status</th>
            <th>When</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recent as $b): ?>
            <?php
              $desired = $b['desired_time'] ? (new DateTimeImmutable((string)$b['desired_time']))->setTimezone($tz)->format('Y-m-d H:i') : '-';
              $studentName = trim(($b['s_first'] ?? '').' '.($b['s_last'] ?? ''));
            ?>
            <tr>
              <td><?= e((string)$b['booking_id']) ?></td>
              <td><?= e($studentName) ?> (ID <?= e((string)$b['student_id']) ?>)</td>
              <td><?= e($desired) ?></td>
              <td>
                <?php $st=(string)($b['status'] ?? ''); ?>
                <span class="badge text-bg-<?= $st==='approved'?'success':($st==='rejected'?'danger':'secondary') ?>">
                  <?= e(ucfirst($st)) ?>
                </span>
              </td>
              <td><?= e((string)$b['created_at']) ?></td>
            </tr>
          <?php endforeach; if (!$recent): ?>
            <tr><td colspan="5" class="text-muted">No recent approvals/rejections.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
