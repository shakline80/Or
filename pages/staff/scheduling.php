<?php
declare(strict_types=1);

use App\Auth;
use App\Database;
use PDO;

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';

$pageTitle = 'Scheduling • Origin Driving School';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'staff') {
    flash_set('error', 'Staff only.');
    redirect('/auth/login');
}

/* -------- POST: create/cancel lesson -------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
            throw new RuntimeException('Security check failed.');
        }
        $action = (string)($_POST['action'] ?? '');
        $pdo = Database::pdo();

        if ($action === 'create') {
            $studentId    = (int)($_POST['student_id'] ?? 0);
            $instructorId = (int)($_POST['instructor_id'] ?? 0);
            $vehicleId    = (int)($_POST['vehicle_id'] ?? 0);
            $date         = trim((string)($_POST['date'] ?? ''));
            $start        = trim((string)($_POST['start_time'] ?? ''));
            $end          = trim((string)($_POST['end_time'] ?? ''));

            if ($studentId<=0 || $instructorId<=0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date) ||
                !preg_match('/^\d{2}:\d{2}$/',$start) || !preg_match('/^\d{2}:\d{2}$/',$end)) {
                throw new RuntimeException('Please provide all fields with valid formats.');
            }
            if ($start >= $end) { throw new RuntimeException('Start must be before end.'); }

            $startDT = "$date $start:00";
            $endDT   = "$date $end:00";

            // Basic overlap check (instructor)
            $st = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE instructor_id=:iid AND NOT (end_time<=:s OR start_time>=:e)');
            $st->execute([':iid'=>$instructorId, ':s'=>$startDT, ':e'=>$endDT]);
            if ((int)$st->fetchColumn() > 0) {
                throw new RuntimeException('Instructor is not available for the selected time.');
            }
            // Basic overlap check (student)
            $st = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE student_id=:sid AND NOT (end_time<=:s OR start_time>=:e)');
            $st->execute([':sid'=>$studentId, ':s'=>$startDT, ':e'=>$endDT]);
            if ((int)$st->fetchColumn() > 0) {
                throw new RuntimeException('Student has a conflicting lesson.');
            }

            $ins = $pdo->prepare('INSERT INTO lessons
                (student_id, instructor_id, vehicle_id, course_id, start_time, end_time, status, created_at, updated_at)
                VALUES (:sid,:iid,:vid,NULL,:st,:et,"scheduled",NOW(),NOW())');
            $ins->execute([':sid'=>$studentId, ':iid'=>$instructorId, ':vid'=>$vehicleId ?: null, ':st'=>$startDT, ':et'=>$endDT]);

            flash_set('success', 'Lesson created.');
        } elseif ($action === 'cancel') {
            $lessonId = (int)($_POST['lesson_id'] ?? 0);
            if ($lessonId <= 0) { throw new RuntimeException('Invalid lesson.'); }
            $pdo->prepare('UPDATE lessons SET status="cancelled", updated_at=NOW() WHERE lesson_id=:lid')->execute([':lid'=>$lessonId]);
            flash_set('success', 'Lesson cancelled.');
        } else {
            throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $e) {
        if (function_exists('log_exception')) { log_exception($e, 'staff/scheduling POST'); }
        flash_set('error', $e->getMessage());
    }
    redirect('/staff/scheduling');
    exit;
}

/* -------- GET: data -------- */
$students    = [];
$instructors = [];
$vehicles    = [];
$upcoming    = [];

try {
    $pdo = Database::pdo();
    $students = $pdo->query('SELECT s.student_id, u.first_name, u.last_name FROM students s JOIN users u ON u.user_id=s.user_id ORDER BY u.first_name, u.last_name')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $instructors = $pdo->query('SELECT i.instructor_id, u.first_name, u.last_name FROM instructors i JOIN users u ON u.user_id=i.user_id ORDER BY u.first_name, u.last_name')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $vehicles = $pdo->query('SELECT vehicle_id, make, model, plate_number FROM vehicles ORDER BY make, model')->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $st = $pdo->query("SELECT l.lesson_id, l.start_time, l.end_time, l.status,
                              su.first_name sf, su.last_name sl, iu.first_name ifn, iu.last_name iln
                       FROM lessons l
                       JOIN students s ON s.student_id=l.student_id
                       JOIN users su ON su.user_id=s.user_id
                       JOIN instructors i ON i.instructor_id=l.instructor_id
                       JOIN users iu ON iu.user_id=i.user_id
                       WHERE l.start_time >= DATE_SUB(NOW(), INTERVAL 1 DAY)
                       ORDER BY l.start_time ASC
                       LIMIT 50");
    $upcoming = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'staff/scheduling GET'); }
}

