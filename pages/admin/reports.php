<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

/** -----------------------------------------------------------
 * Admin → Reports
 * - Lessons today
 * - Lessons next 7 days
 * - Revenue by day (last 14 days)
 * - Unpaid invoices
 * Portable across MySQL/SQLite by doing date math in PHP.
 * ----------------------------------------------------------*/

$pageTitle = 'Reports • Origin Driving School';

/* ---------- Access guard (admin only) ---------- */
$role = Auth::check() ? (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) : '';
if ($role !== 'admin') {
    if (function_exists('flash_set')) { flash_set('error', 'Admins only.'); }
    if (function_exists('redirect')) { redirect('/auth/login'); }
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

/* ---------- Helpers ---------- */
if (!function_exists('e')) {
    function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

/** Try to read app settings (optional) */
$dateFmt = 'Y-m-d';
$timeFmt = 'H:i';
try {
    if (class_exists('\\App\\Database')) {
        $pdoTmp = Database::pdo();
        $stCfg = $pdoTmp->query("SELECT setting_key, setting_value FROM app_settings");
        if ($stCfg) {
            $cfgPairs = $stCfg->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
            $dateFmt = $cfgPairs['date_format'] ?? $dateFmt;
            $timeFmt = $cfgPairs['time_format'] ?? $timeFmt;
        }
    }
} catch (\Throwable $e) {}

/* ---------- Date ranges (Sydney by default) ---------- */
$tz = new \DateTimeZone(date_default_timezone_get() ?: 'Australia/Sydney');
$now = new \DateTimeImmutable('now', $tz);

$todayStart = $now->setTime(0, 0, 0);
$todayEnd   = $now->setTime(23, 59, 59);
$weekEnd    = $now->modify('+7 days')->setTime(23, 59, 59);
$revFrom    = $now->modify('-13 days')->setTime(0, 0, 0); // include today -> 14 days window

$rows = [
    'today_lessons'   => [],
    'week_lessons'    => [],
    'revenue_by_day'  => [],  // [['d' => 'YYYY-MM-DD', 'total' => float], ...]
    'unpaid_invoices' => [],
];

$errorMsg = null;

try {
    $pdo = Database::pdo();

    /* ---------- Lessons today (with student name) ---------- */
    $sqlToday = 'SELECT l.lesson_id, l.start_time, l.end_time, l.status,
                        s.student_id, u.first_name, u.last_name
                 FROM lessons l
                 JOIN students s ON s.student_id = l.student_id
                 JOIN users u    ON u.user_id    = s.user_id
                 WHERE l.start_time BETWEEN :ts AND :te
                 ORDER BY l.start_time';
    $st = $pdo->prepare($sqlToday);
    $st->execute([
        ':ts' => $todayStart->format('Y-m-d H:i:s'),
        ':te' => $todayEnd->format('Y-m-d H:i:s'),
    ]);
    $rows['today_lessons'] = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    /* ---------- Lessons in next 7 days ---------- */
    $sqlWeek = 'SELECT l.lesson_id, l.start_time, l.end_time, l.status,
                       s.student_id, u.first_name, u.last_name,
                       i.instructor_id, iu.first_name AS inst_first, iu.last_name AS inst_last
                FROM lessons l
                JOIN students s   ON s.student_id = l.student_id
                JOIN users u      ON u.user_id    = s.user_id
                JOIN instructors i ON i.instructor_id = l.instructor_id
                JOIN users iu     ON iu.user_id   = i.user_id
                WHERE l.start_time >= :from AND l.start_time <= :to
                ORDER BY l.start_time';
    $st = $pdo->prepare($sqlWeek);
    $st->execute([
        ':from' => $now->format('Y-m-d H:i:s'),
        ':to'   => $weekEnd->format('Y-m-d H:i:s'),
    ]);
    $rows['week_lessons'] = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    /* ---------- Revenue by day (last 14 days) ----------
       Pull raw rows and aggregate in PHP by Y-m-d to be engine-agnostic. */
    $sqlRev = 'SELECT paid_at, amount FROM payments WHERE paid_at >= :from ORDER BY paid_at DESC';
    $st = $pdo->prepare($sqlRev);
    $st->execute([':from' => $revFrom->format('Y-m-d H:i:s')]);
    $pay = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $bucket = [];
    foreach ($pay as $p) {
        $ts = isset($p['paid_at']) ? strtotime((string)$p['paid_at']) : false;
        if ($ts === false) { continue; }
        $d = (new \DateTimeImmutable('@' . $ts))->setTimezone($tz)->format('Y-m-d');
        $bucket[$d] = ($bucket[$d] ?? 0.0) + (float)($p['amount'] ?? 0);
    }
    // Ensure we show all days in the window, even if zero
    $iter = $revFrom;
    while ($iter <= $now) {
        $d = $iter->format('Y-m-d');
        if (!array_key_exists($d, $bucket)) { $bucket[$d] = 0.0; }
        $iter = $iter->modify('+1 day');
    }
    krsort($bucket); // newest first
    $rows['revenue_by_day'] = array_map(
        fn($d, $v) => ['d' => $d, 'total' => $v],
        array_keys($bucket),
        $bucket
    );

    /* ---------- Unpaid invoices (with student name) ---------- */
    $sqlInv = 'SELECT i.invoice_id, i.student_id, i.total_amount, i.due_date,
                      u.first_name, u.last_name
               FROM invoices i
               JOIN students s ON s.student_id = i.student_id
               JOIN users u    ON u.user_id    = s.user_id
               WHERE i.status = :st
               ORDER BY i.due_date ASC, i.invoice_id ASC';
    $st = $pdo->prepare($sqlInv);
    $st->execute([':st' => 'unpaid']);
    $rows['unpaid_invoices'] = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

} catch (\Throwable $e) {
    // Log if you have a helper
    if (function_exists('log_exception')) { log_exception($e, 'admin/reports'); }
    $errorMsg = 'Could not load reports. Please try again.';
}
?>

<h1 class="mb-3">Reports</h1>

<?php if ($errorMsg): ?>
  <div class="alert alert-danger"><?= e($errorMsg) ?></div>
<?php endif; ?>

<!-- Lessons Today -->
<h5 class="mt-4">Lessons Today</h5>
<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead>
      <tr>
        <th>#</th>
        <th>Start</th>
        <th>End</th>
        <th>Status</th>
        <th>Student</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows['today_lessons'] as $r): ?>
        <?php
          $st = (new \DateTimeImmutable((string)$r['start_time']))->setTimezone($tz);
          $et = (new \DateTimeImmutable((string)$r['end_time']))->setTimezone($tz);
          $studentName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
        ?>
        <tr>
          <td><?= e((string)$r['lesson_id']) ?></td>
          <td><?= e($st->format($dateFmt . ' ' . $timeFmt)) ?></td>
          <td><?= e($et->format($dateFmt . ' ' . $timeFmt)) ?></td>
          <td>
            <span class="badge bg-<?= e(($r['status'] ?? '') === 'completed' ? 'success' : (($r['status'] ?? '') === 'cancelled' ? 'danger' : 'secondary')) ?>">
              <?= e(ucfirst($r['status'] ?? 'scheduled')) ?>
            </span>
          </td>
          <td><?= e($studentName) ?> (ID <?= e((string)$r['student_id']) ?>)</td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rows['today_lessons'])): ?>
        <tr><td colspan="5" class="text-muted">No lessons today.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Lessons Next 7 Days -->
