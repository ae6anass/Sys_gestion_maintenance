<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class NotificationController
{
    public static function getNotifications(): void
    {
        $user = AuthMiddleware::requireAuth();
        $notifications = Notification::findByUser((int)$user['id']);
        render('notifications/index', ['notifications' => $notifications]);
    }

    public static function markAsRead(int $id): void
    {
        $user = AuthMiddleware::requireAuth();
        Notification::markAsRead($id, (int)$user['id']);
        setFlash('success', 'Notification marquée comme lue.');
        redirect('/notifications');
    }

    public static function markAllAsRead(): void
    {
        $user = AuthMiddleware::requireAuth();
        Notification::markAllAsRead((int)$user['id']);
        setFlash('success', 'Toutes les notifications ont été marquées comme lues.');
        redirect('/notifications');
    }
}
