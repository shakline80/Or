<?php
declare(strict_types=1);

use App\Auth;
use App\Database;
use PDO;

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';

$pageTitle = 'Staff Dashboard • Origin Driving School';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'staff') {
    flash_set('error', 'Staff only.');
    redirect('/auth/login');
}

$stats = [
  'students' => 0,
  'instructors' => 0,
  'lessons_today' => 0,
  'bookings_pending' => 0,
  'unpaid_invoices' => 0,
];

$todayLessons = [];
$recentInvoices = [];

try {
    $pdo = Database::pdo();
    $stats['students']       = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
    $stats['instructors']    = (int)$pdo->query('SELECT COUNT(*) FROM instructors')->fetchColumn();
    $stats['lessons_today']  = (int)$pdo->query("SELECT COUNT(*) FROM lessons WHERE DATE(start_time)=CURDATE()")->fetchColumn();
    $stats['bookings_pending']= (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('pending','requested')")->fetchColumn();
    $stats['unpaid_invoices']= (int)$pdo->query("SELECT COUNT(*) FROM invoices WHERE status='unpaid'")->fetchColumn();

    $sql = "SELECT l.lesson_id, l.start_time, l.end_time, l.status,
                   s.student_id, u.first_name, u.last_name
            FROM lessons l
            JOIN students s ON s.student_id=l.student_id
            JOIN users u ON u.user_id=s.user_id
            WHERE DATE(l.start_time)=CURDATE()
            ORDER BY l.start_time
            LIMIT 20";
    $todayLessons = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $sql2 = "SELECT i.invoice_id, i.student_id, i.total_amount, i.status, i.due_date,
                    u.first_name, u.last_name
             FROM invoices i
             JOIN students s ON s.student_id=i.student_id
             JOIN users u ON u.user_id=s.user_id
             ORDER BY i.invoice_id DESC
             LIMIT 10";
    $recentInvoices = $pdo->query($sql2)->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'staff/dashboard'); }
}

require_once __DIR__ . '/../../includes/header.php';
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
?>
<h1 class="mb-3">Staff Dashboard</h1>
<?php require_once __DIR__ . '/../../includes/staff-nav.php'; staff_nav('dashboard'); ?>

<div class="dashboard-grid mb-4">
  <div class="col-3">
    <div class="stat-tile">
      <div class="stat-icon">👩‍🎓</div>
      <div class="stat-body">
        <div class="label">Students</div>
        <div class="value"><?= (int)$stats['students'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-3">
    <div class="stat-tile">
      <div class="stat-icon">🧑‍🏫</div>
      <div class="stat-body">
        <div class="label">Instructors</div>
        <div class="value"><?= (int)$stats['instructors'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-3">
    <div class="stat-tile">
      <div class="stat-icon">📅</div>
      <div class="stat-body">
        <div class="label">Lessons Today</div>
        <div class="value"><?= (int)$stats['lessons_today'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-3">
    <div class="stat-tile">
      <div class="stat-icon">💳</div>
      <div class="stat-body">
        <div class="label">Unpaid Invoices</div>
        <div class="value"><?= (int)$stats['unpaid_invoices'] ?></div>
      </div>
    </div>
  </div>
</div>

<h5 class="mb-2">Today’s Lessons</h5>
<div class="table-responsive mb-4">
  <table class="table table-compact align-middle">
    <thead><tr><th>#</th><th>Start</th><th>End</th><th>Student</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($todayLessons as $r): ?>
      <tr>
        <td><?= e((string)$r['lesson_id']) ?></td>
        <td><?= e(substr((string)$r['start_time'],0,16)) ?></td>
        <td><?= e(substr((string)$r['end_time'],0,16)) ?></td>
        <td><?= e(($r['first_name']??'').' '.($r['last_name']??'')) ?> (#<?= e((string)$r['student_id']) ?>)</td>
        <td><span class="status-badge status-<?= e($r['status'] ?? 'scheduled') ?>"><?= e(ucfirst((string)($r['status'] ?? 'scheduled'))) ?></span></td>
      </tr>
    <?php endforeach; if(!$todayLessons): ?>
      <tr><td colspan="5" class="text-muted">No lessons today.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<h5 class="mb-2">Recent Invoices</h5>
<div class="table-responsive">
  <table class="table table-compact align-middle">
    <thead><tr><th>#</th><th>Student</th><th>Total</th><th>Status</th><th>Due</th></tr></thead>
    <tbody>
    <?php foreach ($recentInvoices as $i): ?>
      <tr>
        <td><?= e((string)$i['invoice_id']) ?></td>
        <td><?= e(($i['first_name']??'').' '.($i['last_name']??'')) ?> (#<?= e((string)$i['student_id']) ?>)</td>
        <td>$<?= e(number_format((float)($i['total_amount'] ?? 0), 2)) ?></td>
        <td><?= e(ucfirst((string)($i['status'] ?? ''))) ?></td>
        <td><?= e((string)($i['due_date'] ?? '')) ?></td>
      </tr>
    <?php endforeach; if(!$recentInvoices): ?>
      <tr><td colspan="5" class="text-muted">No invoices yet.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
