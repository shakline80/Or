<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Instructor Dashboard • Origin Driving School';

/* --- GET only render --- */
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'instructor') {
    flash_set('error', 'Instructors only.');
    redirect('/auth/login');
}
$u = Auth::user();

$iid = 0;
$stats = [
    'today'     => 0,
    'upcoming'  => 0,
    'completed' => 0,
];
$todays = [];
$upcoming = [];

try {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT instructor_id FROM instructors WHERE user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => (int)($u['id'] ?? $u['user_id'] ?? 0)]);
    $iid = (int)($stmt->fetchColumn() ?: 0);

    if ($iid > 0) {
        // Stats
        $stats['today'] = (int)$pdo->query("SELECT COUNT(*) FROM lessons WHERE instructor_id={$iid} AND DATE(start_time)=CURDATE()")->fetchColumn();
        $stats['upcoming'] = (int)$pdo->query("SELECT COUNT(*) FROM lessons WHERE instructor_id={$iid} AND start_time>NOW() AND status IN ('scheduled','confirmed')")->fetchColumn();
        $stats['completed'] = (int)$pdo->query("SELECT COUNT(*) FROM lessons WHERE instructor_id={$iid} AND status='completed'")->fetchColumn();

        // Today
        $sqlToday = "SELECT l.lesson_id, l.start_time, l.end_time, l.status,
                            s.student_id, u.first_name, u.last_name
                     FROM lessons l
                     JOIN students s ON s.student_id=l.student_id
                     JOIN users u ON u.user_id=s.user_id
                     WHERE l.instructor_id=:iid AND DATE(l.start_time)=CURDATE()
                     ORDER BY l.start_time";
        $st = $pdo->prepare($sqlToday);
        $st->execute([':iid' => $iid]);
        $todays = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Upcoming next 7 days
        $sqlUp = "SELECT l.lesson_id, l.start_time, l.end_time, l.status,
                         s.student_id, u.first_name, u.last_name
                  FROM lessons l
                  JOIN students s ON s.student_id=l.student_id
                  JOIN users u ON u.user_id=s.user_id
                  WHERE l.instructor_id=:iid
                    AND l.start_time BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)
                  ORDER BY l.start_time";
        $st = $pdo->prepare($sqlUp);
        $st->execute([':iid' => $iid]);
        $upcoming = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'instructor/dashboard'); }
}
?>
<h1 class="mb-3">Instructor Dashboard</h1>
<?php require_once __DIR__ . '/../../includes/instructor-nav.php'; instructor_nav('dashboard'); ?>

<div class="row g-3">
  <div class="col-md-4">
    <div class="card text-center">
      <div class="card-body">
        <div class="display-6"><?= (int)$stats['today'] ?></div>
        <div class="text-muted">Lessons Today</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center">
      <div class="card-body">
        <div class="display-6"><?= (int)$stats['upcoming'] ?></div>
        <div class="text-muted">Upcoming (7 days)</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center">
      <div class="card-body">
        <div class="display-6"><?= (int)$stats['completed'] ?></div>
        <div class="text-muted">Completed</div>
      </div>
    </div>
  </div>
</div>

<h5 class="mt-4">Today’s Lessons</h5>
<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr><th>#</th><th>Start</th><th>End</th><th>Student</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($todays as $r): ?>
      <tr>
        <td><?= e((string)$r['lesson_id']) ?></td>
        <td><?= e(substr((string)$r['start_time'], 0, 16)) ?></td>
        <td><?= e(substr((string)$r['end_time'], 0, 16)) ?></td>
        <td><?= e(($r['first_name'] ?? '').' '.($r['last_name'] ?? '')) ?> (#<?= e((string)$r['student_id']) ?>)</td>
        <td><span class="badge text-bg-<?= ($r['status']==='completed')?'success':(($r['status']==='cancelled')?'danger':'secondary') ?>"><?= e(ucfirst((string)$r['status'])) ?></span></td>
      </tr>
    <?php endforeach; if (!$todays): ?>
      <tr><td colspan="5" class="text-muted">No lessons today.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<h5 class="mt-4">Upcoming (Next 7 Days)</h5>
<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr><th>#</th><th>Start</th><th>End</th><th>Student</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($upcoming as $r): ?>
      <tr>
        <td><?= e((string)$r['lesson_id']) ?></td>
        <td><?= e(substr((string)$r['start_time'], 0, 16)) ?></td>
        <td><?= e(substr((string)$r['end_time'], 0, 16)) ?></td>
        <td><?= e(($r['first_name'] ?? '').' '.($r['last_name'] ?? '')) ?> (#<?= e((string)$r['student_id']) ?>)</td>
        <td><span class="badge text-bg-<?= ($r['status']==='completed')?'success':(($r['status']==='cancelled')?'danger':'secondary') ?>"><?= e(ucfirst((string)$r['status'])) ?></span></td>
      </tr>
    <?php endforeach; if (!$upcoming): ?>
      <tr><td colspan="5" class="text-muted">No upcoming lessons.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
