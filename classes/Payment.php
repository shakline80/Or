<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Payment
{
    public static function record(array $data): int
    {
        $sql = 'INSERT INTO payments (invoice_id, amount, method, reference, paid_at, created_at)
                VALUES (:invoice_id, :amount, :method, :reference, :paid_at, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'invoice_id' => $data['invoice_id'],
            'amount'     => $data['amount'],
            'method'     => $data['method'] ?? 'card',
            'reference'  => $data['reference'] ?? null,
            'paid_at'    => $data['paid_at'] ?? date('Y-m-d H:i:s'),
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function forInvoice(int $invoiceId): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM payments WHERE invoice_id = :iid ORDER BY paid_at DESC');
        $stmt->execute(['iid' => $invoiceId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
