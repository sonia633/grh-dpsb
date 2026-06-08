<?php
require_once 'config/db.php';
try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT COUNT(*) FROM v_employes");
    echo "Count: " . $stmt->fetchColumn() . "\n";
    $stmt = $pdo->query("DESCRIBE v_employes");
    print_r($stmt->fetchAll());
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
