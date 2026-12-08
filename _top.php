<?php $u=me();$page=basename($_SERVER['PHP_SELF']);
$n=q('SELECT COUNT(*) FROM notifications WHERE utilisateur_id=? AND lu=0',[$u['id']])->fetchColumn();
$menu=['pannes.php'=>$u['role']=='admin'?'Suivi':'Pannes'];
if($u['role']=='admin'){$menu['equipements.php']='Équipements';$menu['utilisateurs.php']='Utilisateurs';}
$menu+=['historique.php'=>'Historique','notifications.php'=>'Notifications'.($n?" ($n)":''),'profil.php'=>'Profil','logout.php'=>'Déconnexion'];
?><!doctype html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestion de maintenance</title>
<link rel="stylesheet" href="look.css">
</head>
<body class="app">
<div class="topbar">
  <h1>Gestion de <span>maintenance</span></h1>
  <nav class="menu"><?php foreach($menu as $f=>$l)echo '<a href="'.$f.'"'.($f==$page?' class="active"':'').'>'.e($l).'</a>';?></nav>
</div>
