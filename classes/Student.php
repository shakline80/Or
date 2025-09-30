<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Student
{
    public static function findByUserId(int $userId): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM students WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM students WHERE student_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function create(array $data): int
    {
        $sql = 'INSERT INTO students (user_id, license_number, license_status, emergency_contact_name, emergency_contact_phone, medical_conditions, preferred_instructor_id, created_at)
                VALUES (:user_id, :ln, :ls, :ecn, :ecp, :mc, :pi, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'user_id' => $data['user_id'],
            'ln'      => $data['license_number'] ?? null,
            'ls'      => $data['license_status'] ?? 'none',
            'ecn'     => $data['emergency_contact_name'] ?? null,
            'ecp'     => $data['emergency_contact_phone'] ?? null,
            'mc'      => $data['medical_conditions'] ?? null,
            'pi'      => $data['preferred_instructor_id'] ?? null,
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $sql = 'UPDATE students
                SET license_number = :ln, license_status = :ls, emergency_contact_name=:ecn, emergency_contact_phone=:ecp,
                    medical_conditions=:mc, preferred_instructor_id=:pi, updated_at=NOW()
                WHERE student_id = :id';
        $stmt = Database::pdo()->prepare($sql);
        return $stmt->execute([
            'ln'  => $data['license_number'] ?? null,
            'ls'  => $data['license_status'] ?? 'none',
            'ecn' => $data['emergency_contact_name'] ?? null,
            'ecp' => $data['emergency_contact_phone'] ?? null,
            'mc'  => $data['medical_conditions'] ?? null,
            'pi'  => $data['preferred_instructor_id'] ?? null,
            'id'  => $id,
        ]);
    }
}
