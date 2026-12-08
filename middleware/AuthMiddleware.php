<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/Intervention.php';
require_once __DIR__ . '/../models/Equipement.php';

class AuthMiddleware
{
    public static function getDefaultDashboardForRole(string $role): string
    {
        return match ($role) {
            'admin'      => '/admin/dashboard',
            'technicien' => '/technicians/dashboard',
            default      => '/users/dashboard',
        };
    }

    /**
     * Loads authenticated user, flash alert, unread notification count, and sidebar defaults.
     */
    public static function attachContext(string $currentPath): ?array
    {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = User::findById((int)$_SESSION['user_id']);
            if (!$user) {
                unset($_SESSION['user_id']);
            }
        }

        $unreadCount = $user ? Notification::countUnread((int)$user['id']) : 0;

        $defaultInterventionId = 1;
        $defaultEquipementId = 1;
        if ($user) {
            $defaultInterventionId = Intervention::getFirstIdForRole($user['role'], (int)$user['id']) ?? 1;
            $defaultEquipementId = Equipement::getFirstId() ?? 1;
        }

        $GLOBALS['__view_context'] = [
            'currentUser'           => $user,
            'currentPath'           => $currentPath,
            'flash'                 => readAndClearFlash(),
            'unreadCount'           => $unreadCount,
            'defaultInterventionId' => $defaultInterventionId,
            'defaultEquipementId'   => $defaultEquipementId,
        ];

        return $user;
    }

    public static function currentUser(): ?array
    {
        return $GLOBALS['__view_context']['currentUser'] ?? null;
    }

    public static function requireAuth(): array
    {
        $user = self::currentUser();
        if ($user !== null) {
            return $user;
        }
        setFlash('warning', 'Veuillez vous connecter pour accéder à cette page.');
        redirect('/login');
    }

    /**
     * Restricts access to specific roles; admins always have full access.
     *
     * @param string[] $allowedRoles
     */
    public static function requireRole(array $allowedRoles): array
    {
        $user = self::requireAuth();
        if ($user['role'] === 'admin' || in_array($user['role'], $allowedRoles, true)) {
            return $user;
        }
        setFlash('danger', 'Accès non autorisé pour votre rôle.');
        redirect(self::getDefaultDashboardForRole($user['role']));
    }
}
