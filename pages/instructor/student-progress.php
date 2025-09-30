<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Student Progress • Origin Driving School';

/* ---------------- POST: optional progress note per student ---------------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_once __DIR__ . '/../../includes/session.php';
    require_once __DIR__ . '/../../includes/functions.php';

    if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'instructor') {
        flash_set('error', 'Instructors only.');
        redirect('/auth/login');
    }
    if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
        flash_set('error', 'Security check failed. Please try again.');
        redirect('/instructor/student-progress');
    }

    $studentId = (int)($_POST['student_id'] ?? 0);
    $note      = trim((string)($_POST['progress_note'] ?? ''));

    if ($studentId <= 0) {
        flash_set('error', 'Invalid student.');
        redirect('/instructor/student-progress');
    }

    try {
        $pdo = Database::pdo();
        // Upsert a simple note into last completed lesson for this student & instructor,
        // or create an instructor_note row if you have a separate table.
        // Here we append to the most recent lesson notes (simple/portable).
        $sql = 'UPDATE lessons SET notes = CONCAT(COALESCE(notes,""), :append)
                WHERE student_id = :sid AND instructor_id = (
                  SELECT i.instructor_id FROM instructors i WHERE i.user_id = :uid LIMIT 1
                )
                ORDER BY end_time DESC
                LIMIT 1';
        $append = "\n[Progress] " . $note . ' (' . date('Y-m-d H:i') . ')';
        $st = $pdo->prepare($sql);
        $st->execute([
            ':append' => $append,
            ':sid'    => $studentId,
            ':uid'    => (int)(Auth::user()['id'] ?? Auth::user()['user_id'] ?? 0),
        ]);
        flash_set('success', 'Progress note saved.');
    } catch (Throwable $e) {
        if (function_exists('log_exception')) { log_exception($e, 'instructor/student-progress POST'); }
        flash_set('error', 'Could not save progress note.');
    }
    redirect('/instructor/student-progress');
    exit;
}

/* ---------------- GET: compute aggregates ---------------- */
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'instructor') {
    flash_set('error', 'Instructors only.');
    redirect('/auth/login');
}
$u = Auth::user();

$iid = 0;
$rows = [];
try {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT instructor_id FROM instructors WHERE user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => (int)($u['id'] ?? $u['user_id'] ?? 0)]);
    $iid = (int)($stmt->fetchColumn() ?: 0);

    if ($iid > 0) {
        // Aggregate by student for this instructor
        $sql = "SELECT s.student_id,
                       u.first_name, u.last_name,
                       COUNT(CASE WHEN l.status='completed' THEN 1 END) AS completed_count,
                       COUNT(CASE WHEN l.status IN ('scheduled','confirmed') THEN 1 END) AS upcoming_count,
                       ROUND(SUM(TIMESTAMPDIFF(MINUTE, l.start_time, l.end_time))/60, 1) AS hours_total
                FROM students s
                JOIN users u ON u.user_id = s.user_id
                LEFT JOIN lessons l ON l.student_id = s.student_id AND l.instructor_id = :iid
                GROUP BY s.student_id, u.first_name, u.last_name
                HAVING completed_count > 0 OR upcoming_count > 0
                ORDER BY u.first_name, u.last_name";
        $st = $pdo->prepare($sql);
        $st->execute([':iid' => $iid]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'instructor/student-progress'); }
}
?>
<h1 class="mb-3">Student Progress</h1>
<?php require_once __DIR__ . '/../../includes/instructor-nav.php'; instructor_nav('student-progress'); ?>

<?php if (!$rows): ?>
  <div class="alert alert-info">No students found with lessons.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead>
        <tr>
          <th>Student</th>
          <th>Completed</th>
          <th>Upcoming</th>
          <th>Total Hours</th>
          <th>Add Progress Note</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e(($r['first_name'] ?? '').' '.($r['last_name'] ?? '')) ?> (#<?= e((string)$r['student_id']) ?>)</td>
            <td><?= e((string)($r['completed_count'] ?? 0)) ?></td>
            <td><?= e((string)($r['upcoming_count'] ?? 0)) ?></td>
            <td><?= e(number_format((float)($r['hours_total'] ?? 0),1)) ?></td>
            <td style="min-width:280px">
              <form method="post" class="d-flex gap-2">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="student_id" value="<?= e((string)$r['student_id']) ?>">
                <input type="text" name="progress_note" class="form-control" placeholder="e.g., Lane changes improving" required>
                <button class="btn btn-sm btn-primary">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
