<?php
require_once __DIR__ . '/config.php';;
$u = me();
if (!$u) {
    $menu = ["index.php" => "Connexion"];
} else {
    $menu = ["profil.php" => "profil", "logout.php" => "Déconnexion"];
    if ($u['role'] === 'admin' || $u['role'] === 'technicien') {
        $menu["pannes_technicien.php"] = "pannes";
        $menu["equipements.php"] = "equipements";
        $menu["interventions.php"] = "interventions";
    } else {
        $menu["pannes_user.php"] = "pannes";
    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Gestion des maintenances</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <nav class="site-nav">
        <div class="nav-container">

            <a href="index.php" class="site-logo">
                Gestion<span>.</span>
            </a>

            <div class="nav-links">
                <?php foreach ($menu as $page => $label): ?>
                    <a href="<?= e($page) ?>">
                        <?= e($label) ?>
                    </a>
                <?php endforeach; ?>
            </div>

        </div>
    </nav>