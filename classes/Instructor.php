<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Instructor
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM instructors WHERE instructor_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function allActive(): array
    {
        $stmt = Database::pdo()->query('SELECT * FROM instructors WHERE status = "active" ORDER BY instructor_id DESC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function create(array $data): int
    {
        $sql = 'INSERT INTO instructors (user_id, bio, license_number, vehicle_id, branch_id, status, created_at)
                VALUES (:user_id, :bio, :license_number, :vehicle_id, :branch_id, :status, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'user_id'        => $data['user_id'],
            'bio'            => $data['bio'] ?? null,
            'license_number' => $data['license_number'] ?? null,
            'vehicle_id'     => $data['vehicle_id'] ?? null,
            'branch_id'      => $data['branch_id'] ?? null,
            'status'         => $data['status'] ?? 'active',
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function setAvailability(int $instructorId, string $dayOfWeek, string $startTime, string $endTime): bool
    {
        // You may maintain an instructor_availability table; placeholder upsert logic:
        $sql = 'REPLACE INTO instructor_availability (instructor_id, day_of_week, start_time, end_time) VALUES (:iid, :dow, :st, :et)';
        $stmt = Database::pdo()->prepare($sql);
        return $stmt->execute([
            'iid' => $instructorId,
            'dow' => $dayOfWeek,
            'st'  => $startTime,
            'et'  => $endTime,
        ]);
    }
}
