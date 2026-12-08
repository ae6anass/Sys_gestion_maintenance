<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Panne.php';
require_once __DIR__ . '/../models/Equipement.php';
require_once __DIR__ . '/../services/NotificationService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class UserController
{
    public static function getDashboard(): void
    {
        $user = AuthMiddleware::requireRole(['employe']);
        $myPannes = Panne::findAll(['user_id' => (int)$user['id']]);

        $stats = [
            'total'     => count($myPannes),
            'enAttente' => count(array_filter($myPannes, static fn($p) => $p['statut'] === 'signalée')),
            'enCours'   => count(array_filter($myPannes, static fn($p) => in_array($p['statut'], ['en cours', 'en réparation'], true))),
            'terminees' => count(array_filter($myPannes, static fn($p) => in_array($p['statut'], ['réparée', 'non réparable'], true))),
        ];
        $activePannes = array_values(array_filter(
            $myPannes,
            static fn($p) => !in_array($p['statut'], ['réparée', 'non réparable'], true)
        ));

        render('users/dashboard', [
            'activePannes' => $activePannes,
            'stats'        => $stats,
        ]);
    }

    public static function getReportForm(): void
    {
        AuthMiddleware::requireRole(['employe']);
        $equipements = Equipement::findAll();
        render('users/reportForm', ['equipements' => $equipements, 'error' => null]);
    }

    public static function createPanne(): void
    {
        $user = AuthMiddleware::requireRole(['employe']);
        $equipementId = (int)($_POST['equipement_id'] ?? 0);
        $description = trim((string)($_POST['description'] ?? ''));
        $priorite = (string)($_POST['priorite'] ?? 'moyenne');

        if ($equipementId <= 0 || $description === '') {
            $equipements = Equipement::findAll();
            render('users/reportForm', [
                'equipements' => $equipements,
                'error'       => 'Veuillez sélectionner un équipement et décrire le problème.',
            ], 400);
            return;
        }

        $panne = Panne::create($equipementId, (int)$user['id'], $description, $priorite);
        NotificationService::notifyNewPanne($panne);
        setFlash('success', 'Panne signalée avec succès. Les techniciens ont été notifiés.');
        redirect('/users/pannes');
    }

    public static function getPannesList(): void
    {
        $user = AuthMiddleware::requireRole(['employe']);
        $priorite = (string)($_GET['priorite'] ?? '');
        $statut = (string)($_GET['statut'] ?? '');

        $pannes = Panne::findAll([
            'user_id'  => (int)$user['id'],
            'priorite' => $priorite,
            'statut'   => $statut,
        ]);

        render('users/pannesList', [
            'pannes'  => $pannes,
            'filters' => ['priorite' => $priorite, 'statut' => $statut],
        ]);
    }

    public static function getPanneDetail(int $panneId): void
    {
        $user = AuthMiddleware::requireRole(['employe']);
        $panne = Panne::findById($panneId);
        if (!$panne || ((int)$panne['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin')) {
            http_response_code(404);
            echo 'Panne introuvable';
            return;
        }
        render('users/panneDetail', ['panne' => $panne]);
    }

    public static function getHistorique(): void
    {
        $user = AuthMiddleware::requireRole(['employe']);
        $pannes = Panne::findAll([
            'user_id'    => (int)$user['id'],
            'onlyClosed' => true,
        ]);
        render('users/historique', ['pannes' => $pannes]);
    }
}
