<?php
// ============================================================
// API Employés - CRUD complet + filtre par poste et statut
// ============================================================
require_once '../config/db.php';
setHeaders();
checkAuth();
requireAdmin();

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM v_employes WHERE id = ?");
            $stmt->execute([$id]);
            $emp = $stmt->fetch();
            if ($emp) {
                jsonResponse(['success' => true, 'data' => $emp]);
            } else {
                jsonResponse(['success' => false, 'message' => 'Employé non trouvé.'], 404);
            }
        } else {
            $search   = $_GET['search']   ?? '';
            $id_poste = isset($_GET['id_poste']) ? (int)$_GET['id_poste'] : null;
            $statut   = $_GET['statut']   ?? '';

            $conditions = [];
            $params = [];

            if ($search) {
                $like = '%' . $search . '%';
                $conditions[] = "(nom LIKE ? OR prenom LIKE ? OR matricule LIKE ?)";
                $params[] = $like; $params[] = $like; $params[] = $like;
            }
            if ($id_poste) {
                $conditions[] = "id_poste = ?";
                $params[] = $id_poste;
            }
            if ($statut) {
                $conditions[] = "statut = ?";
                $params[] = $statut;
            }

            $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
            $sql = "SELECT * FROM v_employes $where ORDER BY nom, prenom";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $employes = $stmt->fetchAll();
            jsonResponse(['success' => true, 'data' => $employes, 'total' => count($employes)]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $required = ['nom', 'prenom', 'date_entree'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                jsonResponse(['success' => false, 'message' => "Champ requis: $field"], 400);
            }
        }

        $last = $pdo->query("SELECT MAX(CAST(SUBSTR(matricule,4) AS UNSIGNED)) as last_id FROM employes WHERE matricule LIKE 'EMP%'")->fetch();
        $next_id = ($last['last_id'] ?? 0) + 1;
        $matricule = 'EMP' . str_pad($next_id, 3, '0', STR_PAD_LEFT);

        try {
            $stmt = $pdo->prepare("
                INSERT INTO employes (matricule, nom, prenom, email, telephone, date_naissance, sexe, echelon, 
                adresse, date_entree, date_sortie, type_employeur, salaire, id_service, id_bureau, 
                id_poste, id_poste_superieur, statut, photo)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $matricule,
                $data['nom'], $data['prenom'],
                $data['email'] ?: null, $data['telephone'] ?: null,
                $data['date_naissance'] ?: null,
                $data['sexe'] ?: 'M',
                $data['echelon'] ?: 1,
                $data['adresse'] ?: null,
                $data['date_entree'],
                $data['date_sortie'] ?: null,
                $data['type_employeur'] ?: 'CDI',
                $data['salaire'] ?: 0,
                $data['id_service'] ?: null,
                $data['id_bureau'] ?: null,
                $data['id_poste'] ?: null,
                $data['id_poste_superieur'] ?: null,
                $data['statut'] ?: 'present',
                isset($data['photo']) ? $data['photo'] : null
            ]);
            $new_id = $pdo->lastInsertId();
            jsonResponse(['success' => true, 'message' => 'Employé ajouté avec succès.', 'id' => $new_id, 'matricule' => $matricule], 201);
        } catch (Exception $e) {
            error_log("Error adding employee: " . $e->getMessage());
            jsonResponse(['success' => false, 'message' => 'Erreur lors de l\'ajout : ' . $e->getMessage()], 500);
        }
        break;

    case 'PUT':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $stmt = $pdo->prepare("
                UPDATE employes SET nom=?, prenom=?, email=?, telephone=?, date_naissance=?, sexe=?, 
                echelon=?, adresse=?, date_entree=?, date_sortie=?, type_employeur=?, salaire=?,
                id_service=?, id_bureau=?, id_poste=?, id_poste_superieur=?, statut=?, photo=?
                WHERE id=?
            ");
            $stmt->execute([
                $data['nom'], $data['prenom'],
                $data['email'] ?: null, $data['telephone'] ?: null,
                $data['date_naissance'] ?: null,
                $data['sexe'] ?: 'M',
                $data['echelon'] ?: 1,
                $data['adresse'] ?: null,
                $data['date_entree'],
                $data['date_sortie'] ?: null,
                $data['type_employeur'] ?: 'CDI',
                $data['salaire'] ?: 0,
                $data['id_service'] ?: null,
                $data['id_bureau'] ?: null,
                $data['id_poste'] ?: null,
                $data['id_poste_superieur'] ?: null,
                $data['statut'] ?: 'present',
                isset($data['photo']) ? $data['photo'] : null,
                $id
            ]);
            jsonResponse(['success' => true, 'message' => 'Employé modifié avec succès.']);
        } catch (Exception $e) {
            error_log("Error updating employee $id: " . $e->getMessage());
            jsonResponse(['success' => false, 'message' => 'Erreur lors de la modification : ' . $e->getMessage()], 500);
        }
        break;

    case 'DELETE':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        $stmt = $pdo->prepare("DELETE FROM employes WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Employé supprimé avec succès.']);
        break;

    default:
        jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
