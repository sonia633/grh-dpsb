<?php
// ============================================================
// config/database.php — Connexion MySQL (WAMP)
// ============================================================
define('DB_HOST', 'localhost:3307');
define('DB_USER', 'root');
define('DB_PASS', '');           // WAMP: mot de passe vide par défaut
define('DB_NAME', 'grh_admin');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur BDD: ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}

// Headers JSON + CORS pour les appels API fetch()
function jsonHeaders(): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
}

// Réponse JSON standardisée
function jsonResponse(bool $success, $data = null, string $message = ''): void {
    echo json_encode(['success' => $success, 'data' => $data, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

// Vérifier session active
function requireAuth(): array {
    session_start();
    if (empty($_SESSION['user'])) {
        http_response_code(401);
        jsonResponse(false, null, 'Non authentifié');
    }
    return $_SESSION['user'];
}

// Vérifier rôle
function requireRole(array $roles): void {
    $user = requireAuth();
    if (!in_array($user['role'], $roles)) {
        http_response_code(403);
        jsonResponse(false, null, 'Accès refusé');
    }
}
