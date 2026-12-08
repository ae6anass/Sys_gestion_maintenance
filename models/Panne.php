<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class Panne
{
    private const BASE_SELECT = '
        SELECT
            p.*,
            e.nom AS equipement_nom,
            e.numero_equipement,
            e.type AS equipement_type,
            e.marque AS equipement_marque,
            e.etat AS equipement_etat,
            u.nom AS demandeur_nom,
            u.prenom AS demandeur_prenom,
            u.email AS demandeur_email,
            u.service AS service,
            i.id AS intervention_id,
            i.technicien_id,
            t.nom AS tech_nom,
            t.prenom AS tech_prenom,
            i.date_intervention,
            i.description_reparation,
            i.duree_reparation,
            i.pieces_remplacees
        FROM pannes p
        LEFT JOIN equipements e ON e.id = p.equipement_id
        LEFT JOIN users u ON u.id = p.user_id
        LEFT JOIN interventions i ON i.panne_id = p.id
        LEFT JOIN users t ON t.id = i.technicien_id
    ';

    public static function findAll(array $filters = []): array
    {
        $pdo = getPDO();
        $sql = self::BASE_SELECT . ' WHERE 1=1';
        $params = [];

        if (!empty($filters['user_id'])) {
            $sql .= ' AND p.user_id = ?';
            $params[] = (int)$filters['user_id'];
        }
        if (!empty($filters['priorite'])) {
            $sql .= ' AND p.priorite = ?';
            $params[] = $filters['priorite'];
        }
        if (!empty($filters['statut'])) {
            $sql .= ' AND p.statut = ?';
            $params[] = $filters['statut'];
        }
        if (!empty($filters['onlyClosed'])) {
            $sql .= " AND p.statut IN ('réparée', 'non réparable')";
        }
        if (!empty($filters['onlyOpen'])) {
            $sql .= " AND p.statut NOT IN ('réparée', 'non réparable')";
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim((string)$filters['q']) . '%';
            $sql .= ' AND (p.description LIKE ? OR e.nom LIKE ? OR e.numero_equipement LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $sql .= " ORDER BY (p.statut IN ('réparée', 'non réparable')) ASC, FIELD(p.priorite, 'urgente', 'moyenne', 'faible') ASC, p.date_signalement DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare(self::BASE_SELECT . ' WHERE p.id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(int $equipementId, int $userId, string $description, string $priorite = 'moyenne'): array
    {
        $pdo = getPDO();
        if (!in_array($priorite, ['faible', 'moyenne', 'urgente'], true)) {
            $priorite = 'moyenne';
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO pannes (equipement_id, user_id, description, priorite, statut)
                 VALUES (?, ?, ?, ?, 'signalée')"
            );
            $stmt->execute([$equipementId, $userId, trim($description), $priorite]);
            $panneId = (int)$pdo->lastInsertId();

            $eqStmt = $pdo->prepare("UPDATE equipements SET etat = 'en panne' WHERE id = ?");
            $eqStmt->execute([$equipementId]);

            $pdo->commit();
            return self::findById($panneId) ?? [];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
