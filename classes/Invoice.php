<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Invoice
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM invoices WHERE invoice_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function create(array $data): int
    {
        $sql = 'INSERT INTO invoices (student_id, total_amount, status, due_date, created_at)
                VALUES (:student_id, :total, :status, :due_date, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'student_id' => $data['student_id'],
            'total'      => $data['total_amount'] ?? 0,
            'status'     => $data['status'] ?? 'unpaid',
            'due_date'   => $data['due_date'] ?? null,
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function addLine(int $invoiceId, array $line): bool
    {
        $sql = 'INSERT INTO invoice_items (invoice_id, description, qty, unit_price, amount)
                VALUES (:iid, :desc, :qty, :unit, :amount)';
        $stmt = Database::pdo()->prepare($sql);
        return $stmt->execute([
            'iid'    => $invoiceId,
            'desc'   => $line['description'],
            'qty'    => $line['qty'] ?? 1,
            'unit'   => $line['unit_price'] ?? 0,
            'amount' => $line['amount'] ?? (($line['qty'] ?? 1) * ($line['unit_price'] ?? 0)),
        ]);
    }

    public static function markPaid(int $invoiceId): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE invoices SET status="paid", updated_at=NOW() WHERE invoice_id=:id');
        return $stmt->execute(['id' => $invoiceId]);
    }
}
