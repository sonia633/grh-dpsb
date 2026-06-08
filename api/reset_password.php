<?php
// ============================================================
// API Reset Password — valide le jeton et met à jour le mot de
// passe (MD5, cohérent avec auth.php / Système A).
// ============================================================
require_once '../config/db.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

$data     = json_decode(file_get_contents('php://input'), true);
$token    = trim($data['token'] ?? '');
$password = (string)($data['password'] ?? '');

if ($token === '' || $password === '') {
    jsonResponse(['success' => false, 'message' => 'Jeton et nouveau mot de passe requis.'], 400);
}
if (strlen($password) < 6) {
    jsonResponse(['success' => false, 'message' => 'Le mot de passe doit contenir au moins 6 caractères.'], 400);
}

$pdo  = getDB();
$stmt = $pdo->prepare("SELECT id, user_id, expires_at, used FROM password_resets WHERE token = ?");
$stmt->execute([$token]);
$row = $stmt->fetch();

if (!$row || (int)$row['used'] === 1 || strtotime($row['expires_at']) < time()) {
    jsonResponse(['success' => false, 'message' => 'Lien invalide ou expiré.'], 400);
}

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE utilisateurs SET password = ? WHERE id = ?")
        ->execute([md5($password), $row['user_id']]);
    $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?")
        ->execute([$row['id']]);
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Reset password error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Erreur lors de la réinitialisation.'], 500);
}

jsonResponse(['success' => true, 'message' => 'Mot de passe réinitialisé avec succès. Vous pouvez vous connecter.']);
