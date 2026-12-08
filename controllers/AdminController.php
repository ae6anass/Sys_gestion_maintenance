<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Equipement.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Panne.php';
require_once __DIR__ . '/../models/Intervention.php';
require_once __DIR__ . '/../services/NotificationService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class AdminController
{
    private static function parseDurationToMinutes(?string $text): int
    {
        if (!$text) {
            return 0;
        }
        $s = mb_strtolower(trim($text));
        if (preg_match('/^(\d+)\s*h\s*(\d+)?/', $s, $m)) {
            return ((int)$m[1] * 60) + (isset($m[2]) && $m[2] !== '' ? (int)$m[2] : 0);
        }
        if (preg_match('/^(\d+)\s*(min|m)/', $s, $m)) {
            return (int)$m[1];
        }
        if (is_numeric($s)) {
            return (int)round((float)$s * 60);
        }
        return 0;
    }

    private static function formatMonthFr(string $dateStr): array
    {
        $months = [
            1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.',
            5 => 'mai', 6 => 'juin', 7 => 'juil.', 8 => 'août',
            9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.',
        ];
        $dt = new DateTimeImmutable($dateStr);
        $key = $dt->format('Y-m');
        $mNum = (int)$dt->format('n');
        $label = ($months[$mNum] ?? $dt->format('M')) . ' ' . $dt->format('Y');
        return ['key' => $key, 'label' => $label];
    }

    public static function getDashboard(): void
    {
        AuthMiddleware::requireRole(['admin']);

        $equipements = Equipement::findAll();
        $pannes = Panne::findAll();
        $history = Intervention::getAllHistory();
        $users = User::findAll();

        $completedDurations = [];
        foreach ($history as $h) {
            if (in_array($h['statut'], ['réparée', 'non réparable'], true)) {
                $mins = self::parseDurationToMinutes($h['duree_reparation'] ?? null);
                if ($mins > 0) {
                    $completedDurations[] = $mins;
                }
            }
        }

        $avgMinutes = count($completedDurations) > 0
            ? (int)round(array_sum($completedDurations) / count($completedDurations))
            : 0;
        $avgDurationLabel = $avgMinutes > 0
            ? sprintf('%dh%02d', intdiv($avgMinutes, 60), $avgMinutes % 60)
            : '—';

        $stats = [
            'totalEquipements'     => count($equipements),
            'pannesActives'        => count(array_filter($pannes, static fn($p) => !in_array($p['statut'], ['réparée', 'non réparable'], true))),
            'reparationsTerminees' => count(array_filter($pannes, static fn($p) => $p['statut'] === 'réparée')),
            'avgDurationLabel'     => $avgDurationLabel,
            'totalUsers'           => count($users),
        ];

        $typeCounts = [];
        $monthCounts = [];
        $equipCounts = [];

        foreach ($pannes as $p) {
            $t = $p['equipement_type'] ?: 'autre';
            $typeCounts[$t] = ($typeCounts[$t] ?? 0) + 1;

            if (!empty($p['date_signalement'])) {
                $mInfo = self::formatMonthFr($p['date_signalement']);
                if (!isset($monthCounts[$mInfo['key']])) {
                    $monthCounts[$mInfo['key']] = ['key' => $mInfo['key'], 'label' => $mInfo['label'], 'count' => 0];
                }
                $monthCounts[$mInfo['key']]['count']++;
            }

            $eqId = (int)$p['equipement_id'];
            if (!isset($equipCounts[$eqId])) {
                $equipCounts[$eqId] = [
                    'id'     => $eqId,
                    'nom'    => $p['equipement_nom'],
                    'numero' => $p['numero_equipement'],
                    'type'   => $p['equipement_type'],
                    'etat'   => $p['equipement_etat'],
                    'count'  => 0,
                ];
            }
            $equipCounts[$eqId]['count']++;
        }

        $byType = [];
        foreach ($typeCounts as $type => $count) {
            $byType[] = ['type' => $type, 'count' => $count];
        }
        usort($byType, static fn($a, $b) => $b['count'] <=> $a['count']);

        ksort($monthCounts);
        $byMonth = array_values($monthCounts);

        $problematicEquipements = array_values($equipCounts);
        usort($problematicEquipements, static fn($a, $b) => $b['count'] <=> $a['count']);
        $problematicEquipements = array_slice($problematicEquipements, 0, 5);

        $recentPannes = array_slice($pannes, 0, 5);

        render('admin/dashboard', [
            'stats'                  => $stats,
            'byType'                 => $byType,
            'byMonth'                => $byMonth,
            'problematicEquipements' => $problematicEquipements,
            'recentPannes'           => $recentPannes,
        ]);
    }

    public static function getEquipements(): void
    {
        AuthMiddleware::requireRole(['admin']);

        $type = (string)($_GET['type'] ?? '');
        $etat = (string)($_GET['etat'] ?? '');
        $q = (string)($_GET['q'] ?? '');
        $edit = (int)($_GET['edit'] ?? 0);

        $equipements = Equipement::findAll(['type' => $type, 'etat' => $etat, 'q' => $q]);
        $allEquipements = Equipement::findAll();
        $types = array_values(array_unique(array_filter(array_column($allEquipements, 'type'))));
        $editEquipement = $edit > 0 ? Equipement::findById($edit) : null;

        render('admin/equipements', [
            'equipements'    => $equipements,
            'types'          => $types,
            'filters'        => ['type' => $type, 'etat' => $etat, 'q' => $q],
            'editEquipement' => $editEquipement,
        ]);
    }

    public static function createEquipement(): void
    {
        AuthMiddleware::requireRole(['admin']);
        try {
            Equipement::create($_POST);
            setFlash('success', 'Équipement ajouté avec succès.');
        } catch (Throwable $e) {
            setFlash('danger', $e->getMessage() ?: 'Erreur ajout équipement.');
        }
        redirect('/admin/equipements');
    }

    public static function updateEquipement(int $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        try {
            Equipement::update($id, $_POST);
            setFlash('success', 'Équipement modifié avec succès.');
        } catch (Throwable $e) {
            setFlash('danger', $e->getMessage() ?: 'Erreur modification équipement.');
        }
        redirect('/admin/equipements');
    }

    public static function deleteEquipement(int $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        Equipement::delete($id);
        setFlash('info', 'Équipement supprimé.');
        redirect('/admin/equipements');
    }

    public static function getUsers(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $role = (string)($_GET['role'] ?? '');
        $q = (string)($_GET['q'] ?? '');
        $users = User::findAll(['role' => $role, 'q' => $q]);

        render('admin/users', [
            'users'   => $users,
            'filters' => ['role' => $role, 'q' => $q],
        ]);
    }

    public static function updateUserRole(int $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $role = (string)($_POST['role'] ?? '');
        User::updateRole($id, $role);
        setFlash('success', 'Rôle utilisateur mis à jour.');
        redirect('/admin/users');
    }

    public static function deleteUser(int $id): void
    {
        $currentUser = AuthMiddleware::requireRole(['admin']);
        if ($id === (int)$currentUser['id']) {
            setFlash('warning', 'Vous ne pouvez pas supprimer votre propre compte actif.');
            redirect('/admin/users');
        }
        User::delete($id);
        setFlash('info', 'Utilisateur supprimé.');
        redirect('/admin/users');
    }

    public static function getPannes(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $priorite = (string)($_GET['priorite'] ?? '');
        $statut = (string)($_GET['statut'] ?? '');

        $pannes = Panne::findAll(['priorite' => $priorite, 'statut' => $statut]);
        $techniciens = User::findByRole('technicien');

        render('admin/pannes', [
            'pannes'      => $pannes,
            'techniciens' => $techniciens,
            'filters'     => ['priorite' => $priorite, 'statut' => $statut],
        ]);
    }

    public static function assignTechnicien(int $panneId): void
    {
        AuthMiddleware::requireRole(['admin']);
        $technicienId = (int)($_POST['technicien_id'] ?? 0);
        $panne = Panne::findById($panneId);

        if (!$panne || $technicienId <= 0) {
            setFlash('warning', 'Veuillez sélectionner un technicien.');
            redirect('/admin/pannes');
        }

        Intervention::assignOrAcceptPanne($panneId, $technicienId);
        NotificationService::notifyAssigned($panne, $technicienId);
        setFlash('success', 'Technicien assigné et notifié avec succès.');
        redirect('/admin/pannes');
    }

    public static function getHistorique(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $technicienId = (string)($_GET['technicien_id'] ?? '');
        $statut = (string)($_GET['statut'] ?? '');
        $q = (string)($_GET['q'] ?? '');

        $history = Intervention::getAllHistory([
            'technicien_id' => $technicienId,
            'statut'        => $statut,
            'q'             => $q,
        ]);
        $techniciens = User::findByRole('technicien');

        render('admin/historique', [
            'history'     => $history,
            'techniciens' => $techniciens,
            'filters'     => ['technicien_id' => $technicienId, 'statut' => $statut, 'q' => $q],
        ]);
    }

    public static function exportHistoriqueCsv(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $history = Intervention::getAllHistory($_GET);

        $esc = static fn(mixed $v): string => '"' . str_replace('"', '""', (string)($v ?? '')) . '"';
        $header = implode(';', [
            'ID',
            'Date',
            'Équipement',
            'N° Équipement',
            'Panne',
            'Statut',
            'Technicien',
            'Durée',
            'Pièces remplacées',
            'Diagnostic / Réparation',
        ]);

        $lines = [$header];
        foreach ($history as $h) {
            $techName = !empty($h['tech_prenom']) ? trim($h['tech_prenom'] . ' ' . ($h['tech_nom'] ?? '')) : '';
            $row = [
                $h['id'],
                formatDate($h['date_intervention'] ?? null),
                $h['equipement_nom'],
                $h['numero_equipement'] ?? '',
                $h['panne_description'],
                $h['statut'],
                $techName,
                $h['duree_reparation'] ?? '',
                $h['pieces_remplacees'] ?? '',
                $h['description_reparation'] ?? '',
            ];
            $lines[] = implode(';', array_map($esc, $row));
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="historique-maintenance.csv"');
        echo "\xEF\xBB\xBF" . implode("\n", $lines);
    }
}
