<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Lesson
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM lessons WHERE lesson_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function forInstructorOnDate(int $instructorId, string $dateYmd): array
    {
        $sql = 'SELECT * FROM lessons WHERE instructor_id = :iid AND DATE(start_time) = :d ORDER BY start_time';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute(['iid' => $instructorId, 'd' => $dateYmd]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function create(array $data): int
    {
        $sql = 'INSERT INTO lessons (student_id, instructor_id, vehicle_id, course_id, start_time, end_time, location, status, notes, created_at)
                VALUES (:student_id, :instructor_id, :vehicle_id, :course_id, :start_time, :end_time, :location, :status, :notes, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'student_id'    => $data['student_id'],
            'instructor_id' => $data['instructor_id'],
            'vehicle_id'    => $data['vehicle_id'] ?? null,
            'course_id'     => $data['course_id'] ?? null,
            'start_time'    => $data['start_time'],
            'end_time'      => $data['end_time'],
            'location'      => $data['location'] ?? null,
            'status'        => $data['status'] ?? 'scheduled',
            'notes'         => $data['notes'] ?? null,
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function updateStatus(int $lessonId, string $status): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE lessons SET status = :s, updated_at = NOW() WHERE lesson_id = :id');
        return $stmt->execute(['s' => $status, 'id' => $lessonId]);
    }
}
