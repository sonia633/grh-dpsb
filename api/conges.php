<?php
// api/conges.php — CRUD Congés
require_once '../config/database.php';
jsonHeaders();
requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$db     = getDB();

if ($method === 'GET') {
    $id_emp = $_GET['id_employe'] ?? null;
    $statut = $_GET['statut'] ?? '';
    $sql = "SELECT c.*, CONCAT(e.prenom,' ',e.nom) AS emp_nom, e.matricule
            FROM conges c JOIN employes e ON c.id_employe=e.id_employe WHERE 1=1";
    $params = [];
    if ($id_emp) { $sql .= " AND c.id_employe=?"; $params[]=$id_emp; }
    if ($statut)  { $sql .= " AND c.statut=?";     $params[]=$statut; }
    $sql .= " ORDER BY c.date_demande DESC";
    $stmt=$db->prepare($sql); $stmt->execute($params);
    jsonResponse(true, $stmt->fetchAll());
}

if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);
    if (empty($d['id_employe'])||empty($d['date_debut'])||empty($d['date_fin']))
        jsonResponse(false,null,'Champs obligatoires manquants');
    $duree = (int)((strtotime($d['date_fin'])-strtotime($d['date_debut']))/86400)+1;
    if ($duree < 1) jsonResponse(false,null,'Date fin antérieure à date début');
    $stmt=$db->prepare("INSERT INTO conges(id_employe,type_conge,date_debut,date_fin,duree,motif,statut,date_demande)
                        VALUES(?,?,?,?,?,?,'En_attente',CURDATE())");
    $stmt->execute([$d['id_employe'],$d['type_conge']??'Annuel',$d['date_debut'],$d['date_fin'],$duree,$d['motif']??'']);
    jsonResponse(true,['id'=>$db->lastInsertId(),'duree'=>$duree],'Demande soumise');
}

if ($method === 'PUT') {
    requireRole(['Admin','RH']);
    $d  = json_decode(file_get_contents('php://input'), true);
    $id = $d['id_conge'] ?? null;
    if (!$id) jsonResponse(false,null,'ID manquant');
    $newStatut = $d['statut'] ?? 'En_attente';
    $db->prepare("UPDATE conges SET statut=?,date_validation=CURDATE() WHERE id_conge=?")->execute([$newStatut,$id]);
    // Si approuvé: mettre employé En_conge
    if ($newStatut==='Approuve') {
        $c=$db->prepare("SELECT id_employe FROM conges WHERE id_conge=?"); $c->execute([$id]);
        $row=$c->fetch();
        if($row) $db->prepare("UPDATE employes SET statut='En_conge' WHERE id_employe=?")->execute([$row['id_employe']]);
    }
    jsonResponse(true,null,"Congé $newStatut");
}

if ($method === 'DELETE') {
    requireRole(['Admin','RH']);
    $id=$_GET['id']??null;
    if(!$id) jsonResponse(false,null,'ID manquant');
    $db->prepare("DELETE FROM conges WHERE id_conge=?")->execute([$id]);
    jsonResponse(true,null,'Supprimé');
}
jsonResponse(false,null,'Méthode non supportée');
