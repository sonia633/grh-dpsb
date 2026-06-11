<?php
// ============================================================
// API Recommandation de formation (SIMULATION par regles).
// Genere, pour chaque employe, des formations adaptees a son
// profil (poste, service, echelon, anciennete). Reserve au GRH.
// Etape suivante : remplacer les regles par un modele IA entraine.
// ============================================================
require_once '../config/db.php';
setHeaders();
checkAuth();
requireAdmin();

$pdo  = getDB();
$stmt = $pdo->query("SELECT id, matricule, nom, prenom, poste, code_poste, service, echelon, date_entree
                     FROM v_employes ORDER BY nom, prenom");
$employes = $stmt->fetchAll();

function recommander(array $e): array {
    $reco = [];

    // 1) Selon le POSTE (code)
    $parPoste = [
        'ING-INFO' => ['Cybersécurité', 'Cloud & DevOps', 'Bases de données avancées'],
        'TECH-SUP' => ['Maintenance des systèmes', 'Nouveaux outils numériques'],
        'ADM'      => ['Management & Leadership', 'Gestion de projet'],
        'ATT-ADM'  => ['Droit administratif', 'Rédaction administrative'],
        'AGT-BUR'  => ['Bureautique avancée', 'Archivage & gestion documentaire'],
    ];
    if (!empty($e['code_poste']) && isset($parPoste[$e['code_poste']])) {
        $reco = array_merge($reco, $parPoste[$e['code_poste']]);
    }

    // 2) Selon le SERVICE (mots-cles)
    $svc = function_exists('mb_strtolower') ? mb_strtolower($e['service'] ?? '') : strtolower($e['service'] ?? '');
    if (strpos($svc, 'budg') !== false || strpos($svc, 'synth') !== false) {
        $reco[] = 'Comptabilité publique';
        $reco[] = 'Analyse budgétaire';
    }
    if (strpos($svc, 'infrastructure') !== false || strpos($svc, 'gulation') !== false) {
        $reco[] = 'Gestion des infrastructures';
    }
    if (strpos($svc, 'humain') !== false || strpos($svc, 'socio') !== false) {
        $reco[] = 'Gestion des ressources humaines';
    }

    // 3) Selon l'ECHELON (grade)
    if ((int)$e['echelon'] <= 2) {
        $reco[] = 'Formation pour avancement de grade';
    }

    // 4) Selon l'ANCIENNETE
    $anc = 0;
    if (!empty($e['date_entree'])) {
        $anc = (int)floor((time() - strtotime($e['date_entree'])) / (365 * 24 * 3600));
    }
    if ($anc < 2) {
        $reco[] = "Formation d'intégration";
    } elseif ($anc >= 10) {
        $reco[] = "Formation de mise à niveau";
    }

    // 5) Base commune a tous
    $reco[] = 'Communication professionnelle';

    return ['anciennete' => $anc, 'recommandations' => array_values(array_unique($reco))];
}

$data = [];
foreach ($employes as $e) {
    $r = recommander($e);
    $data[] = [
        'id'              => (int)$e['id'],
        'matricule'       => $e['matricule'],
        'nom'             => $e['nom'],
        'prenom'          => $e['prenom'],
        'poste'           => $e['poste'],
        'service'         => $e['service'],
        'echelon'         => (int)$e['echelon'],
        'anciennete'      => $r['anciennete'],
        'recommandations' => $r['recommandations'],
    ];
}

jsonResponse(['success' => true, 'data' => $data, 'total' => count($data)]);
