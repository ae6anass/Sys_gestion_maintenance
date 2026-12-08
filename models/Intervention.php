<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class Intervention
{
    private const ENRICHED_SELECT = '
        SELECT
            i.*,
            p.description AS panne_description,
            p.priorite,
            p.statut,
            p.date_signalement,
            p.user_id AS demandeur_id,
            d.nom AS demandeur_nom,
            d.prenom AS demandeur_prenom,
            d.email AS demandeur_email,
            COALESCE(e.id, p.equipement_id) AS equipement_id,
            COALESCE(e.nom, CONCAT("Équipement #", p.equipement_id)) AS equipement_nom,
            e.numero_equipement,
            e.type AS equipement_type,
            t.nom AS tech_nom,
            t.prenom AS tech_prenom
        FROM interventions i
        INNER JOIN pannes p ON p.id = i.panne_id
        LEFT JOIN equipements e ON e.id = p.equipement_id
        LEFT JOIN users d ON d.id = p.user_id
        LEFT JOIN users t ON t.id = i.technicien_id
    ';

    public static function getFirstIdForRole(string $role, int $userId): ?int
    {
        $pdo = getPDO();
        if ($role === 'technicien') {
            $stmt = $pdo->prepare('SELECT id FROM interventions WHERE technicien_id = ? ORDER BY id ASC LIMIT 1');
            $stmt->execute([$userId]);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (int)$id;
            }
        }
        $id = $pdo->query('SELECT id FROM interventions ORDER BY id ASC LIMIT 1')->fetchColumn();
        return $id !== false ? (int)$id : null;
    }

    public static function getTechnicianWorkspace(int $technicienId): array
    {
        $pdo = getPDO();

        $unassignedStmt = $pdo->query(
            "SELECT
                p.*,
                COALESCE(e.nom, CONCAT('Équipement #', p.equipement_id)) AS equipement_nom,
                e.numero_equipement,
                e.type AS equipement_type,
                u.nom AS demandeur_nom,
                u.prenom AS demandeur_prenom,
                u.service
             FROM pannes p
             LEFT JOIN equipements e ON e.id = p.equipement_id
             LEFT JOIN users u ON u.id = p.user_id
             WHERE p.statut = 'signalée'
             ORDER BY FIELD(p.priorite, 'urgente', 'moyenne', 'faible') ASC, p.date_signalement ASC"
        );
        $unassignedPannes = $unassignedStmt->fetchAll();

        $myStmt = $pdo->prepare(
            self::ENRICHED_SELECT . "
             WHERE i.technicien_id = ?
             ORDER BY FIELD(p.statut, 'en cours', 'en réparation', 'réparée', 'non réparable') ASC,
                      COALESCE(i.date_intervention, p.date_signalement) DESC"
        );
        $myStmt->execute([$technicienId]);
        $myInterventions = $myStmt->fetchAll();

        return [
            'unassignedPannes' => $unassignedPannes,
            'myInterventions'  => $myInterventions,
        ];
    }

    public static function assignOrAcceptPanne(int $panneId, int $technicienId): int
    {
        $pdo = getPDO();
        $pdo->beginTransaction();

        try {
            $pStmt = $pdo->prepare('SELECT id, equipement_id, statut FROM pannes WHERE id = ? LIMIT 1');
            $pStmt->execute([$panneId]);
            $panne = $pStmt->fetch();
            if (!$panne) {
                throw new RuntimeException('Panne introuvable.');
            }

            $iStmt = $pdo->prepare('SELECT id, date_intervention FROM interventions WHERE panne_id = ? LIMIT 1');
            $iStmt->execute([$panneId]);
            $existing = $iStmt->fetch();

            if ($existing) {
                $interventionId = (int)$existing['id'];
                $upd = $pdo->prepare(
                    'UPDATE interventions SET technicien_id = ?, date_intervention = COALESCE(date_intervention, NOW()) WHERE id = ?'
                );
                $upd->execute([$technicienId, $interventionId]);
            } else {
                $ins = $pdo->prepare(
                    "INSERT INTO interventions (panne_id, technicien_id, date_intervention, description_reparation, duree_reparation, pieces_remplacees)
                     VALUES (?, ?, NOW(), '', '', '')"
                );
                $ins->execute([$panneId, $technicienId]);
                $interventionId = (int)$pdo->lastInsertId();
            }

            $newStatut = $panne['statut'];
            if ($panne['statut'] === 'signalée') {
                $newStatut = 'en cours';
                $pdo->prepare("UPDATE pannes SET statut = 'en cours' WHERE id = ?")->execute([$panneId]);
            }

            if (!in_array($newStatut, ['réparée', 'non réparable'], true)) {
                $pdo->prepare("UPDATE equipements SET etat = 'en maintenance' WHERE id = ?")
                    ->execute([(int)$panne['equipement_id']]);
            }

            $pdo->commit();
            return $interventionId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function getById(int $interventionId): ?array
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare(self::ENRICHED_SELECT . ' WHERE i.id = ? LIMIT 1');
        $stmt->execute([$interventionId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function updateReport(int $interventionId, array $data): array
    {
        $pdo = getPDO();
        $pdo->beginTransaction();

        try {
            $existing = self::getById($interventionId);
            if (!$existing) {
                throw new RuntimeException('Intervention introuvable.');
            }

            $dateInput = trim((string)($data['date_intervention'] ?? ''));
            $dateFormatted = $dateInput !== ''
                ? (new DateTimeImmutable($dateInput))->format('Y-m-d H:i:s')
                : (new DateTimeImmutable())->format('Y-m-d H:i:s');

            $stmt = $pdo->prepare(
                'UPDATE interventions
                 SET date_intervention = ?, description_reparation = ?, duree_reparation = ?, pieces_remplacees = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $dateFormatted,
                trim((string)($data['description_reparation'] ?? '')),
                trim((string)($data['duree_reparation'] ?? '')),
                trim((string)($data['pieces_remplacees'] ?? '')),
                $interventionId,
            ]);

            $statut = (string)($data['statut'] ?? $existing['statut']);
            $targetPanneId = (int)($data['panne_id'] ?: $existing['panne_id']);
            if ($targetPanneId > 0 && in_array($statut, ['en cours', 'en réparation', 'réparée', 'non réparable'], true)) {
                $pdo->prepare('UPDATE pannes SET statut = ? WHERE id = ?')->execute([$statut, $targetPanneId]);
            }

            $targetEquipId = (int)($data['equipement_id'] ?: $existing['equipement_id']);
            if ($targetEquipId > 0) {
                $etat = match ($statut) {
                    'réparée'       => 'fonctionnel',
                    'non réparable' => 'hors service',
                    default         => 'en maintenance',
                };
                $pdo->prepare('UPDATE equipements SET etat = ? WHERE id = ?')->execute([$etat, $targetEquipId]);
            }

            $pdo->commit();
            return self::getById($interventionId) ?? $existing;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function getEquipmentHistory(int $equipementId): array
    {
        $pdo = getPDO();
        $eqStmt = $pdo->prepare('SELECT * FROM equipements WHERE id = ? LIMIT 1');
        $eqStmt->execute([$equipementId]);
        $equipement = $eqStmt->fetch() ?: null;

        $stmt = $pdo->prepare(
            self::ENRICHED_SELECT . '
             WHERE p.equipement_id = ?
             ORDER BY COALESCE(i.date_intervention, p.date_signalement) DESC'
        );
        $stmt->execute([$equipementId]);

        return [
            'equipement' => $equipement,
            'history'    => $stmt->fetchAll(),
        ];
    }

    public static function getAllHistory(array $filters = []): array
    {
        $pdo = getPDO();
        $sql = self::ENRICHED_SELECT . ' WHERE 1=1';
        $params = [];

        if (!empty($filters['technicien_id'])) {
            $sql .= ' AND i.technicien_id = ?';
            $params[] = (int)$filters['technicien_id'];
        }
        if (!empty($filters['statut'])) {
            $sql .= ' AND p.statut = ?';
            $params[] = $filters['statut'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim((string)$filters['q']) . '%';
            $sql .= ' AND (e.nom LIKE ? OR p.description LIKE ? OR i.description_reparation LIKE ? OR i.pieces_remplacees LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $sql .= ' ORDER BY COALESCE(i.date_intervention, p.date_signalement) DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
