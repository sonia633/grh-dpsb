<?php
// ============================================================
// API Espace Employé — accès STRICTEMENT limité à soi-même.
// L'id employé provient de la session (jamais d'un paramètre),
// donc un employé ne peut consulter que ses propres données ni
// agir pour quelqu'un d'autre.
// ============================================================
require_once '../config/db.php';
setHeaders();
checkAuth();

// Réservé au rôle employé, avec un employé rattaché
if (currentRole() !== 'employe') {
    jsonResponse(['success' => false, 'message' => 'Accès réservé aux employés.'], 403);
}
$id_employe = currentEmployeId();
if (!$id_employe) {
    jsonResponse(['success' => false, 'message' => 'Aucun employé rattaché à ce compte.'], 400);
}

$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// ============================================================
// GET — mon profil + mon suivi de carrière (lecture seule)
// ============================================================
if ($method === 'GET') {
    $stmt = $pdo->prepare("SELECT * FROM v_employes WHERE id = ?");
    $stmt->execute([$id_employe]);
    $profil = $stmt->fetch();
    if (!$profil) {
        jsonResponse(['success' => false, 'message' => 'Profil introuvable.'], 404);
    }

    $suivi = [];
    $stmt = $pdo->prepare("SELECT *, 'conge' AS type_suivi FROM conges WHERE id_employe = ? ORDER BY date_debut DESC");
    $stmt->execute([$id_employe]); $suivi['conges'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'absence' AS type_suivi FROM absences WHERE id_employe = ? ORDER BY date_absence DESC");
    $stmt->execute([$id_employe]); $suivi['absences'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'mission' AS type_suivi FROM missions WHERE id_employe = ? ORDER BY date_debut DESC");
    $stmt->execute([$id_employe]); $suivi['missions'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'sanction' AS type_suivi FROM sanctions WHERE id_employe = ? ORDER BY date_sanction DESC");
    $stmt->execute([$id_employe]); $suivi['sanctions'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'promotion' AS type_suivi FROM promotions WHERE id_employe = ? ORDER BY date_promotion DESC");
    $stmt->execute([$id_employe]); $suivi['promotions'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'avancement' AS type_suivi FROM avancements WHERE id_employe = ? ORDER BY date_avancement DESC");
    $stmt->execute([$id_employe]); $suivi['avancements'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT *, 'diplome' AS type_suivi FROM suivi_diplomes WHERE id_employe = ? ORDER BY date_obtention DESC");
    $stmt->execute([$id_employe]); $suivi['diplomes'] = $stmt->fetchAll();

    jsonResponse(['success' => true, 'data' => ['profil' => $profil, 'suivi' => $suivi]]);
}

// ============================================================
// POST — créer une demande (congé ou mission) pour SOI uniquement
// ============================================================
elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $type = $data['type'] ?? '';

    if ($type === 'conge') {
        if (empty($data['date_debut']) || empty($data['date_fin'])) {
            jsonResponse(['success' => false, 'message' => 'Dates de début et de fin requises.'], 400);
        }
        $stmt = $pdo->prepare("INSERT INTO conges (id_employe, type_conge, date_debut, date_fin, motif, statut) VALUES (?,?,?,?,?, 'en_attente')");
        $stmt->execute([
            $id_employe,
            $data['type_conge'] ?? 'Annuel',
            $data['date_debut'],
            $data['date_fin'],
            $data['motif'] ?? ''
        ]);
        jsonResponse(['success' => true, 'message' => 'Demande de congé enregistrée.', 'id' => $pdo->lastInsertId()]);

    } else {
        jsonResponse(['success' => false, 'message' => 'Type de demande invalide (congé uniquement).'], 400);
    }
}

else {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
