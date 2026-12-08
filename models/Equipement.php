<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class Equipement
{
    public static function findAll(array $filters = []): array
    {
        $pdo = getPDO();
        $sql = 'SELECT * FROM equipements WHERE 1=1';
        $params = [];

        if (!empty($filters['type'])) {
            $sql .= ' AND type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['etat'])) {
            $sql .= ' AND etat = ?';
            $params[] = $filters['etat'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim((string)$filters['q']) . '%';
            $sql .= ' AND (nom LIKE ? OR numero_equipement LIKE ? OR marque LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $sql .= ' ORDER BY nom ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT * FROM equipements WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getFirstId(): ?int
    {
        $pdo = getPDO();
        $val = $pdo->query('SELECT id FROM equipements ORDER BY id ASC LIMIT 1')->fetchColumn();
        return $val !== false ? (int)$val : null;
    }

    public static function create(array $data): array
    {
        $pdo = getPDO();
        $numero = trim((string)($data['numero_equipement'] ?? ''));

        $check = $pdo->prepare('SELECT id FROM equipements WHERE LOWER(numero_equipement) = ? LIMIT 1');
        $check->execute([mb_strtolower($numero)]);
        if ($check->fetchColumn() !== false) {
            throw new RuntimeException('Ce numéro d’équipement existe déjà.');
        }

        $dateAchat = trim((string)($data['date_achat'] ?? ''));
        $stmt = $pdo->prepare(
            'INSERT INTO equipements (numero_equipement, nom, type, marque, date_achat, etat)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $numero,
            trim((string)($data['nom'] ?? '')),
            trim((string)($data['type'] ?? '')),
            trim((string)($data['marque'] ?? '')),
            $dateAchat !== '' ? $dateAchat : null,
            (string)($data['etat'] ?? 'fonctionnel'),
        ]);

        return self::findById((int)$pdo->lastInsertId()) ?? [];
    }

    public static function update(int $id, array $data): ?array
    {
        $pdo = getPDO();
        $existing = self::findById($id);
        if (!$existing) {
            return null;
        }

        $numero = trim((string)($data['numero_equipement'] ?? $existing['numero_equipement']));
        $check = $pdo->prepare('SELECT id FROM equipements WHERE LOWER(numero_equipement) = ? AND id <> ? LIMIT 1');
        $check->execute([mb_strtolower($numero), $id]);
        if ($check->fetchColumn() !== false) {
            throw new RuntimeException('Ce numéro d’équipement existe déjà.');
        }

        $dateAchat = array_key_exists('date_achat', $data)
            ? (trim((string)$data['date_achat']) !== '' ? trim((string)$data['date_achat']) : null)
            : $existing['date_achat'];

        $stmt = $pdo->prepare(
            'UPDATE equipements
             SET numero_equipement = ?, nom = ?, type = ?, marque = ?, date_achat = ?, etat = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $numero,
            trim((string)($data['nom'] ?? $existing['nom'])),
            trim((string)($data['type'] ?? $existing['type'])),
            trim((string)($data['marque'] ?? $existing['marque'])),
            $dateAchat,
            (string)($data['etat'] ?? $existing['etat']),
            $id,
        ]);

        return self::findById($id);
    }

    public static function delete(int $id): bool
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare('DELETE FROM equipements WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }
}
