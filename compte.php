<?php require 'config.php';$msg='';
if($_SERVER['REQUEST_METHOD']=='POST'){
 if(q('SELECT 1 FROM utilisateurs WHERE email=?',[$_POST['email']])->fetch())$msg='Cet email a déjà un compte.';
 else{$role=q('SELECT COUNT(*) FROM utilisateurs')->fetchColumn()?'employe':'admin';
  q('INSERT INTO utilisateurs(nom,prenom,telephone,service,email,mot_de_passe,role) VALUES(?,?,?,?,?,?,?)',[$_POST['nom'],$_POST['prenom'],$_POST['tel'],$_POST['service'],$_POST['email'],password_hash($_POST['password'],PASSWORD_DEFAULT),$role]);
  header('Location: index.php?ok=1');exit;}}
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

      <form id="signup-form" method="post">
        <div class="input-group">
          <label for="nom">Nom</label>
          <input id="nom" name="nom" type="text" placeholder="Bouzegar" required />
        </div>
        <div class="input-group">
          <label for="prenom">Prénom</label>
          <input id="prenom" name="prenom" type="text" placeholder="Amine" required />
        </div>
        <div class="input-group">
          <label for="tel">Téléphone</label>
          <input id="tel" name="tel" type="text" placeholder="06 10 10 10 10" />
        </div>
        <div class="input-group">
          <label for="service">Service</label>
          <input id="service" name="service" type="text" placeholder="Comptabilité" required />
        </div>
        <div class="input-group">
          <label for="Email">Email</label>
          <input id="Email" name="email" type="email" placeholder="example@gmail.com" required />
        </div>
        <div class="input-group">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" required />
        </div>
        <div class="auth-btn">
          <button type="submit" class="login-btn">Sign Up</button>
          <a href="index.php" class="login-btn">J'ai déja un compte</a>
        </div>
      </form>
      <div>
        <p id="message"><?= e($msg) ?></p>
      </div>
    </div>
  </body>
</html>
