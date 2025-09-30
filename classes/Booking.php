<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Booking
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM bookings WHERE booking_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function create(array $data): int
    {
        $sql = 'INSERT INTO bookings (student_id, instructor_id, desired_date, desired_time, status, notes, created_at)
                VALUES (:student_id, :instructor_id, :desired_date, :desired_time, :status, :notes, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'student_id'    => $data['student_id'],
            'instructor_id' => $data['instructor_id'],
            'desired_date'  => $data['desired_date'],
            'desired_time'  => $data['desired_time'],
            'status'        => $data['status'] ?? 'pending',
            'notes'         => $data['notes'] ?? null,
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function approve(int $bookingId, int $lessonId): bool
    {
        $sql = 'UPDATE bookings SET status = "approved", lesson_id = :lid, updated_at = NOW() WHERE booking_id = :id';
        $stmt = Database::pdo()->prepare($sql);
        return $stmt->execute(['lid' => $lessonId, 'id' => $bookingId]);
    }

    public static function reject(int $bookingId, string $reason = null): bool
    {
        $sql = 'UPDATE bookings SET status = "rejected", notes = CONCAT(COALESCE(notes, \'\'), :reason), updated_at = NOW() WHERE booking_id = :id';
        $stmt = Database::pdo()->prepare($sql);
        return $stmt->execute(['reason' => $reason ? "\nReason: $reason" : '', 'id' => $bookingId]);
    }

    public static function isInstructorSlotFree(int $instructorId, string $startTs, string $endTs): bool
    {
        // Check overlapping lessons for instructor
        $sql = 'SELECT COUNT(*) FROM lessons WHERE instructor_id = :iid AND NOT (end_time <= :start OR start_time >= :end)';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute(['iid' => $instructorId, 'start' => $startTs, 'end' => $endTs]);
        return (int)$stmt->fetchColumn() === 0;
    }
}
