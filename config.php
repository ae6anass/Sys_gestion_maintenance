<?php
session_start();
$db=new PDO('mysql:host=localhost;dbname=maintenance;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$ST=['signalée','en cours','en réparation','réparée','non réparable'];
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function q($sql,$p=[]){global $db;$s=$db->prepare($sql);$s->execute($p);return $s;}
function me(){static $u=false;if($u===false)$u=isset($_SESSION['id'])?(q('SELECT id,nom,prenom,email,telephone,service,role FROM utilisateurs WHERE id=?',[$_SESSION['id']])->fetch()?:null):null;return $u;}
function need(...$roles){$u=me();if(!$u){header('Location: index.php');exit;}if($roles&&!in_array($u['role'],$roles)){header('Location: pannes.php');exit;}}
function ids($roles){return q('SELECT id FROM utilisateurs WHERE role IN ('.implode(',',array_fill(0,count($roles),'?')).')',$roles)->fetchAll(PDO::FETCH_COLUMN);}
function notify($ids,$msg){foreach(array_unique($ids) as $i){q('INSERT INTO notifications(utilisateur_id,message) VALUES(?,?)',[$i,$msg]);@mail(q('SELECT email FROM utilisateurs WHERE id=?',[$i])->fetchColumn(),'Gestion de maintenance',$msg);}}
function opts($l,$sel=''){$h='';foreach($l as $v)$h.='<option'.($v==$sel?' selected':'').'>'.e($v).'</option>';return $h;}
function hid($a,$id){return '<input type="hidden" name="action" value="'.$a.'"><input type="hidden" name="id" value="'.(int)$id.'">';}
function statut($pid,$s){$p=q('SELECT p.utilisateur_id,p.equipement_id,e.nom FROM pannes p JOIN equipements e ON e.id=p.equipement_id WHERE p.id=?',[$pid])->fetch();
 q('UPDATE pannes SET statut=? WHERE id=?',[$s,$pid]);
 q('UPDATE equipements SET etat=? WHERE id=?',[['réparée'=>'en service','non réparable'=>'hors service'][$s]??'en maintenance',$p['equipement_id']]);
 notify(array_merge([$p['utilisateur_id']],$s=='réparée'?ids(['admin']):[]),'Panne « '.$p['nom'].' » : statut « '.$s.' ».');}
function assigner($pid,$tid){q('UPDATE interventions SET technicien_id=?,date_intervention=IFNULL(date_intervention,CURDATE()) WHERE panne_id=?',[$tid,$pid]);
 notify([$tid],'Une intervention vous a été assignée.');
 if(q('SELECT statut FROM pannes WHERE id=?',[$pid])->fetchColumn()=='signalée')statut($pid,'en cours');}
function pannes($where='1',$p=[]){return q("SELECT p.*,e.nom enom,u.prenom,u.nom unom,i.technicien_id,i.description rep,i.duree,i.pieces,t.prenom tp,t.nom tn FROM pannes p JOIN equipements e ON e.id=p.equipement_id JOIN utilisateurs u ON u.id=p.utilisateur_id LEFT JOIN interventions i ON i.panne_id=p.id LEFT JOIN utilisateurs t ON t.id=i.technicien_id WHERE $where ORDER BY p.statut IN ('réparée','non réparable'),FIELD(p.priorite,'urgente','moyenne','faible'),p.id DESC",$p)->fetchAll();}
function tableau($rows,$act=true){global $ST;$u=me();
 $T=$u['role']=='admin'?q("SELECT id,prenom,nom FROM utilisateurs WHERE role='technicien'")->fetchAll():[];
 if(!$rows){echo '<p class="subtitle">Aucune panne pour le moment.</p>';return;}
 echo '<div class="table-wrap"><table><tr><th>Équipement</th><th>Panne</th><th>Statut</th><th>Technicien</th><th>Réparation</th>'.($act?'<th>Action</th>':'').'</tr>';
 foreach($rows as $r){$s=array_search($r['statut'],$ST);
  echo '<tr><td>'.e($r['enom']).'</td><td>'.e($r['description']).'<br><small>'.e($r['prenom'].' '.$r['unom'].', '.$r['date_signalement'].', priorité '.$r['priorite']).'</small></td><td><span class="tag s'.$s.'">'.e($r['statut']).'</span></td><td>'.($r['tp']?e($r['tp'].' '.$r['tn']):'—').'</td><td>'.($r['rep']?e($r['rep']).'<br><small>'.e($r['duree']).' h, '.e($r['pieces']?:'aucune pièce').'</small>':'—').'</td>';
  if($act){echo '<td>';if($s<3){
   if($u['role']=='technicien'&&!$r['technicien_id'])echo '<form method="post">'.hid('accepter',$r['id']).'<button class="login-btn">Accepter</button></form>';
   elseif($u['role']=='technicien'&&$r['technicien_id']==$u['id'])echo '<details><summary>Mettre à jour</summary><form method="post">'.hid('maj',$r['id']).'<div class="input-group"><label>Statut</label><select name="statut">'.opts(array_slice($ST,1),$r['statut']).'</select></div><div class="input-group"><label>Date d’intervention</label><input type="date" name="date" value="'.date('Y-m-d').'"></div><div class="input-group"><label>Description de la réparation</label><textarea name="description" rows="3">'.e($r['rep']).'</textarea></div><div class="input-group"><label>Durée (heures)</label><input type="number" step="0.5" min="0" name="duree" value="'.e($r['duree']).'"></div><div class="input-group"><label>Pièces remplacées</label><input name="pieces" value="'.e($r['pieces']).'"></div><button class="login-btn">Enregistrer</button></form></details>';
   elseif($u['role']=='admin'){echo '<form method="post">'.hid('assigner',$r['id']).'<select name="technicien">';foreach($T as $t)echo '<option value="'.$t['id'].'"'.($t['id']==$r['technicien_id']?' selected':'').'>'.e($t['prenom'].' '.$t['nom']).'</option>';echo '</select><button class="login-btn">Assigner</button></form>';}}
  echo '</td>';}
  echo '</tr>';}
 echo '</table></div>';}
