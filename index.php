<?php require "config.php";
session_start();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $mdp = $_POST['password'] ?? '';
    $p = q('SELECT id,mot_de_passe FROM utilisateurs WHERE email = ?', [$email])->fetch();
    if ($p && password_verify($mdp, $p['mot_de_passe'])) {
        $_SESSION['id'] = $p['id'];
        header('Location: profil.php');
        exit;
    }
    $msg = 'Email ou mot de passe incorrect';
}
require '_auth_top.php';
?>
<section class="glass-card" id="login-card">
    <button type="button" class="close-btn" id="close-card" aria-label="Fermer">&times;</button>

    <h1>Connexion</h1>

    <form method="POST">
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

        <div class="options">
            <label><input type="checkbox" name="remember" checked> Se souvenir de moi</label>
            <a href="#">Mot de passe oublié ?</a>
        </div>

        <button type="submit" class="btn-primary">Se connecter</button>

        <?php if ($msg): ?><p class="error" role="alert"><?= e($msg) ?></p><?php endif; ?>
    </form>

    <p class="switch">Pas encore de compte ? <a href="compte.php">S'inscrire</a></p>
</section>

<script>
    (function() {
        var card = document.getElementById('login-card');
        document.getElementById('close-card').addEventListener('click', function() {
            card.hidden = true;
        });
        document.getElementById('nav-login').addEventListener('click', function(ev) {
            ev.preventDefault();
            card.hidden = false;
            document.getElementById('email').focus();
        });
    })();
</script>
<?php require '_auth_bottom.php';
