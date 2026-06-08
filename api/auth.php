<?php
require_once '../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
setHeaders();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = trim($data['username'] ?? '');
    $password = trim($data['password'] ?? '');

    if (empty($username) || empty($password)) {
        jsonResponse(['success' => false, 'message' => 'Identifiants requis.'], 400);
    }

    $password_md5 = md5($password);

    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, username, role, id_employe FROM utilisateurs WHERE username = ? AND password = ?");
    $stmt->execute([$username, $password_md5]);
    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['grh_logged_in'] = true;
        $_SESSION['grh_user_id'] = $user['id'];
        $_SESSION['grh_username'] = $user['username'];
        $_SESSION['grh_role'] = $user['role'];
        $_SESSION['grh_id_employe'] = $user['id_employe'];
        jsonResponse([
            'success' => true,
            'message' => 'Connexion réussie.',
            'user' => ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role'], 'id_employe' => $user['id_employe']]
        ]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Identifiant ou mot de passe incorrect.'], 401);
    }

} elseif ($method === 'POST' && $action === 'logout') {
    session_destroy();
    jsonResponse(['success' => true, 'message' => 'Déconnexion réussie.']);

} elseif ($method === 'GET' && $action === 'check') {
    if (isset($_SESSION['grh_logged_in']) && $_SESSION['grh_logged_in'] === true) {
        jsonResponse([
            'success' => true,
            'logged_in' => true,
            'username' => $_SESSION['grh_username'],
            'role' => $_SESSION['grh_role'] ?? '',
            'id_employe' => $_SESSION['grh_id_employe'] ?? null
        ]);
    } else {
        jsonResponse(['success' => true, 'logged_in' => false]);
    }
} else {
    jsonResponse(['success' => false, 'message' => 'Action non reconnue.'], 400);
}