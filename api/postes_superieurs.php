<?php
// ============================================================
// API Postes Supérieurs - CRUD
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
            $stmt = $pdo->prepare("SELECT ps.*, p.libelle as poste FROM postes_superieurs ps LEFT JOIN postes p ON p.id=ps.id_poste WHERE ps.id=?");
            $stmt->execute([$id]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
        } else {
            $stmt = $pdo->query("SELECT ps.*, p.libelle as poste, COUNT(e.id) as nb_employes FROM postes_superieurs ps LEFT JOIN postes p ON p.id=ps.id_poste LEFT JOIN employes e ON e.id_poste_superieur=ps.id GROUP BY ps.id ORDER BY ps.libelle");
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
        }
        break;
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['libelle'])) jsonResponse(['success' => false, 'message' => 'Libellé requis.'], 400);
        $stmt = $pdo->prepare("INSERT INTO postes_superieurs (id_poste, libelle, description) VALUES (?,?,?)");
        $stmt->execute([$data['id_poste']??null, $data['libelle'], $data['description']??'']);
        jsonResponse(['success' => true, 'message' => 'Poste supérieur créé.', 'id' => $pdo->lastInsertId()], 201);
        break;
    case 'PUT':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        $data = json_decode(file_get_contents('php://input'), true);
        $pdo->prepare("UPDATE postes_superieurs SET id_poste=?, libelle=?, description=? WHERE id=?")->execute([$data['id_poste']??null, $data['libelle'], $data['description']??'', $id]);
        jsonResponse(['success' => true, 'message' => 'Poste supérieur modifié.']);
        break;
    case 'DELETE':
        if (!$id) jsonResponse(['success' => false, 'message' => 'ID requis.'], 400);
        $pdo->prepare("DELETE FROM postes_superieurs WHERE id=?")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Poste supérieur supprimé.']);
        break;
}
