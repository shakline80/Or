<?php
declare(strict_types=1);

use App\Database;

require __DIR__ . '/_bootstrap.php';

$u = require_role(['admin','staff','student']);
$r = request_data();

require_fields($r, ['invoice_id','amount']);

$invoiceId = (int)$r['invoice_id'];
$amount    = (float)$r['amount'];
$method    = (string)($r['method'] ?? 'card');
$reference = (string)($r['reference'] ?? '');

if ($amount <= 0) {
    json_fail('Amount must be positive', 'VALIDATION');
}
if (!in_array($method, ['card','cash','bank'], true)) {
    json_fail('Invalid payment method', 'VALIDATION');
}

$pdo = Database::pdo();
$pdo->beginTransaction();

try {
    // If student, ensure invoice belongs to them
    $role = $u['role'] ?? ($u['user_type'] ?? '');
    if ($role === 'student') {
        $st = $pdo->prepare('SELECT i.student_id 
                               FROM invoices i
                               JOIN students s ON s.student_id=i.student_id
                               JOIN users u ON u.user_id=s.user_id
                              WHERE i.invoice_id=:id AND u.user_id=:uid');
        $st->execute(['id'=>$invoiceId,'uid'=>(int)($u['id'] ?? $u['user_id'] ?? 0)]);
        if (!$st->fetch()) {
            json_fail('You can only pay your own invoices.', 'FORBIDDEN', 403);
        }
    }

    // Record payment
    $st = $pdo->prepare('INSERT INTO payments (invoice_id,amount,method,reference,paid_at,created_at)
                         VALUES (:id,:amt,:m,:ref,NOW(),NOW())');
    $st->execute(['id'=>$invoiceId,'amt'=>$amount,'m'=>$method,'ref'=>$reference]);

    // Recompute invoice status
    $tot  = (float)$pdo->query("SELECT total_amount FROM invoices WHERE invoice_id={$invoiceId}")->fetchColumn();
    $paid = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id={$invoiceId}")->fetchColumn();

    $status = ($paid + 0.0001 >= $tot) ? 'paid' : (($paid > 0.0) ? 'partially_paid' : 'unpaid');

    $st2 = $pdo->prepare('UPDATE invoices SET status=:st, updated_at=NOW() WHERE invoice_id=:id');
    $st2->execute(['st'=>$status,'id'=>$invoiceId]);

    $pdo->commit();

    if (function_exists('log_access')) {
        log_access("payment added invoice_id={$invoiceId} amount={$amount} method={$method} status={$status}");
    }

    json_ok(['invoice_id' => $invoiceId, 'status' => $status, 'paid_total' => $paid], 201);
} catch (Throwable $e) {
    $pdo->rollBack();
    if (function_exists('log_exception')) { log_exception($e, 'process-payment'); }
    json_fail('Failed to process payment', 'SERVER_ERROR', 500);
}
