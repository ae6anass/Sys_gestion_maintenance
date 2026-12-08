<?php require 'config.php';$msg=isset($_GET['ok'])?'Compte créé. Vous pouvez vous connecter.':'';
if($_SERVER['REQUEST_METHOD']=='POST'){
 $r=q('SELECT id,mot_de_passe FROM utilisateurs WHERE email=?',[$_POST['email']])->fetch();
 if($r&&password_verify($_POST['password'],$r['mot_de_passe'])){session_regenerate_id(true);$_SESSION['id']=$r['id'];header('Location: pannes.php');exit;}
 $msg='Email ou mot de passe incorrect.';}
?><!doctype html>
<html lang="fr">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Gestion de maintenance</title>
    <link rel="stylesheet" href="look.css" />
  </head>
  <body>
    <div class="login-container">
      <h1>Gestion de <span>maintenance</span></h1>
      <p class="subtitle">
        Suivez les pannes, les interventions et les équipements au même endroit.
      </p>

      <form id="signin-form" method="post">
        <div class="input-group">
          <label for="Email">Email</label>
          <input id="Email" name="email" type="email" placeholder="example@gmail.com" required />
        </div>
        <div class="input-group">
          <label for="password">password</label>
          <input id="password" name="password" type="password" required />
        </div>
        <div class="auth-btn">
          <button type="submit" class="login-btn">Sign In</button>
          <a href="compte.php" class="login-btn">Crée un compte</a>
        </div>
      </form>
      <div>
        <p id="message"><?= e($msg) ?></p>
      </div>
    </div>
  </body>
</html>