require_once __DIR__ . '/../../includes/header.php';
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
?>
<h1 class="mb-3">Scheduling</h1>
<?php require_once __DIR__ . '/../../includes/staff-nav.php'; staff_nav('scheduling'); ?>

<div class="card mb-4">
  <div class="card-body">
    <h5 class="card-title">Create Lesson</h5>
    <form method="post" class="row g-2 needs-validation" novalidate>
      <?= function_exists('csrf_field') ? csrf_field() : '' ?>
      <input type="hidden" name="action" value="create">
      <div class="col-md-4">
        <label class="form-label">Student</label>
        <select name="student_id" class="form-select" required>
          <option value="">Select student…</option>
          <?php foreach ($students as $s): ?>
            <option value="<?= e((string)$s['student_id']) ?>"><?= e(($s['first_name']??'').' '.($s['last_name']??'')) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Select a student.</div>
      </div>
      <div class="col-md-4">
        <label class="form-label">Instructor</label>
        <select name="instructor_id" class="form-select" required>
          <option value="">Select instructor…</option>
          <?php foreach ($instructors as $i): ?>
            <option value="<?= e((string)$i['instructor_id']) ?>"><?= e(($i['first_name']??'').' '.($i['last_name']??'')) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Select an instructor.</div>
      </div>
      <div class="col-md-4">
        <label class="form-label">Vehicle (optional)</label>
        <select name="vehicle_id" class="form-select">
          <option value="0">—</option>
          <?php foreach ($vehicles as $v): ?>
            <option value="<?= e((string)$v['vehicle_id']) ?>"><?= e($v['make'].' '.$v['model'].' ('.$v['plate_number'].')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Date</label>
        <input type="date" name="date" class="form-control" required>
        <div class="invalid-feedback">Provide a date.</div>
      </div>
      <div class="col-md-3">
        <label class="form-label">Start</label>
        <input type="time" name="start_time" class="form-control" required>
        <div class="invalid-feedback">Provide start time.</div>
      </div>
      <div class="col-md-3">
        <label class="form-label">End</label>
        <input type="time" name="end_time" class="form-control" required>
        <div class="invalid-feedback">Provide end time.</div>
      </div>
      <div class="col-12"><button class="btn btn-primary mt-1">Create</button></div>
    </form>
  </div>
</div>

<h5 class="mb-2">Upcoming / Recent Lessons</h5>
<div class="table-responsive">
  <table class="table table-compact align-middle">
    <thead><tr><th>#</th><th>Start</th><th>End</th><th>Student</th><th>Instructor</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($upcoming as $l): ?>
        <tr>
          <td><?= e((string)$l['lesson_id']) ?></td>
          <td><?= e(substr((string)$l['start_time'],0,16)) ?></td>
          <td><?= e(substr((string)$l['end_time'],0,16)) ?></td>
          <td><?= e(($l['sf']??'').' '.($l['sl']??'')) ?></td>
          <td><?= e(($l['ifn']??'').' '.($l['iln']??'')) ?></td>
          <td><span class="status-badge status-<?= e((string)($l['status'] ?? 'scheduled')) ?>"><?= e(ucfirst((string)($l['status'] ?? 'scheduled'))) ?></span></td>
          <td>
            <?php if (($l['status'] ?? '') !== 'cancelled'): ?>
              <form method="post" class="d-inline">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="lesson_id" value="<?= e((string)$l['lesson_id']) ?>">
                <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Cancel this lesson?')">Cancel</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; if (!$upcoming): ?>
        <tr><td colspan="7" class="text-muted">No lessons to show.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
(function(){
  'use strict';
  const forms = document.querySelectorAll('.needs-validation');
  Array.prototype.slice.call(forms).forEach(f=>{
    f.addEventListener('submit', e=>{
      if(!f.checkValidity()){ e.preventDefault(); e.stopPropagation(); }
      f.classList.add('was-validated');
    }, false);
  });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
