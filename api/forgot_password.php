<?php
// ============================================================
// API Forgot Password — génère un jeton et envoie le lien de
// réinitialisation par e-mail (toujours vers RESET_RECIPIENT).
// ============================================================
require_once '../config/db.php';
require_once '../config/mailer.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

$data     = json_decode(file_get_contents('php://input'), true);
$username = trim($data['username'] ?? '');

if ($username === '') {
    jsonResponse(['success' => false, 'message' => 'Identifiant requis.'], 400);
}

// Réponse générique (évite de révéler l'existence du compte)
$generic = ['success' => true, 'message' => "Si le compte existe, un lien de réinitialisation a été envoyé."];

$pdo  = getDB();
$stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user) {
    jsonResponse($generic);
}

$token   = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', time() + 3600); // valable 1 heure

$ins = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
$ins->execute([$user['id'], $token, $expires]);

$link    = appBaseUrl() . '/reset_password.html?token=' . $token;
$subject = "Réinitialisation de votre mot de passe — GRH DPSB";
$body    = "<p>Bonjour,</p>"
         . "<p>Une demande de réinitialisation du mot de passe a été faite pour le compte <strong>"
         . htmlspecialchars($username) . "</strong>.</p>"
         . "<p>Cliquez sur le lien ci-dessous pour définir un nouveau mot de passe (valable 1 heure) :</p>"
         . "<p><a href=\"" . htmlspecialchars($link) . "\">" . htmlspecialchars($link) . "</a></p>"
         . "<p>Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.</p>";

$error = null;
if (!sendMail(RESET_RECIPIENT, $subject, $body, $error)) {
    error_log("Forgot password mail error: " . $error);
    jsonResponse(['success' => false, 'message' => "Échec de l'envoi de l'e-mail. Vérifiez la configuration SMTP."], 500);
}

jsonResponse($generic);
