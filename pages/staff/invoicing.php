<?php
declare(strict_types=1);

use App\Auth;
use App\Database;
use PDO;

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';

$pageTitle = 'Invoicing • Origin Driving School';

if (!Auth::check() || (Auth::user()['role'] ?? (Auth::user()['user_type'] ?? '')) !== 'staff') {
    flash_set('error', 'Staff only.');
    redirect('/auth/login');
}

/* -------- POST: create invoice / mark paid -------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        if (function_exists('csrf_check') && !csrf_check($_POST['_token'] ?? '')) {
            throw new RuntimeException('Security check failed.');
        }
        $action = (string)($_POST['action'] ?? '');
        $pdo = Database::pdo();

        if ($action === 'create') {
            $studentId = (int)($_POST['student_id'] ?? 0);
            $amount    = (float)($_POST['total_amount'] ?? 0);
            $due       = trim((string)($_POST['due_date'] ?? ''));
            if ($studentId<=0 || $amount<=0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$due)) {
                throw new RuntimeException('Please provide student, positive amount, and due date (YYYY-MM-DD).');
            }
            $pdo->prepare('INSERT INTO invoices (student_id,total_amount,status,due_date,created_at,updated_at)
                           VALUES (:sid,:amt,"unpaid",:due,NOW(),NOW())')
                ->execute([':sid'=>$studentId, ':amt'=>$amount, ':due'=>$due]);
            flash_set('success', 'Invoice created.');
        } elseif ($action === 'mark_paid') {
            $invoiceId = (int)($_POST['invoice_id'] ?? 0);
            $amount    = (float)($_POST['amount'] ?? 0);
            $method    = trim((string)($_POST['method'] ?? 'cash'));
            $ref       = trim((string)($_POST['reference'] ?? ''));
            if ($invoiceId<=0 || $amount<=0) { throw new RuntimeException('Invalid payment details.'); }

            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO payments (invoice_id, amount, method, reference, paid_at, created_at)
                           VALUES (:iid,:amt,:m,:r,NOW(),NOW())')
                ->execute([':iid'=>$invoiceId, ':amt'=>$amount, ':m'=>$method, ':r'=>$ref]);
            $pdo->prepare('UPDATE invoices SET status="paid", updated_at=NOW() WHERE invoice_id=:iid')->execute([':iid'=>$invoiceId]);
            $pdo->commit();

            flash_set('success', 'Payment recorded and invoice marked as paid.');
        } else {
            throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
        if (function_exists('log_exception')) { log_exception($e, 'staff/invoicing POST'); }
        flash_set('error', $e->getMessage());
    }
    redirect('/staff/invoicing');
    exit;
}

/* -------- GET: data -------- */
$students = [];
$invoices = [];

try {
    $pdo = Database::pdo();
    $students = $pdo->query('SELECT s.student_id, u.first_name, u.last_name
                             FROM students s JOIN users u ON u.user_id=s.user_id
                             ORDER BY u.first_name, u.last_name')->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $invoices = $pdo->query("SELECT i.invoice_id, i.student_id, i.total_amount, i.status, i.due_date,
                                    u.first_name, u.last_name
                             FROM invoices i
                             JOIN students s ON s.student_id=i.student_id
                             JOIN users u ON u.user_id=s.user_id
                             ORDER BY FIELD(i.status,'unpaid','paid') ASC, i.due_date ASC, i.invoice_id DESC
                             LIMIT 100")->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    if (function_exists('log_exception')) { log_exception($e, 'staff/invoicing GET'); }
}

require_once __DIR__ . '/../../includes/header.php';
if (!function_exists('e')) { function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
?>
<h1 class="mb-3">Invoicing</h1>
<?php require_once __DIR__ . '/../../includes/staff-nav.php'; staff_nav('invoicing'); ?>

<div class="card mb-4">
  <div class="card-body">
    <h5 class="card-title">Create Invoice</h5>
    <form method="post" class="row g-2 needs-validation" novalidate>
      <?= function_exists('csrf_field') ? csrf_field() : '' ?>
      <input type="hidden" name="action" value="create">
      <div class="col-md-5">
        <label class="form-label">Student</label>
        <select name="student_id" class="form-select" required>
          <option value="">Select student…</option>
          <?php foreach ($students as $s): ?>
            <option value="<?= e((string)$s['student_id']) ?>"><?= e(($s['first_name']??'').' '.($s['last_name']??'')) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Select a student.</div>
      </div>
      <div class="col-md-3">
        <label class="form-label">Total Amount (AUD)</label>
        <input type="number" step="0.01" min="0.01" name="total_amount" class="form-control" required>
        <div class="invalid-feedback">Enter a positive amount.</div>
      </div>
      <div class="col-md-3">
        <label class="form-label">Due Date</label>
        <input type="date" name="due_date" class="form-control" required>
        <div class="invalid-feedback">Provide a due date.</div>
      </div>
      <div class="col-12"><button class="btn btn-primary mt-1">Create</button></div>
    </form>
  </div>
</div>

<h5 class="mb-2">Invoices</h5>
<div class="table-responsive">
  <table class="table table-compact align-middle">
    <thead><tr><th>#</th><th>Student</th><th>Total</th><th>Status</th><th>Due</th><th>Pay</th></tr></thead>
    <tbody>
      <?php foreach ($invoices as $i): ?>
        <tr>
          <td><?= e((string)$i['invoice_id']) ?></td>
          <td><?= e(($i['first_name']??'').' '.($i['last_name']??'')) ?> (#<?= e((string)$i['student_id']) ?>)</td>
          <td>$<?= e(number_format((float)($i['total_amount'] ?? 0),2)) ?></td>
          <td><?= e(ucfirst((string)$i['status'])) ?></td>
          <td><?= e((string)($i['due_date'] ?? '')) ?></td>
          <td>
            <?php if (($i['status'] ?? '') !== 'paid'): ?>
              <form method="post" class="row g-2 needs-validation" novalidate>
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <input type="hidden" name="action" value="mark_paid">
                <input type="hidden" name="invoice_id" value="<?= e((string)$i['invoice_id']) ?>">
                <div class="col-auto">
                  <input type="number" step="0.01" min="0.01" class="form-control form-control-sm" name="amount" placeholder="Amount" required>
                </div>
                <div class="col-auto">
                  <select name="method" class="form-select form-select-sm">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="bank">Bank</option>
                  </select>
                </div>
                <div class="col-auto">
                  <input type="text" class="form-control form-control-sm" name="reference" placeholder="Ref (optional)">
                </div>
                <div class="col-auto">
                  <button class="btn btn-sm btn-success">Mark Paid</button>
                </div>
              </form>
            <?php else: ?>
              <span class="badge text-bg-success">Paid</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; if (!$invoices): ?>
        <tr><td colspan="6" class="text-muted">No invoices yet.</td></tr>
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
