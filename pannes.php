<?php require 'config.php';need();$u=me();
if($_SERVER['REQUEST_METHOD']=='POST'){$a=$_POST['action']??'';$id=(int)($_POST['id']??0);
 if($a=='declarer'&&$u['role']=='employe'){
  q('INSERT INTO pannes(equipement_id,utilisateur_id,description,date_signalement,priorite) VALUES(?,?,?,CURDATE(),?)',[$_POST['equipement'],$u['id'],$_POST['description'],$_POST['priorite']]);
  q('INSERT INTO interventions(panne_id) VALUES(?)',[$db->lastInsertId()]);
  q("UPDATE equipements SET etat='en panne' WHERE id=?",[$_POST['equipement']]);
  notify(ids(['admin','technicien']),'Nouvelle panne signalée (priorité '.$_POST['priorite'].').');}
 elseif($a=='accepter'&&$u['role']=='technicien')assigner($id,$u['id']);
 elseif($a=='assigner'&&$u['role']=='admin'&&!empty($_POST['technicien']))assigner($id,(int)$_POST['technicien']);
 elseif($a=='maj'&&$u['role']=='technicien'&&in_array($_POST['statut'],array_slice($ST,1))&&q('SELECT 1 FROM interventions WHERE panne_id=? AND technicien_id=?',[$id,$u['id']])->fetch()){
  q('UPDATE interventions SET date_intervention=?,description=?,duree=?,pieces=? WHERE panne_id=?',[$_POST['date']?:null,$_POST['description'],$_POST['duree']?:null,$_POST['pieces'],$id]);
  statut($id,$_POST['statut']);}
 header('Location: pannes.php');exit;}
require '_top.php';$emp=$u['role']=='employe';
if($emp):?>
<div class="panel">
  <h2>Signaler une panne</h2>
  <form method="post">
    <input type="hidden" name="action" value="declarer">
    <div class="grid">
      <div class="input-group"><label for="equipement">Équipement concerné</label>
        <select id="equipement" name="equipement"><?php foreach(q('SELECT id,nom,numero FROM equipements ORDER BY nom')->fetchAll() as $r)echo '<option value="'.$r['id'].'">'.e($r['nom'].' ('.$r['numero'].')').'</option>';?></select></div>
      <div class="input-group"><label for="priorite">Priorité</label>
        <select id="priorite" name="priorite"><?= opts(['faible','moyenne','urgente'],'moyenne') ?></select></div>
    </div>
    <div class="input-group"><label for="description">Description du problème</label><textarea id="description" name="description" rows="3" required></textarea></div>
    <button class="login-btn">Signaler</button>
  </form>
</div>
<?php endif;?>
<div class="panel">
  <h2><?= $emp?'Mes demandes':'Pannes et interventions' ?></h2>
  <?php tableau(pannes($emp?'p.utilisateur_id=?':'1',$emp?[$u['id']]:[]));?>
</div>
<?php require '_bottom.php';
