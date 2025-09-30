<?php
declare(strict_types=1);

use App\Auth;
use App\Database;

$pageTitle = 'My Invoices • Origin Driving School';

// Guard
if (!Auth::check() || (Auth::user()['role'] ?? '') !== 'student') {
    flash_set('error', 'Please sign in as a student.');
    redirect('/auth/login');
}

$user = Auth::user();
$invoices = [];
try {
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT * FROM invoices WHERE student_id = :sid ORDER BY invoice_id DESC LIMIT 50');
    $stmt->execute(['sid' => (int)$user['id']]);
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (\Throwable $e) {}
?>
<h1 class="mb-3">My Invoices</h1>

<?php if (empty($invoices)): ?>
  <div class="alert alert-info">No invoices yet.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>#</th>
          <th>Total</th>
          <th>Status</th>
          <th>Due</th>
          <th>Pay</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($invoices as $inv): ?>
        <tr>
          <td>#<?= e((string)$inv['invoice_id']) ?></td>
          <td>$<?= e(number_format((float)($inv['total_amount'] ?? 0), 2)) ?></td>
          <td><span class="badge bg-<?= e(($inv['status'] ?? '') === 'paid' ? 'success' : 'warning') ?>">
            <?= e(ucfirst($inv['status'] ?? 'unpaid')) ?>
          </span></td>
          <td><?= e($inv['due_date'] ?? '-') ?></td>
          <td>
            <?php if (($inv['status'] ?? '') !== 'paid'): ?>
              <form class="d-flex gap-2 align-items-center" method="post" action="<?= e(url('/ajax/process-payment.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="invoice_id" value="<?= e((string)$inv['invoice_id']) ?>">
                <input class="form-control form-control-sm" name="amount" type="number" step="0.01" min="0.01" placeholder="Amount" required>
                <button class="btn btn-sm btn-primary" type="submit">Record Payment</button>
              </form>
            <?php else: ?>
              <span class="text-muted">Paid</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
