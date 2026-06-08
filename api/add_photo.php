<?php
require_once '../config/db.php';
$pdo = getDB();

try {
    // Add photo column
    $pdo->exec("ALTER TABLE employes ADD COLUMN photo VARCHAR(255) DEFAULT NULL;");
    echo "Photo column added successfully.\n";
} catch (Exception $e) {
    echo "Info (might already exist): " . $e->getMessage() . "\n";
}

try {
    $stmt = $pdo->query("SHOW CREATE VIEW v_employes");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "View definition: " . $row['Create View'] . "\n";
} catch (Exception $e) {
    echo "Error getting view: " . $e->getMessage() . "\n";
}
