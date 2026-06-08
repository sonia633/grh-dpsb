<?php
// ============================================================
// config/mailer.example.php — MODÈLE de configuration e-mail
// ------------------------------------------------------------
// Copiez ce fichier en "mailer.php" et renseignez vos identifiants.
//   cp mailer.example.php mailer.php
// NE COMMITEZ JAMAIS le vrai mailer.php (il contient un secret).
// ============================================================

// --- Paramètres SMTP Gmail ---
define('SMTP_HOST', 'ssl://smtp.gmail.com');
define('SMTP_PORT', 465);
define('SMTP_USER', 'votre-email@gmail.com');         // votre adresse Gmail
define('SMTP_PASS', 'xxxxxxxxxxxxxxxx');              // mot de passe d'application (16 caractères, sans espaces)
define('SMTP_FROM', 'votre-email@gmail.com');
define('SMTP_FROM_NAME', 'GRH DPSB');

// Destinataire des demandes de réinitialisation
define('RESET_RECIPIENT', 'votre-email@gmail.com');

// Chemin de base de l'application
define('APP_BASE_PATH', '/grh_project');

function appBaseUrl(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . APP_BASE_PATH;
}

// NB : la fonction sendMail() complète est dans le vrai mailer.php.
