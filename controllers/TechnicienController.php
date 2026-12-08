<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Intervention.php';
require_once __DIR__ . '/../models/Panne.php';
require_once __DIR__ . '/../services/NotificationService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class TechnicienController
{
    public static function getDashboard(): void
    {
        $user = AuthMiddleware::requireRole(['technicien']);
        $workspace = Intervention::getTechnicianWorkspace((int)$user['id']);
        $unassignedPannes = $workspace['unassignedPannes'];
        $myInterventions = $workspace['myInterventions'];

        $stats = [
            'disponibles' => count($unassignedPannes),
            'urgentes'    => count(array_filter($unassignedPannes, static fn($p) => $p['priorite'] === 'urgente')),
            'enCours'     => count(array_filter($myInterventions, static fn($i) => in_array($i['statut'], ['en cours', 'en réparation'], true))),
            'terminees'   => count(array_filter($myInterventions, static fn($i) => $i['statut'] === 'réparée')),
        ];

        render('technicians/dashboard', [
            'unassignedPannes' => $unassignedPannes,
            'myInterventions'  => $myInterventions,
            'stats'            => $stats,
        ]);
    }

    public static function getPannesList(): void
    {
        $user = AuthMiddleware::requireRole(['technicien']);
        $priorite = (string)($_GET['priorite'] ?? '');
        $statut = (string)($_GET['statut'] ?? '');

        $workspace = Intervention::getTechnicianWorkspace((int)$user['id']);
        $unassignedPannes = $workspace['unassignedPannes'];
        $myInterventions = $workspace['myInterventions'];

        if ($priorite !== '') {
            $unassignedPannes = array_values(array_filter($unassignedPannes, static fn($p) => $p['priorite'] === $priorite));
            $myInterventions = array_values(array_filter($myInterventions, static fn($i) => $i['priorite'] === $priorite));
        }
        if ($statut !== '') {
            $unassignedPannes = array_values(array_filter($unassignedPannes, static fn($p) => $p['statut'] === $statut));
            $myInterventions = array_values(array_filter($myInterventions, static fn($i) => $i['statut'] === $statut));
        }

        render('technicians/pannesList', [
            'unassignedPannes' => $unassignedPannes,
            'myInterventions'  => $myInterventions,
            'filters'          => ['priorite' => $priorite, 'statut' => $statut],
        ]);
    }

    public static function acceptPanne(int $panneId): void
    {
        $user = AuthMiddleware::requireRole(['technicien']);
        $techId = (int)$user['id'];
        $panne = Panne::findById($panneId);
        $interventionId = Intervention::assignOrAcceptPanne($panneId, $techId);

        if ($panne) {
            NotificationService::notifyAssigned($panne, $techId);
        }

        setFlash('success', 'Intervention acceptée. Vous pouvez compléter le rapport technique.');
        redirect("/technicians/interventions/{$interventionId}");
    }

    public static function getInterventionForm(int $interventionId): void
    {
        AuthMiddleware::requireRole(['technicien']);
        $intervention = Intervention::getById($interventionId);
        if (!$intervention) {
            http_response_code(404);
            echo 'Intervention introuvable';
            return;
        }

        render('technicians/interventionForm', ['intervention' => $intervention]);
    }

    public static function updateIntervention(int $interventionId): void
    {
        AuthMiddleware::requireRole(['technicien']);
        $statut = (string)($_POST['statut'] ?? '');

        $updated = Intervention::updateReport($interventionId, $_POST);
        if (in_array($statut, ['réparée', 'non réparable'], true)) {
            NotificationService::notifyCompleted($updated, $statut);
        }

        setFlash('success', "Intervention mise à jour (statut : {$statut}).");
        redirect('/technicians/dashboard');
    }

    public static function getEquipmentHistory(int $equipementId): void
    {
        AuthMiddleware::requireRole(['technicien']);
        $data = Intervention::getEquipmentHistory($equipementId);
        render('technicians/equipementHistory', $data);
    }
}
