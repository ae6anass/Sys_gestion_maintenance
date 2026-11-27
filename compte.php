<?php require "config.php";
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $p = q('SELECT 1 FROM utilisateurs WHERE email = ?', [$email])->fetch();
    if ($p) {
        $msg = 'compte existe déja';
    } else {
        $service = $_POST['service'] ?? 'employe';
        $hash = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
        q('INSERT INTO utilisateurs(nom,prenom,email,telephone,service,role,mot_de_passe) VALUES(?,?,?,?,?,?,?)', [$_POST['nom'] ?? '', $_POST['prenom'] ?? '', $email, $_POST['telephone'] ?? '', $service, $service, $hash]);
        header('Location: index.php');
        exit;
    }
}
require '_auth_top.php';
?>
<section class="glass-card wide">
    <a href="index.php" class="close-btn" aria-label="Retour à la connexion">&times;</a>

    <h1>Créer un compte</h1>

    <form method="POST">
        <div class="field-row">
            <div class="field">
                <label class="sr-only" for="nom">Nom</label>
                <input type="text" name="nom" id="nom" placeholder="Nom" value="<?= e($_POST['nom'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label class="sr-only" for="prenom">Prénom</label>
                <input type="text" name="prenom" id="prenom" placeholder="Prénom" value="<?= e($_POST['prenom'] ?? '') ?>" required>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label class="sr-only" for="telephone">Téléphone</label>
                <input type="text" name="telephone" id="telephone" placeholder="Téléphone" value="<?= e($_POST['telephone'] ?? '') ?>" required>
            </div>
            <div class="field select-field">
                <label class="sr-only" for="service">Service</label>
                <select name="service" id="service" required>
                    <option value="employe">Employé</option>
                    <option value="technicien">Technicien</option>
                    <option value="admin">Administration</option>
                </select>
            </div>
        </div>

        <div class="field">
            <label class="sr-only" for="email">Email</label>
            <input type="email" name="email" id="email" placeholder="Email" value="<?= e($_POST['email'] ?? '') ?>" required>
            <svg class="icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M2 5.5A1.5 1.5 0 0 1 3.5 4h17A1.5 1.5 0 0 1 22 5.5v.4l-10 6.2L2 5.9v-.4Zm0 3.1V18.5A1.5 1.5 0 0 0 3.5 20h17a1.5 1.5 0 0 0 1.5-1.5V8.6l-9.5 5.9a1 1 0 0 1-1 0L2 8.6Z" />
            </svg>
        </div>

        <div class="field">
            <label class="sr-only" for="password">Mot de passe</label>
            <input type="password" name="password" id="password" placeholder="Mot de passe" required>
            <svg class="icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M17 9V7a5 5 0 0 0-10 0v2H5.5A1.5 1.5 0 0 0 4 10.5v9A1.5 1.5 0 0 0 5.5 21h13a1.5 1.5 0 0 0 1.5-1.5v-9A1.5 1.5 0 0 0 18.5 9H17ZM9 7a3 3 0 0 1 6 0v2H9V7Z" />
            </svg>
        </div>

        <button type="submit" class="btn-primary">Créer le compte</button>

        <?php if ($msg): ?><p class="error" role="alert"><?= e($msg) ?></p><?php endif; ?>
    </form>

    <p class="switch">Déjà un compte ? <a href="index.php">Se connecter</a></p>
</section>
<?php require '_auth_bottom.php';
