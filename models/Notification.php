<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class Notification
{
    public static function findByUser(int $userId): array
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function countUnread(int $userId): int
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public static function create(int $userId, string $titre, string $message, string $type = 'nouvelle_panne'): array
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, titre, message, type, lu) VALUES (?, ?, ?, ?, 0)'
        );
        $stmt->execute([$userId, $titre, $message, $type]);
        $id = (int)$pdo->lastInsertId();

        $fetch = $pdo->prepare('SELECT * FROM notifications WHERE id = ?');
        $fetch->execute([$id]);
        return $fetch->fetch() ?: [];
    }

    public static function markAsRead(int $id, int $userId): bool
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare('UPDATE notifications SET lu = 1 WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        return $stmt->rowCount() > 0;
    }

    public static function markAllAsRead(int $userId): bool
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare('UPDATE notifications SET lu = 1 WHERE user_id = ? AND lu = 0');
        $stmt->execute([$userId]);
        return true;
    }
}
