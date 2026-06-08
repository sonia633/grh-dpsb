<?php
// api/stats.php
require_once '../config/database.php';
jsonHeaders();
requireRole(['Admin','RH']);
$db=getDB();

$stats=[];

// Totaux
$stats['total_employes']    = $db->query("SELECT COUNT(*) FROM employes")->fetchColumn();
$stats['actifs']            = $db->query("SELECT COUNT(*) FROM employes WHERE statut='Actif'")->fetchColumn();
$stats['en_conge']          = $db->query("SELECT COUNT(*) FROM employes WHERE statut='En_conge'")->fetchColumn();
$stats['suspendus']         = $db->query("SELECT COUNT(*) FROM employes WHERE statut='Suspendu'")->fetchColumn();
$stats['conges_attente']    = $db->query("SELECT COUNT(*) FROM conges WHERE statut='En_attente'")->fetchColumn();
$stats['conges_approuves']  = $db->query("SELECT COUNT(*) FROM conges WHERE statut='Approuve'")->fetchColumn();
$stats['total_absences']    = $db->query("SELECT COUNT(*) FROM absences")->fetchColumn();
$stats['total_sanctions']   = $db->query("SELECT COUNT(*) FROM sanctions")->fetchColumn();
$stats['total_departements']= $db->query("SELECT COUNT(*) FROM departements")->fetchColumn();

// Par type contrat
$r=$db->query("SELECT type_contrat, COUNT(*) AS cnt FROM employes GROUP BY type_contrat");
$stats['par_contrat']=$r->fetchAll();

// Par type congé
$r=$db->query("SELECT type_conge, COUNT(*) AS cnt FROM conges GROUP BY type_conge");
$stats['par_type_conge']=$r->fetchAll();

// Par type sanction
$r=$db->query("SELECT type_sanction, COUNT(*) AS cnt FROM sanctions GROUP BY type_sanction");
$stats['par_sanction']=$r->fetchAll();

// Absences par mois (12 derniers mois)
$r=$db->query("SELECT DATE_FORMAT(date_absence,'%Y-%m') AS mois, COUNT(*) AS cnt FROM absences WHERE date_absence >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY mois ORDER BY mois");
$stats['absences_par_mois']=$r->fetchAll();

jsonResponse(true,$stats);
