<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Vehicle
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM vehicles WHERE vehicle_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function allActive(): array
    {
        $stmt = Database::pdo()->query('SELECT * FROM vehicles WHERE status = "active" ORDER BY vehicle_id DESC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function create(array $data): int
    {
        $sql = 'INSERT INTO vehicles (make, model, plate_number, transmission, branch_id, status, created_at)
                VALUES (:make, :model, :plate, :transmission, :branch_id, :status, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'make'         => $data['make'],
            'model'        => $data['model'],
            'plate'        => $data['plate_number'],
            'transmission' => $data['transmission'] ?? 'auto',
            'branch_id'    => $data['branch_id'] ?? null,
            'status'       => $data['status'] ?? 'active',
        ]);
        return (int)Database::pdo()->lastInsertId();
    }
}
