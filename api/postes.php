<?php
// ============================================================
// API Postes - CRUD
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
            $stmt = $pdo->prepare("SELECT p.*, COUNT(e.id) as nb_employes FROM postes p LEFT JOIN employes e ON e.id_poste=p.id WHERE p.id=? GROUP BY p.id");
            $stmt->execute([$id]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
        } else {
            // Liste complète avec noms des employés affectés
            $stmt = $pdo->query("
                SELECT p.*, COUNT(e.id) as nb_employes,
                       GROUP_CONCAT(CONCAT(e.prenom,' ',e.nom) ORDER BY e.nom SEPARATOR ', ') as employes_noms
                FROM postes p 
                LEFT JOIN employes e ON e.id_poste=p.id 
                GROUP BY p.id 
                ORDER BY p.libelle
            ");
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
        }
        break;
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['libelle']) || empty($data['code'])) jsonResponse(['success' => false, 'message' => 'Code et libellé requis.'], 400);
        $stmt = $pdo->prepare("INSERT INTO postes (code, libelle) VALUES (?,?)");
        $stmt->execute([strtoupper($data['code']), $data['libelle']]);
        jsonResponse(['success' => true, 'message' => 'Poste créé.', 'id' => $pdo->lastInsertId()], 201);
        break;
    case 'PUT':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        $data = json_decode(file_get_contents('php://input'), true);
        $pdo->prepare("UPDATE postes SET code=?, libelle=? WHERE id=?")->execute([strtoupper($data['code']), $data['libelle'], $id]);
        jsonResponse(['success' => true, 'message' => 'Poste modifié.']);
        break;
    case 'DELETE':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        // Vérifier s'il y a des employés affectés
        $nb = $pdo->prepare("SELECT COUNT(*) as cnt FROM employes WHERE id_poste=?");
        $nb->execute([$id]);
        if ($nb->fetch()['cnt'] > 0) {
            jsonResponse(['success' => false, 'message' => 'Impossible de supprimer: des employés sont affectés à ce poste.'], 400);
        }
        $pdo->prepare("DELETE FROM postes WHERE id=?")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Poste supprimé.']);
        break;
}
