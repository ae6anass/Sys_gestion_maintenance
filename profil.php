<?php require_once __DIR__ . '/config.php';
need();
$u = me();
$msg = isset($_GET['ok']) ? 'Profil enregistré.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        q('UPDATE utilisateurs SET nom=?,prenom=?,email=?,telephone=?,service=?,role=? WHERE id=?', [$_POST['nom'] ?? '', $_POST['prenom'] ?? '', $_POST['email'] ?? '', $_POST['telephone'] ?? '', $_POST['service'] ?? '', $_POST['service'] ?? '', $u['id']]);
        if (!empty($_POST['password'])) {
            q('UPDATE utilisateurs SET mot_de_passe=? WHERE id=?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $u['id']]);
        }
        header('Location: profil.php?ok=1');
        exit;
    } catch (PDOException $x) {
        $msg = 'Cet email est déjà utilisé.';
    }
}

require '_top.php'; ?>
<div class="panel">
    <h2>Mon profil</h2>
    <form method="post">
        <div class="grid">
            <div class="input-group"><label for="nom">Nom</label><input id="nom" name="nom" value="<?= e($u['nom']) ?>" required></div>
            <div class="input-group"><label for="prenom">Prénom</label><input id="prenom" name="prenom" value="<?= e($u['prenom']) ?>" required></div>
            <div class="input-group"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" value="<?= e($u['telephone']) ?>"></div>
            <div class="input-group"><label for="service">Service</label>
                <select id="service" name="service">
                    <option value="employe" <?= $u['service'] === 'employe' ? 'selected' : '' ?>>Employé</option>
                    <option value="technicien" <?= $u['service'] === 'technicien' ? 'selected' : '' ?>>Technicien</option>
                    <option value="administration" <?= $u['service'] === 'administration' ? 'selected' : '' ?>>Administration</option>
                </select>
            </div>
            <div class="input-group"><label for="Email">Email</label><input id="Email" name="email" type="email" value="<?= e($u['email']) ?>" required></div>
            <div class="input-group"><label for="password">Nouveau mot de passe (facultatif)</label><input id="password" name="password" type="password"></div>
        </div>
        <p class="subtitle">Rôle : <?= e($u['role']) ?></p>
        <button class="login-btn">Enregistrer</button>
    </form>
    <p id="message"><?= e($msg) ?></p>
</div>
<?php require '_bottom.php';
