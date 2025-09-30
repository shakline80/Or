<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Branch
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM branches WHERE branch_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function all(): array
    {
        $stmt = Database::pdo()->query('SELECT * FROM branches ORDER BY name ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function create(array $data): int
    {
        $sql = 'INSERT INTO branches (name, address, phone, email, opening_hours, created_at)
                VALUES (:name, :address, :phone, :email, :opening_hours, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'name'          => $data['name'],
            'address'       => $data['address'] ?? null,
            'phone'         => $data['phone'] ?? null,
            'email'         => $data['email'] ?? null,
            'opening_hours' => $data['opening_hours'] ?? null,
        ]);
        return (int)Database::pdo()->lastInsertId();
    }
}
