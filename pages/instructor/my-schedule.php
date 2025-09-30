<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'My Schedule • Origin Driving School';

/* --- GET only render --- */
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'instructor') {
    flash_set('error', 'Instructors only.');
    redirect('/auth/login');
}
$u = Auth::user();

$iid = 0;
$lessons = [];

try {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT instructor_id FROM instructors WHERE user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => (int)($u['id'] ?? $u['user_id'] ?? 0)]);
    $iid = (int)($stmt->fetchColumn() ?: 0);

    if ($iid > 0) {
        $sql = 'SELECT l.lesson_id, l.start_time, l.end_time, l.status, l.notes,
                       s.student_id, su.first_name, su.last_name
                FROM lessons l
                JOIN students s ON s.student_id = l.student_id
                JOIN users su    ON su.user_id = s.user_id
                WHERE l.instructor_id = :iid
                ORDER BY l.start_time DESC
                LIMIT 100';
        $st = $pdo->prepare($sql);
        $st->execute([':iid' => $iid]);
        $lessons = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'instructor/my-schedule'); }
}
?>
<h1 class="mb-3">My Schedule</h1>
<?php require_once __DIR__ . '/../../includes/instructor-nav.php'; instructor_nav('schedule'); ?>

<?php if (!$lessons): ?>
  <div class="alert alert-info mt-2">No lessons found.</div>
<?php else: ?>
  <div class="table-responsive mt-2">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>#</th><th>Date</th><th>Start</th><th>End</th><th>Student</th><th>Status</th><th>Notes</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($lessons as $l): ?>
        <tr>
          <td><?= e((string)$l['lesson_id']) ?></td>
          <td><?= e(substr((string)$l['start_time'], 0, 10)) ?></td>
          <td><?= e(substr((string)$l['start_time'], 11, 5)) ?></td>
          <td><?= e(substr((string)$l['end_time'],   11, 5)) ?></td>
          <td><?= e(($l['first_name'] ?? '').' '.($l['last_name'] ?? '')) ?> (#<?= e((string)$l['student_id']) ?>)</td>
          <td>
            <?php $st = (string)($l['status'] ?? 'scheduled'); ?>
            <span class="badge text-bg-<?= $st==='completed'?'success':($st==='cancelled'?'danger':'secondary') ?>">
              <?= e(ucfirst($st)) ?>
            </span>
          </td>
          <td style="max-width:260px"><?= e((string)($l['notes'] ?? '')) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
