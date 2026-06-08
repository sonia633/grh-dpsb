<?php
// ============================================================
// API Services - CRUD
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
            $stmt = $pdo->prepare("SELECT s.*, COUNT(e.id) as nb_employes FROM services s LEFT JOIN employes e ON e.id_service=s.id WHERE s.id=? GROUP BY s.id");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            jsonResponse(['success' => true, 'data' => $row]);
        } else {
            $stmt = $pdo->query("SELECT s.*, COUNT(e.id) as nb_employes FROM services s LEFT JOIN employes e ON e.id_service=s.id GROUP BY s.id ORDER BY s.libelle");
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
        }
        break;
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['libelle'])) jsonResponse(['success' => false, 'message' => 'Libellé requis.'], 400);
        $stmt = $pdo->prepare("INSERT INTO services (libelle, description) VALUES (?,?)");
        $stmt->execute([$data['libelle'], $data['description']??'']);
        jsonResponse(['success' => true, 'message' => 'Service créé.', 'id' => $pdo->lastInsertId()], 201);
        break;
    case 'PUT':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        $data = json_decode(file_get_contents('php://input'), true);
        $pdo->prepare("UPDATE services SET libelle=?, description=? WHERE id=?")->execute([$data['libelle'], $data['description']??'', $id]);
        jsonResponse(['success' => true, 'message' => 'Service modifié.']);
        break;
    case 'DELETE':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        $pdo->prepare("DELETE FROM services WHERE id=?")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Service supprimé.']);
        break;
}
