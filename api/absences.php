<?php
// api/absences.php
require_once '../config/database.php';
jsonHeaders();
requireAuth();
$method=$_SERVER['REQUEST_METHOD'];
$db=getDB();

if($method==='GET'){
    $id_emp=$_GET['id_employe']??null;
    $sql="SELECT a.*,CONCAT(e.prenom,' ',e.nom) AS emp_nom FROM absences a JOIN employes e ON a.id_employe=e.id_employe WHERE 1=1";
    $params=[];
    if($id_emp){$sql.=" AND a.id_employe=?";$params[]=$id_emp;}
    $sql.=" ORDER BY a.date_absence DESC";
    $s=$db->prepare($sql);$s->execute($params);
    jsonResponse(true,$s->fetchAll());
}
if($method==='POST'){
    requireRole(['Admin','RH']);
    $d=json_decode(file_get_contents('php://input'),true);
    if(empty($d['id_employe'])||empty($d['date_absence']))jsonResponse(false,null,'Champs obligatoires manquants');
    $db->prepare("INSERT INTO absences(id_employe,date_absence,type_absence,motif,justificatif)VALUES(?,?,?,?,?)")
       ->execute([$d['id_employe'],$d['date_absence'],$d['type_absence']??'Non_justifiee',$d['motif']??'',$d['justificatif']??'']);
    jsonResponse(true,['id'=>$db->lastInsertId()],'Absence enregistrée');
}
if($method==='DELETE'){
    requireRole(['Admin','RH']);
    $id=$_GET['id']??null;
    if(!$id)jsonResponse(false,null,'ID manquant');
    $db->prepare("DELETE FROM absences WHERE id_absence=?")->execute([$id]);
    jsonResponse(true,null,'Supprimé');
}
jsonResponse(false,null,'Méthode non supportée');
