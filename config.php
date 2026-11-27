<?php
session_start();
$db = new PDO('mysql:host=localhost;dbname=maintenance;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function q($sql, $p = [])
{
    global $db;
    $s = $db->prepare($sql);
    $s->execute($p);
    return $s;
}
function me()
{
    static $u = false;
    if ($u === false) $u = isset($_SESSION['id']) ? (q('SELECT id,nom,prenom,email,telephone,service,role FROM utilisateurs WHERE id=?', [$_SESSION['id']])->fetch() ?: null) : null;
    return $u;
}
function need(...$roles)
{
    $u = me();
    if (!$u) {
        header('Location: index.php');
        exit;
    }
    if ($roles && !in_array($u['role'], $roles)) {
        header('Location: pannes.php');
        exit;
    }
}
