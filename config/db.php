<?php
declare(strict_types=1);

require_once __DIR__ . '/seed.php';

/**
 * Returns a shared PDO instance connected to the MySQL database.
 * Automatically creates the database, tables, and initial demo rows if missing.
 */
function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . '/config.php';
    $db = $config['db'];

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $serverDsn = sprintf(
        'mysql:host=%s;port=%s;charset=%s',
        $db['host'],
        $db['port'],
        $db['charset']
    );

    $serverPdo = new PDO($serverDsn, $db['user'], $db['pass'], $options);
    $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', $db['name']);
    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $db['host'],
        $db['port'],
        $dbName,
        $db['charset']
    );

    $pdo = new PDO($dsn, $db['user'], $db['pass'], $options);
    ensureSchemaInitialized($pdo);

    return $pdo;
}

/**
 * Runs schema creation and initial seeding if the users table does not exist yet.
 */
function ensureSchemaInitialized(PDO $pdo): void
{
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->fetchColumn() !== false) {
        return;
    }

    $schemaSql = file_get_contents(__DIR__ . '/schema.sql');
    if ($schemaSql === false) {
        throw new RuntimeException('Impossible de lire config/schema.sql.');
    }

    // Remove SQL line comments and skip CREATE DATABASE / USE statements
    $cleanedSql = preg_replace('/^\s*--.*$/m', '', $schemaSql) ?? $schemaSql;
    $statements = array_filter(
        array_map('trim', explode(';', $cleanedSql)),
        static function (string $sql): bool {
            if ($sql === '') {
                return false;
            }
            $upper = strtoupper(ltrim($sql));
            return !str_starts_with($upper, 'CREATE DATABASE') && !str_starts_with($upper, 'USE ');
        }
    );

    foreach ($statements as $sql) {
        $pdo->exec($sql);
    }

    seedDemoData($pdo);
}
