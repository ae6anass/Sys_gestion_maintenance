<?php require 'config.php';need();$u=me();$msg=isset($_GET['ok'])?'Profil enregistré.':'';
if($_SERVER['REQUEST_METHOD']=='POST'){try{
 q('UPDATE utilisateurs SET nom=?,prenom=?,email=?,telephone=?,service=? WHERE id=?',[$_POST['nom'],$_POST['prenom'],$_POST['email'],$_POST['tel'],$_POST['service'],$u['id']]);
 if($_POST['password'])q('UPDATE utilisateurs SET mot_de_passe=? WHERE id=?',[password_hash($_POST['password'],PASSWORD_DEFAULT),$u['id']]);
 header('Location: profil.php?ok=1');exit;}catch(PDOException $x){$msg='Cet email est déjà utilisé.';}}
require '_top.php';?>
<div class="panel"><h2>Mon profil</h2>
<form method="post"><div class="grid">
<div class="input-group"><label for="nom">Nom</label><input id="nom" name="nom" value="<?= e($u['nom']) ?>" required></div>
<div class="input-group"><label for="prenom">Prénom</label><input id="prenom" name="prenom" value="<?= e($u['prenom']) ?>" required></div>
<div class="input-group"><label for="tel">Téléphone</label><input id="tel" name="tel" value="<?= e($u['telephone']) ?>"></div>
<div class="input-group"><label for="service">Service</label><input id="service" name="service" value="<?= e($u['service']) ?>"></div>
<div class="input-group"><label for="Email">Email</label><input id="Email" name="email" type="email" value="<?= e($u['email']) ?>" required></div>
<div class="input-group"><label for="password">Nouveau mot de passe (facultatif)</label><input id="password" name="password" type="password"></div>
</div>
<p class="subtitle">Rôle : <?= e($u['role']) ?></p>
<button class="login-btn">Enregistrer</button></form>
<p id="message"><?= e($msg) ?></p></div>
<?php require '_bottom.php';
