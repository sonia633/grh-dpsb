<?php
// ============================================================
// API Dashboard - Statistiques complètes avec historique mensuel
// ============================================================
require_once '../config/db.php';
setHeaders();
checkAuth();
requireAdmin();

$pdo = getDB();

// Total employés
$total = $pdo->query("SELECT COUNT(*) as total FROM employes")->fetch()['total'];

// Statistiques par statut
$stmt = $pdo->query("SELECT statut, COUNT(*) as total FROM employes GROUP BY statut");
$statuts = $stmt->fetchAll();

// Statistiques par service
$stmt = $pdo->query("
    SELECT s.libelle as service, COUNT(e.id) as total 
    FROM services s 
    LEFT JOIN employes e ON e.id_service = s.id 
    GROUP BY s.id, s.libelle
    ORDER BY total DESC
");
$par_service = $stmt->fetchAll();

// Répartition par sexe
$stmt = $pdo->query("SELECT sexe, COUNT(*) as total FROM employes GROUP BY sexe");
$par_sexe = $stmt->fetchAll();

// Employés en présent
$presents = $pdo->query("SELECT COUNT(*) as total FROM employes WHERE statut='present'")->fetch()['total'];

// Employés en départ
$departs = $pdo->query("SELECT COUNT(*) as total FROM employes WHERE statut='depart'")->fetch()['total'];


$conges = $pdo->query("SELECT COUNT(*) as total FROM employes WHERE statut='conge'")->fetch()['total'];

// Absences actuelles
$absences = $pdo->query("SELECT COUNT(*) as total FROM employes WHERE statut='absent'")->fetch()['total'];

// Total sanctions
$sanctions = $pdo->query("SELECT COUNT(*) as total FROM sanctions")->fetch()['total'];

// Sanctions par type
$stmt = $pdo->query("SELECT type_sanction, COUNT(*) as total FROM sanctions GROUP BY type_sanction");
$sanctions_types = $stmt->fetchAll();

// Missions actives
$missions_actives = $pdo->query("SELECT COUNT(*) as total FROM employes WHERE statut='mission'")->fetch()['total'];

// Congés en attente
$conges_attente = $pdo->query("SELECT COUNT(*) as total FROM conges WHERE statut='en_attente'")->fetch()['total'];

// ============================================================
// HISTORIQUE MENSUEL (12 derniers mois)
// ============================================================

// Congés par mois
$stmt = $pdo->query("
    SELECT DATE_FORMAT(date_debut, '%Y-%m') as mois, COUNT(*) as total
    FROM conges
    WHERE date_debut >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY mois
    ORDER BY mois ASC
    LIMIT 12
");
$conges_par_mois = $stmt->fetchAll();

// Absences par mois
$stmt = $pdo->query("
    SELECT DATE_FORMAT(date_absence, '%Y-%m') as mois, COUNT(*) as total
    FROM absences
    WHERE date_absence >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY mois
    ORDER BY mois ASC
    LIMIT 12
");
$absences_par_mois = $stmt->fetchAll();

// Sanctions par mois
$stmt = $pdo->query("
    SELECT DATE_FORMAT(date_sanction, '%Y-%m') as mois, COUNT(*) as total
    FROM sanctions
    WHERE date_sanction >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY mois
    ORDER BY mois ASC
    LIMIT 12
");
$sanctions_par_mois = $stmt->fetchAll();

// Missions par mois
$stmt = $pdo->query("
    SELECT DATE_FORMAT(date_debut, '%Y-%m') as mois, COUNT(*) as total
    FROM missions
    WHERE date_debut >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY mois
    ORDER BY mois ASC
    LIMIT 12
");
$missions_par_mois = $stmt->fetchAll();

// Construire tableau 12 mois complet
function buildMonthlyData($rows, $months) {
    $map = [];
    foreach ($rows as $r) $map[$r['mois']] = (int)$r['total'];
    $result = [];
    foreach ($months as $m) $result[] = ['mois' => $m, 'total' => $map[$m] ?? 0];
    return $result;
}

$months = [];
for ($i = 11; $i >= 0; $i--) {
    $months[] = date('Y-m', strtotime("-$i months"));
}

jsonResponse([
    'success' => true,
    'data' => [
        'presents_actifs'     => (int)$presents,
        'departs_actifs'      => (int)$departs,
        'total_employes'      => (int)$total,
        'par_statut'          => $statuts,
        'par_service'         => $par_service,
        'par_sexe'            => $par_sexe,
        'conges_mois'         => (int)$conges,
        'absences_mois'       => (int)$absences,
        'total_sanctions'     => (int)$sanctions,
        'sanctions_types'     => $sanctions_types,
        'missions_actives'    => (int)$missions_actives,
        'conges_en_attente'   => (int)$conges_attente,
        'mois_labels'         => $months,
        'conges_par_mois'     => buildMonthlyData($conges_par_mois, $months),
        'absences_par_mois'   => buildMonthlyData($absences_par_mois, $months),
        'sanctions_par_mois'  => buildMonthlyData($sanctions_par_mois, $months),
        'missions_par_mois'   => buildMonthlyData($missions_par_mois, $months),
    ]
]);