<h5 class="mt-4">Lessons (Next 7 Days)</h5>
<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead>
      <tr>
        <th>#</th>
        <th>Start</th>
        <th>End</th>
        <th>Status</th>
        <th>Student</th>
        <th>Instructor</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows['week_lessons'] as $r): ?>
        <?php
          $st = (new \DateTimeImmutable((string)$r['start_time']))->setTimezone($tz);
          $et = (new \DateTimeImmutable((string)$r['end_time']))->setTimezone($tz);
          $studentName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
          $instName = trim(($r['inst_first'] ?? '') . ' ' . ($r['inst_last'] ?? ''));
        ?>
        <tr>
          <td><?= e((string)$r['lesson_id']) ?></td>
          <td><?= e($st->format($dateFmt . ' ' . $timeFmt)) ?></td>
          <td><?= e($et->format($dateFmt . ' ' . $timeFmt)) ?></td>
          <td>
            <span class="badge bg-<?= e(($r['status'] ?? '') === 'completed' ? 'success' : (($r['status'] ?? '') === 'cancelled' ? 'danger' : 'secondary')) ?>">
              <?= e(ucfirst($r['status'] ?? 'scheduled')) ?>
            </span>
          </td>
          <td><?= e($studentName) ?> (ID <?= e((string)$r['student_id']) ?>)</td>
          <td><?= e($instName) ?> (ID <?= e((string)$r['instructor_id']) ?>)</td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rows['week_lessons'])): ?>
        <tr><td colspan="6" class="text-muted">No lessons scheduled.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Revenue (Last 14 Days) -->
<h5 class="mt-4">Revenue (Last 14 Days)</h5>
<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead>
      <tr><th>Date</th><th class="text-end">Total</th></tr>
    </thead>
    <tbody>
      <?php
        $grand = 0.0;
        foreach ($rows['revenue_by_day'] as $r):
          $total = (float)($r['total'] ?? 0);
          $grand += $total;
      ?>
        <tr>
          <td><?= e($r['d']) ?></td>
          <td class="text-end">$<?= e(number_format($total, 2)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rows['revenue_by_day'])): ?>
        <tr><td colspan="2" class="text-muted">No recent payments.</td></tr>
      <?php else: ?>
        <tr class="table-light">
          <th>Grand Total</th>
          <th class="text-end">$<?= e(number_format($grand, 2)) ?></th>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Unpaid Invoices -->
<h5 class="mt-4">Unpaid Invoices</h5>
<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead>
      <tr><th>#</th><th>Student</th><th class="text-end">Total</th><th>Due</th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows['unpaid_invoices'] as $r): ?>
        <?php
          $studentName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
          $due = $r['due_date'] ? (new \DateTimeImmutable((string)$r['due_date']))->setTimezone($tz)->format($dateFmt) : '-';
        ?>
        <tr>
          <td><?= e((string)$r['invoice_id']) ?></td>
          <td><?= e($studentName) ?> (ID <?= e((string)$r['student_id']) ?>)</td>
          <td class="text-end">$<?= e(number_format((float)($r['total_amount'] ?? 0), 2)) ?></td>
          <td><?= e($due) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rows['unpaid_invoices'])): ?>
        <tr><td colspan="4" class="text-muted">No unpaid invoices.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
