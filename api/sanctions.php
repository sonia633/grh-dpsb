<?php
// api/sanctions.php
require_once '../config/database.php';
jsonHeaders();
requireAuth();
$method=$_SERVER['REQUEST_METHOD'];
$db=getDB();

if($method==='GET'){
    $id_emp=$_GET['id_employe']??null;
    $sql="SELECT s.*,CONCAT(e.prenom,' ',e.nom) AS emp_nom FROM sanctions s JOIN employes e ON s.id_employe=e.id_employe WHERE 1=1";
    $params=[];
    if($id_emp){$sql.=" AND s.id_employe=?";$params[]=$id_emp;}
    $sql.=" ORDER BY s.date_sanction DESC";
    $st=$db->prepare($sql);$st->execute($params);jsonResponse(true,$st->fetchAll());
}
if($method==='POST'){
    requireRole(['Admin','RH']);
    $d=json_decode(file_get_contents('php://input'),true);
    if(empty($d['id_employe'])||empty($d['date_sanction']))jsonResponse(false,null,'Champs obligatoires');
    $db->prepare("INSERT INTO sanctions(id_employe,type_sanction,date_sanction,motif,decision)VALUES(?,?,?,?,?)")
       ->execute([$d['id_employe'],$d['type_sanction']??'Avertissement',$d['date_sanction'],$d['motif']??'',$d['decision']??'']);
    jsonResponse(true,['id'=>$db->lastInsertId()],'Sanction enregistrée');
}
if($method==='DELETE'){
    requireRole(['Admin','RH']);
    $id=$_GET['id']??null;
    $db->prepare("DELETE FROM sanctions WHERE id_sanction=?")->execute([$id]);
    jsonResponse(true,null,'Supprimé');
}
jsonResponse(false,null,'Méthode non supportée');
