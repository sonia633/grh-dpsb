<?php
require_once 'config/database.php';

$users = [
    'admin' => 'admin123',
    'rh_user' => 'rh123',
    'emp001' => 'emp123',
    'emp002' => 'emp123'
];

try {
    $dsn = "mysql:host=127.0.0.1:3307;dbname=grh_db;charset=utf8mb4";
    $db = new PDO($dsn, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    foreach ($users as $username => $password) {
        $hash = md5($password);
        $stmt = $db->prepare("UPDATE utilisateurs SET password = ? WHERE username = ?");
        $stmt->execute([$hash, $username]);
        echo "Updated $username successfully.\n";
    }
    echo "SUCCESS: All passwords reset.";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
