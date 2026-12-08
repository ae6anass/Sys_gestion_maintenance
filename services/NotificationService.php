<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/User.php';

class NotificationService
{
    public static function notifyUser(?int $userId, string $titre, string $message, string $type = 'nouvelle_panne'): void
    {
        if (!$userId) {
            return;
        }
        Notification::create($userId, $titre, $message, $type);
    }

    /**
     * @param string[] $roles
     */
    public static function notifyRoles(array $roles, string $titre, string $message, string $type = 'nouvelle_panne'): void
    {
        $recipients = User::findByRole($roles);
        foreach ($recipients as $user) {
            self::notifyUser((int)$user['id'], $titre, $message, $type);
        }
    }

    public static function notifyNewPanne(array $panne): void
    {
        $titre = ($panne['priorite'] ?? '') === 'urgente'
            ? 'Nouvelle panne urgente'
            : 'Nouvelle panne signalée';

        $demandeur = !empty($panne['demandeur_prenom'])
            ? trim($panne['demandeur_prenom'] . ' ' . ($panne['demandeur_nom'] ?? ''))
            : 'Un employé';

        $message = sprintf(
            '%s a signalé une panne (%s) sur %s.',
            $demandeur,
            $panne['priorite'] ?? 'moyenne',
            $panne['equipement_nom'] ?? 'un équipement'
        );

        self::notifyRoles(['admin', 'technicien'], $titre, $message, 'nouvelle_panne');
    }

    public static function notifyAssigned(array $panne, int $technicienId): void
    {
        $tech = User::findById($technicienId);
        $techName = $tech ? trim($tech['prenom'] . ' ' . $tech['nom']) : 'Un technicien';

        if (!empty($panne['user_id'])) {
            self::notifyUser(
                (int)$panne['user_id'],
                'Intervention prise en charge',
                "{$techName} a été assigné à la panne sur {$panne['equipement_nom']}.",
                'intervention_assignee'
            );
        }

        if ($technicienId > 0) {
            self::notifyUser(
                $technicienId,
                'Nouvelle intervention assignée',
                "Intervention assignée sur {$panne['equipement_nom']} ({$panne['priorite']}).",
                'intervention_assignee'
            );
        }
    }

    public static function notifyCompleted(array $panne, string $statut): void
    {
        $titre = $statut === 'réparée'
            ? 'Réparation terminée'
            : 'Équipement classé non réparable';

        $message = "La panne sur {$panne['equipement_nom']} a été mise à jour : « {$statut} ».";

        $demandeurId = (int)($panne['demandeur_id'] ?? $panne['user_id'] ?? 0);
        if ($demandeurId > 0) {
            self::notifyUser($demandeurId, $titre, $message, 'reparation_terminee');
        }

        self::notifyRoles(['admin'], $titre, $message, 'reparation_terminee');
    }
}
