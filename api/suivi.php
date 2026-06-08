<?php
// ============================================================
// API Suivi Employé - Historique complet (toutes les tables)
// Avec support DELETE et PUT pour modification/suppression
// ============================================================
require_once '../config/db.php';
setHeaders();
checkAuth();
requireAdmin();

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$data = [];
if ($method === 'POST' || $method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
}

// Lire les paramètres GET depuis l'URL (même pour PUT/DELETE)
parse_str(parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY) ?? '', $queryParams);

$id_employe = isset($queryParams['id']) ? (int)$queryParams['id']
    : (isset($queryParams['id_emp']) ? (int)$queryParams['id_emp']
    : (isset($_GET['id']) ? (int)$_GET['id']
    : (isset($data['id_employe']) ? (int)$data['id_employe'] : null)));

$type = $queryParams['type'] ?? ($_GET['type'] ?? ($data['type'] ?? ''));
$record_id = isset($queryParams['record_id']) ? (int)$queryParams['record_id']
    : (isset($_GET['record_id']) ? (int)$_GET['record_id'] : null);

// ============================================================
// GET — récupérer tout le suivi d'un employé
// ============================================================
if ($method === 'GET') {
    if (!$id_employe) {
        jsonResponse(['success' => false, 'message' => 'ID employé requis.'], 400);
    }
    $suivi = [];
    $stmt = $pdo->prepare("SELECT *, 'conge' as type_suivi FROM conges WHERE id_employe = ? ORDER BY date_debut DESC");
    $stmt->execute([$id_employe]); $suivi['conges'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'absence' as type_suivi FROM absences WHERE id_employe = ? ORDER BY date_absence DESC");
    $stmt->execute([$id_employe]); $suivi['absences'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'mission' as type_suivi FROM missions WHERE id_employe = ? ORDER BY date_debut DESC");
    $stmt->execute([$id_employe]); $suivi['missions'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'sanction' as type_suivi FROM sanctions WHERE id_employe = ? ORDER BY date_sanction DESC");
    $stmt->execute([$id_employe]); $suivi['sanctions'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'promotion' as type_suivi FROM promotions WHERE id_employe = ? ORDER BY date_promotion DESC");
    $stmt->execute([$id_employe]); $suivi['promotions'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'avancement' as type_suivi FROM avancements WHERE id_employe = ? ORDER BY date_avancement DESC");
    $stmt->execute([$id_employe]); $suivi['avancements'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'depart' as type_suivi FROM departs WHERE id_employe = ? ORDER BY date_depart DESC");
    $stmt->execute([$id_employe]); $suivi['departs'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'diplome' as type_suivi FROM suivi_diplomes WHERE id_employe = ? ORDER BY date_obtention DESC");
    $stmt->execute([$id_employe]); $suivi['diplomes'] = $stmt->fetchAll();

    jsonResponse(['success' => true, 'data' => $suivi]);
}

// ============================================================
// POST — ajouter un enregistrement
// ============================================================
elseif ($method === 'POST') {
    if (!$id_employe) jsonResponse(['success' => false, 'message' => 'ID employé requis.'], 400);

    switch ($type) {
        case 'conge':
            $stmt = $pdo->prepare("INSERT INTO conges (id_employe,type_conge,date_debut,date_fin,motif,statut) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$id_employe, $data['type_conge'], $data['date_debut'], $data['date_fin'], $data['motif']??'', $data['statut']??'en_attente']);
            if (($data['statut']??'') === 'accepte') {
                $pdo->prepare("UPDATE employes SET statut='conge' WHERE id=?")->execute([$id_employe]);
            }
            break;
        case 'absence':
            $stmt = $pdo->prepare("INSERT INTO absences (id_employe,date_absence,motif,duree_jours,justifiee) VALUES (?,?,?,?,?)");
            $stmt->execute([$id_employe, $data['date_absence'], $data['motif']??'', $data['duree_jours']??1, $data['justifiee']??0]);
            $pdo->prepare("UPDATE employes SET statut='absent' WHERE id=?")->execute([$id_employe]);
            break;
        case 'mission':
            $stmt = $pdo->prepare("INSERT INTO missions (id_employe,lieu,date_debut,date_fin,objet) VALUES (?,?,?,?,?)");
            $stmt->execute([$id_employe, $data['lieu'], $data['date_debut'], $data['date_fin'], $data['objet']??'']);
            $pdo->prepare("UPDATE employes SET statut='mission' WHERE id=?")->execute([$id_employe]);
            break;
        case 'sanction':
            $stmt = $pdo->prepare("INSERT INTO sanctions (id_employe,type_sanction,date_sanction,motif) VALUES (?,?,?,?)");
            $stmt->execute([$id_employe, $data['type_sanction'], $data['date_sanction'], $data['motif']??'']);
            break;
        case 'promotion':
            $stmt = $pdo->prepare("INSERT INTO promotions (id_employe,ancien_poste,nouveau_poste,date_promotion,motif) VALUES (?,?,?,?,?)");
            $stmt->execute([$id_employe, $data['ancien_poste']??'', $data['nouveau_poste'], $data['date_promotion'], $data['motif']??'']);
            if (!empty($data['id_nouveau_poste'])) {
                $pdo->prepare("UPDATE employes SET id_poste=? WHERE id=?")->execute([$data['id_nouveau_poste'], $id_employe]);
            }
            break;
        case 'avancement':
            $stmt = $pdo->prepare("INSERT INTO avancements (id_employe,ancien_echelon,nouvel_echelon,date_avancement,condition_seniority) VALUES (?,?,?,?,?)");
            $stmt->execute([$id_employe, $data['ancien_echelon'], $data['nouvel_echelon'], $data['date_avancement'], $data['condition_seniority']??'']);
            $pdo->prepare("UPDATE employes SET echelon=? WHERE id=?")->execute([$data['nouvel_echelon'], $id_employe]);
            break;
        case 'depart':
            $stmt = $pdo->prepare("INSERT INTO departs (id_employe,date_depart,motif,type_depart) VALUES (?,?,?,?)");
            $stmt->execute([$id_employe, $data['date_depart'], $data['motif']??'', $data['type_depart']]);
            $pdo->prepare("UPDATE employes SET statut='depart', date_sortie=? WHERE id=?")->execute([$data['date_depart'], $id_employe]);
            break;
        case 'diplome':
            $stmt = $pdo->prepare("INSERT INTO suivi_diplomes (id_employe,specialite,etablissement,date_obtention,niveau) VALUES (?,?,?,?,?)");
            $stmt->execute([$id_employe, $data['specialite'], $data['etablissement'], $data['date_obtention'], $data['niveau']??'']);
            break;
        default:
            jsonResponse(['success' => false, 'message' => 'Type de suivi inconnu.'], 400);
    }
    jsonResponse(['success' => true, 'message' => 'Enregistrement ajouté avec succès.', 'id' => $pdo->lastInsertId()]);
}

// ============================================================
// PUT — modifier un enregistrement existant
// ============================================================
elseif ($method === 'PUT') {
    if (!$record_id || !$type) {
        jsonResponse(['success' => false, 'message' => 'record_id et type requis.'], 400);
    }

    switch ($type) {
        case 'conge':
            $stmt = $pdo->prepare("UPDATE conges SET type_conge=?, date_debut=?, date_fin=?, motif=?, statut=? WHERE id=?");
            $stmt->execute([$data['type_conge'], $data['date_debut'], $data['date_fin'], $data['motif']??'', $data['statut']??'en_attente', $record_id]);
            break;
        case 'absence':
            $stmt = $pdo->prepare("UPDATE absences SET date_absence=?, motif=?, duree_jours=?, justifiee=? WHERE id=?");
            $stmt->execute([$data['date_absence'], $data['motif']??'', $data['duree_jours']??1, $data['justifiee']??0, $record_id]);
            break;
        case 'mission':
            $stmt = $pdo->prepare("UPDATE missions SET lieu=?, date_debut=?, date_fin=?, objet=? WHERE id=?");
            $stmt->execute([$data['lieu'], $data['date_debut'], $data['date_fin'], $data['objet']??'', $record_id]);
            break;
        case 'sanction':
            $stmt = $pdo->prepare("UPDATE sanctions SET type_sanction=?, date_sanction=?, motif=? WHERE id=?");
            $stmt->execute([$data['type_sanction'], $data['date_sanction'], $data['motif']??'', $record_id]);
            break;
        case 'promotion':
            $stmt = $pdo->prepare("UPDATE promotions SET ancien_poste=?, nouveau_poste=?, date_promotion=?, motif=? WHERE id=?");
            $stmt->execute([$data['ancien_poste']??'', $data['nouveau_poste'], $data['date_promotion'], $data['motif']??'', $record_id]);
            break;
        case 'avancement':
            $stmt = $pdo->prepare("UPDATE avancements SET ancien_echelon=?, nouvel_echelon=?, date_avancement=?, condition_seniority=? WHERE id=?");
            $stmt->execute([$data['ancien_echelon'], $data['nouvel_echelon'], $data['date_avancement'], $data['condition_seniority']??'', $record_id]);
            break;
        case 'depart':
            $stmt = $pdo->prepare("UPDATE departs SET date_depart=?, motif=?, type_depart=? WHERE id=?");
            $stmt->execute([$data['date_depart'], $data['motif']??'', $data['type_depart'], $record_id]);
            break;
        case 'diplome':
            $stmt = $pdo->prepare("UPDATE suivi_diplomes SET specialite=?, etablissement=?, date_obtention=?, niveau=? WHERE id=?");
            $stmt->execute([$data['specialite'], $data['etablissement'], $data['date_obtention'], $data['niveau']??'', $record_id]);
            break;
        default:
            jsonResponse(['success' => false, 'message' => 'Type inconnu.'], 400);
    }
    jsonResponse(['success' => true, 'message' => 'Enregistrement modifié avec succès.']);
}

// ============================================================
// DELETE — supprimer un enregistrement
// ============================================================
elseif ($method === 'DELETE') {
    if (!$record_id || !$type) {
        jsonResponse(['success' => false, 'message' => 'record_id et type requis.'], 400);
    }

    $tables = [
        'conge'      => 'conges',
        'absence'    => 'absences',
        'mission'    => 'missions',
        'sanction'   => 'sanctions',
        'promotion'  => 'promotions',
        'avancement' => 'avancements',
        'depart'     => 'departs',
        'diplome'    => 'suivi_diplomes',
    ];

    if (!isset($tables[$type])) {
        jsonResponse(['success' => false, 'message' => 'Type inconnu.'], 400);
    }

    $table = $tables[$type];
    $stmt = $pdo->prepare("DELETE FROM $table WHERE id = ?");
    $stmt->execute([$record_id]);
    jsonResponse(['success' => true, 'message' => 'Enregistrement supprimé avec succès.']);
}

else {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
