<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'Admin Dashboard • Origin Driving School';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'admin') {
    function_exists('flash_set') && flash_set('error', 'Admins only.');
    function_exists('redirect') ? redirect('/auth/login') : http_response_code(403);
    exit;
}

if (!function_exists('e')) {
    function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

$tz = new DateTimeZone(date_default_timezone_get() ?: 'Australia/Sydney');
$now = new DateTimeImmutable('now', $tz);
$todayStart = $now->setTime(0,0,0);
$todayEnd   = $now->setTime(23,59,59);
$weekEnd    = $now->modify('+7 days')->setTime(23,59,59);

$stats = [
  'total_users' => 0, 'total_students' => 0, 'total_instructors' => 0,
  'total_vehicles' => 0, 'lessons_today' => 0, 'lessons_week' => 0,
  'unpaid_invoices' => 0, 'revenue_7d' => 0.0,
];
$today = []; $upcoming = [];

try {
    $pdo = Database::pdo();

    $stats['total_users']       = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['total_students']    = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
    $stats['total_instructors'] = (int)$pdo->query('SELECT COUNT(*) FROM instructors')->fetchColumn();
    $stats['total_vehicles']    = (int)$pdo->query('SELECT COUNT(*) FROM vehicles')->fetchColumn();
    $stats['unpaid_invoices']   = (int)$pdo->query("SELECT COUNT(*) FROM invoices WHERE status='unpaid'")->fetchColumn();

    $st = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE start_time BETWEEN :s AND :e');
    $st->execute([':s'=>$todayStart->format('Y-m-d H:i:s'), ':e'=>$todayEnd->format('Y-m-d H:i:s')]);
    $stats['lessons_today'] = (int)$st->fetchColumn();

    $st = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE start_time BETWEEN :s AND :e');
    $st->execute([':s'=>$now->format('Y-m-d H:i:s'), ':e'=>$weekEnd->format('Y-m-d H:i:s')]);
    $stats['lessons_week'] = (int)$st->fetchColumn();

    $st = $pdo->prepare('SELECT paid_at, amount FROM payments WHERE paid_at >= :from');
    $st->execute([':from' => $now->modify('-6 days')->setTime(0,0)->format('Y-m-d H:i:s')]);
    $revs = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $sum = 0.0; foreach ($revs as $r) { $sum += (float)$r['amount']; }
    $stats['revenue_7d'] = $sum;

    $st = $pdo->prepare('SELECT l.lesson_id, l.start_time, l.end_time, l.status, u.first_name, u.last_name
                         FROM lessons l
                         JOIN students s ON s.student_id=l.student_id
                         JOIN users u ON u.user_id=s.user_id
                         WHERE l.start_time BETWEEN :s AND :e
                         ORDER BY l.start_time LIMIT 10');
    $st->execute([':s'=>$todayStart->format('Y-m-d H:i:s'), ':e'=>$todayEnd->format('Y-m-d H:i:s')]);
    $today = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $st = $pdo->prepare('SELECT l.lesson_id, l.start_time, l.end_time, u.first_name, u.last_name
                         FROM lessons l
                         JOIN students s ON s.student_id=l.student_id
                         JOIN users u ON u.user_id=s.user_id
                         WHERE l.start_time BETWEEN :s AND :e
                         ORDER BY l.start_time LIMIT 10');
    $st->execute([':s'=>$now->format('Y-m-d H:i:s'), ':e'=>$weekEnd->format('Y-m-d H:i:s')]);
    $upcoming = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}
?>
<h1 class="mb-3">Admin Dashboard</h1>

<div class="row g-3">
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
    <div class="text-muted">Total Users</div><div class="h4 mb-0"><?= e((string)$stats['total_users']) ?></div>
  </div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
    <div class="text-muted">Students</div><div class="h4 mb-0"><?= e((string)$stats['total_students']) ?></div>
  </div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
    <div class="text-muted">Instructors</div><div class="h4 mb-0"><?= e((string)$stats['total_instructors']) ?></div>
  </div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
    <div class="text-muted">Vehicles</div><div class="h4 mb-0"><?= e((string)$stats['total_vehicles']) ?></div>
  </div></div></div>
</div>

<div class="row g-3 mt-1">
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
    <div class="text-muted">Lessons Today</div><div class="h4 mb-0"><?= e((string)$stats['lessons_today']) ?></div>
  </div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
    <div class="text-muted">Lessons (7 days)</div><div class="h4 mb-0"><?= e((string)$stats['lessons_week']) ?></div>
  </div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
    <div class="text-muted">Unpaid Invoices</div><div class="h4 mb-0"><?= e((string)$stats['unpaid_invoices']) ?></div>
  </div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
    <div class="text-muted">Revenue (7 days)</div><div class="h4 mb-0">$<?= e(number_format($stats['revenue_7d'],2)) ?></div>
  </div></div></div>
</div>

<div class="row g-3 mt-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-header">Today’s Lessons</div><div class="card-body p-0">
    <div class="table-responsive"><table class="table mb-0 table-sm align-middle">
      <thead><tr><th>#</th><th>Start</th><th>End</th><th>Student</th></tr></thead><tbody>
      <?php foreach ($today as $r): ?>
        <tr>
          <td><?= e((string)$r['lesson_id']) ?></td>
          <td><?= e((new DateTimeImmutable((string)$r['start_time']))->setTimezone($tz)->format('H:i')) ?></td>
          <td><?= e((new DateTimeImmutable((string)$r['end_time']))->setTimezone($tz)->format('H:i')) ?></td>
          <td><?= e(($r['first_name'] ?? '').' '.($r['last_name'] ?? '')) ?></td>
        </tr>
      <?php endforeach; if (!$today): ?>
        <tr><td colspan="4" class="text-muted">No lessons today.</td></tr>
      <?php endif; ?>
      </tbody></table></div>
  </div></div></div>

  <div class="col-lg-6"><div class="card h-100"><div class="card-header">Next 7 Days</div><div class="card-body p-0">
    <div class="table-responsive"><table class="table mb-0 table-sm align-middle">
      <thead><tr><th>#</th><th>Date</th><th>Start</th><th>Student</th></tr></thead><tbody>
      <?php foreach ($upcoming as $r): $dt=new DateTimeImmutable((string)$r['start_time']); ?>
        <tr>
          <td><?= e((string)$r['lesson_id']) ?></td>
          <td><?= e($dt->setTimezone($tz)->format('Y-m-d')) ?></td>
          <td><?= e($dt->setTimezone($tz)->format('H:i')) ?></td>
          <td><?= e(($r['first_name'] ?? '').' '.($r['last_name'] ?? '')) ?></td>
        </tr>
      <?php endforeach; if (!$upcoming): ?>
        <tr><td colspan="4" class="text-muted">No upcoming lessons.</td></tr>
      <?php endif; ?>
      </tbody></table></div>
  </div></div></div>
</div>
