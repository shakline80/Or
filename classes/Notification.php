<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Notification
{
    public static function create(array $data): int
    {
        $sql = 'INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                VALUES (:user_id, :title, :message, :type, 0, NOW())';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            'user_id' => $data['user_id'],
            'title'   => $data['title'] ?? '',
            'message' => $data['message'] ?? '',
            'type'    => $data['type'] ?? 'info',
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function forUser(int $userId, bool $onlyUnread = false): array
    {
        $sql = 'SELECT * FROM notifications WHERE user_id = :uid'
             . ($onlyUnread ? ' AND is_read = 0' : '')
             . ' ORDER BY notification_id DESC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function markRead(int $notificationId): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE notification_id = :id');
        return $stmt->execute(['id' => $notificationId]);
    }
}
