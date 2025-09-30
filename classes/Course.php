<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Course
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM courses WHERE course_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function all(int $limit = 100, int $offset = 0): array
    {
        $sql = 'SELECT * FROM courses ORDER BY course_id DESC LIMIT :lim OFFSET :off';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function create(array $data): int
    {
        $sql = 'INSERT INTO courses (name, description, price, duration_hours, created_at)
                VALUES (:name, :description, :price, :duration_hours, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'name'           => $data['name'],
            'description'    => $data['description'] ?? null,
            'price'          => $data['price'] ?? 0,
            'duration_hours' => $data['duration_hours'] ?? 1,
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $sql = 'UPDATE courses SET name=:name, description=:description, price=:price, duration_hours=:dh, updated_at=NOW() WHERE course_id=:id';
        $stmt = Database::pdo()->prepare($sql);
        return $stmt->execute([
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'price'       => $data['price'] ?? 0,
            'dh'          => $data['duration_hours'] ?? 1,
            'id'          => $id,
        ]);
    }
}
