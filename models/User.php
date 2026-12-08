<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class DomainExceptionCode extends RuntimeException
{
    public function __construct(string $message, public readonly string $errorCode = '')
    {
        parent::__construct($message);
    }
}

class User
{
    private const SAFE_COLUMNS = 'id, nom, prenom, email, telephone, service, role, created_at';

    public static function sanitize(?array $user): ?array
    {
        if (!$user) {
            return null;
        }
        unset($user['mot_de_passe']);
        return $user;
    }

    public static function findAll(array $filters = []): array
    {
        $pdo = getPDO();
        $sql = 'SELECT ' . self::SAFE_COLUMNS . ' FROM users WHERE 1=1';
        $params = [];

        if (!empty($filters['role'])) {
            $sql .= ' AND role = ?';
            $params[] = $filters['role'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim((string)$filters['q']) . '%';
            $sql .= ' AND (nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR service LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $sql .= ' ORDER BY id ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT ' . self::SAFE_COLUMNS . ' FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $pdo = getPDO();
        $normalized = mb_strtolower(trim($email));
        $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1');
        $stmt->execute([$normalized]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param string|string[] $roles
     */
    public static function findByRole(string|array $roles): array
    {
        $allowed = is_array($roles) ? array_values($roles) : [$roles];
        if (empty($allowed)) {
            return [];
        }

        $pdo = getPDO();
        $placeholders = implode(',', array_fill(0, count($allowed), '?'));
        $stmt = $pdo->prepare('SELECT ' . self::SAFE_COLUMNS . " FROM users WHERE role IN ({$placeholders}) ORDER BY prenom ASC, nom ASC");
        $stmt->execute($allowed);
        return $stmt->fetchAll();
    }

    public static function create(array $data): array
    {
        $pdo = getPDO();
        $normalizedEmail = mb_strtolower(trim((string)($data['email'] ?? '')));

        if (self::findByEmail($normalizedEmail) !== null) {
            throw new DomainExceptionCode('Cet email est déjà utilisé.', 'DUPLICATE_EMAIL');
        }

        $totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $role = !empty($data['role']) ? (string)$data['role'] : ($totalUsers === 0 ? 'admin' : 'employe');

        $stmt = $pdo->prepare(
            'INSERT INTO users (nom, prenom, email, telephone, service, role, mot_de_passe)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim((string)($data['nom'] ?? '')),
            trim((string)($data['prenom'] ?? '')),
            $normalizedEmail,
            trim((string)($data['telephone'] ?? '')),
            trim((string)($data['service'] ?? '')),
            $role,
            password_hash((string)($data['password'] ?? ''), PASSWORD_DEFAULT),
        ]);

        return self::findById((int)$pdo->lastInsertId()) ?? [];
    }

    public static function updateProfile(int $id, array $data): ?array
    {
        $pdo = getPDO();
        $existing = self::findById($id);
        if (!$existing) {
            return null;
        }

        $normalizedEmail = mb_strtolower(trim((string)($data['email'] ?? '')));
        $conflictStmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? AND id <> ? LIMIT 1');
        $conflictStmt->execute([$normalizedEmail, $id]);
        if ($conflictStmt->fetchColumn() !== false) {
            throw new DomainExceptionCode('Cet email est déjà utilisé par un autre compte.', 'DUPLICATE_EMAIL');
        }

        $password = trim((string)($data['password'] ?? ''));
        if ($password !== '') {
            $stmt = $pdo->prepare(
                'UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ?, service = ?, mot_de_passe = ? WHERE id = ?'
            );
            $stmt->execute([
                trim((string)($data['nom'] ?? '')),
                trim((string)($data['prenom'] ?? '')),
                $normalizedEmail,
                trim((string)($data['telephone'] ?? '')),
                trim((string)($data['service'] ?? '')),
                password_hash($password, PASSWORD_DEFAULT),
                $id,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ?, service = ? WHERE id = ?'
            );
            $stmt->execute([
                trim((string)($data['nom'] ?? '')),
                trim((string)($data['prenom'] ?? '')),
                $normalizedEmail,
                trim((string)($data['telephone'] ?? '')),
                trim((string)($data['service'] ?? '')),
                $id,
            ]);
        }

        return self::findById($id);
    }

    public static function updateRole(int $id, string $role): ?array
    {
        if (!in_array($role, ['employe', 'technicien', 'admin'], true)) {
            return null;
        }
        $pdo = getPDO();
        $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$role, $id]);
        return self::findById($id);
    }

    public static function delete(int $id): bool
    {
        $pdo = getPDO();
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public static function verifyPassword(string $password, string $storedHash): bool
    {
        return password_verify($password, $storedHash);
    }
}
