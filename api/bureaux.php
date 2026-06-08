<?php
// ============================================================
// API Bureaux - CRUD
// ============================================================
require_once '../config/db.php';
setHeaders();
checkAuth();
requireAdmin();

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$id_service = isset($_GET['id_service']) ? (int)$_GET['id_service'] : null;

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare("SELECT b.*, s.libelle as service FROM bureaux b LEFT JOIN services s ON s.id=b.id_service WHERE b.id=?");
            $stmt->execute([$id]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
        } elseif ($id_service) {
            $stmt = $pdo->prepare("SELECT b.*, s.libelle as service FROM bureaux b LEFT JOIN services s ON s.id=b.id_service WHERE b.id_service=? ORDER BY b.numero");
            $stmt->execute([$id_service]);
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
        } else {
            $stmt = $pdo->query("SELECT b.*, s.libelle as service, COUNT(e.id) as nb_employes FROM bureaux b LEFT JOIN services s ON s.id=b.id_service LEFT JOIN employes e ON e.id_bureau=b.id GROUP BY b.id ORDER BY s.libelle, b.numero");
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
        }
        break;
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['libelle']) || empty($data['id_service'])) jsonResponse(['success' => false, 'message' => 'Libellé et service requis.'], 400);
        $stmt = $pdo->prepare("INSERT INTO bureaux (id_service, numero, libelle) VALUES (?,?,?)");
        $stmt->execute([$data['id_service'], $data['numero']??'', $data['libelle']]);
        jsonResponse(['success' => true, 'message' => 'Bureau créé.', 'id' => $pdo->lastInsertId()], 201);
        break;
    case 'PUT':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        $data = json_decode(file_get_contents('php://input'), true);
        $pdo->prepare("UPDATE bureaux SET id_service=?, numero=?, libelle=? WHERE id=?")->execute([$data['id_service'], $data['numero']??'', $data['libelle'], $id]);
        jsonResponse(['success' => true, 'message' => 'Bureau modifié.']);
        break;
    case 'DELETE':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        $pdo->prepare("DELETE FROM bureaux WHERE id=?")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Bureau supprimé.']);
        break;
}
