<?php
// ============================================================
// Configuration Base de Données - GRH Application
// ============================================================
define('DB_HOST', 'localhost:3306');
define('DB_NAME', 'prj');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            $pdo->exec("SET NAMES 'utf8'");
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['success' => false, 'message' => 'Erreur de connexion: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

function setHeaders() {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: http://localhost');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

function checkAuth() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['grh_logged_in']) || $_SESSION['grh_logged_in'] !== true) {
        http_response_code(401);
        die(json_encode(['success' => false, 'message' => 'Non authentifié. Veuillez vous connecter.']));
    }
}

// ID de l'employé lié au compte connecté (null pour le GRH)
function currentEmployeId() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return isset($_SESSION['grh_id_employe']) ? (int)$_SESSION['grh_id_employe'] : null;
}

// Rôle du compte connecté
function currentRole() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return $_SESSION['grh_role'] ?? '';
}

// Réserve l'accès au gestionnaire RH : bloque le rôle 'employe'
function requireAdmin() {
    if (currentRole() === 'employe') {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Accès réservé au gestionnaire RH.'], JSON_UNESCAPED_UNICODE));
    }
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}