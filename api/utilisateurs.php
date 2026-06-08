<?php
// ============================================================
// API Utilisateurs - Gestion des comptes (Version MD5 / RH)
// ============================================================
require_once '../config/db.php';
setHeaders();
checkAuth();

// Seul le rôle 'rh' peut gérer les utilisateurs dans cette version
if ($_SESSION['grh_role'] !== 'rh') {
    jsonResponse(['success' => false, 'message' => 'Accès refusé.'], 403);
}

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare("SELECT id, username, role FROM utilisateurs WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            if ($user) {
                jsonResponse(['success' => true, 'data' => $user]);
            } else {
                jsonResponse(['success' => false, 'message' => 'Utilisateur non trouvé.'], 404);
            }
        } else {
            $stmt = $pdo->query("SELECT id, username, role FROM utilisateurs ORDER BY username");
            $users = $stmt->fetchAll();
            jsonResponse(['success' => true, 'data' => $users]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['username']) || empty($data['password'])) {
            jsonResponse(['success' => false, 'message' => 'Champs obligatoires.'], 400);
        }

        // Vérifier si l'utilisateur existe déjà
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = ?");
        $stmt->execute([$data['username']]);
        if ($stmt->fetch()) {
            jsonResponse(['success' => false, 'message' => 'Ce nom d\'utilisateur existe déjà.'], 400);
        }

        try {
            $password_md5 = md5($data['password']);
            $role = $data['role'] ?? 'rh'; // Par défaut rh dans cette version

            $stmt = $pdo->prepare("INSERT INTO utilisateurs (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute([$data['username'], $password_md5, $role]);
            
            jsonResponse(['success' => true, 'message' => 'Utilisateur créé avec succès.', 'id' => $pdo->lastInsertId()]);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()], 500);
        }
        break;

    case 'PUT':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            $sql = "UPDATE utilisateurs SET username = ?, role = ?";
            $params = [$data['username'], $data['role'] ?? 'rh'];

            // Si un nouveau mot de passe est fourni
            if (!empty($data['password'])) {
                $sql .= ", password = ?";
                $params[] = md5($data['password']);
            }

            $sql .= " WHERE id = ?";
            $params[] = $id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            jsonResponse(['success' => true, 'message' => 'Utilisateur mis à jour.']);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()], 500);
        }
        break;

    case 'DELETE':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        
        // Empêcher de supprimer son propre compte ou le compte principal rh si nécessaire
        if ($id == $_SESSION['grh_user_id']) {
            jsonResponse(['success' => false, 'message' => 'Vous ne pouvez pas supprimer votre propre compte.'], 400);
        }

        $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Utilisateur supprimé.']);
        break;

    default:
        jsonResponse(['success' => false, 'message' => 'Méثode non autorisée.'], 405);
}
