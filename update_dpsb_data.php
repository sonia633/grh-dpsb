<?php
/**
 * Script de mise à jour forcée de l'organigramme DPSB
 * Ce script vide les tables de structure et les remplit avec les données officielles.
 */

// Activer l'affichage des erreurs pour le débogage
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config/db.php';

echo "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'><title>Mise à jour DPSB</title>";
echo "<style>body{font-family:sans-serif; line-height:1.6; padding:20px; background:#f4f7f9; color:#333;} .card{background:#white; padding:20px; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.1); max-width:800px; margin:auto;} h1{color:#2563eb;} .success{color:#16a34a; font-weight:bold;} .error{color:#dc2626; background:#fee2e2; padding:10px; border-radius:4px;} ul{list-style:none; padding:0;} li{padding:5px 0; border-bottom:1px solid #eee;}</style></head><body>";
echo "<div class='card'>";
echo "<h1>🚀 Mise à jour de l'organigramme DPSB</h1>";

try {
    $pdo = getDB();
    
    // 1. Désactiver les contraintes
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    echo "<p>✅ Contraintes de clés étrangères désactivées.</p>";

    // 1b. Augmenter la taille des colonnes (pour accepter les noms longs)
    $pdo->exec("ALTER TABLE services MODIFY COLUMN libelle TEXT NOT NULL");
    $pdo->exec("ALTER TABLE bureaux MODIFY COLUMN libelle TEXT NOT NULL");
    $pdo->exec("ALTER TABLE postes MODIFY COLUMN libelle TEXT NOT NULL");
    $pdo->exec("ALTER TABLE postes_superieurs MODIFY COLUMN libelle TEXT NOT NULL");
    echo "<p>✅ Taille des colonnes augmentée (TEXT).</p>";
    
    // 2. Nettoyer les tables (DELETE est plus sûr que TRUNCATE avec les FK)
    $pdo->exec("DELETE FROM bureaux");
    $pdo->exec("DELETE FROM services");
    $pdo->exec("DELETE FROM postes_superieurs");
    $pdo->exec("DELETE FROM postes");
    echo "<p>✅ Tables de structure vidées.</p>";
    
    // 3. Réinitialiser les auto-incréments
    $pdo->exec("ALTER TABLE services AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE bureaux AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE postes AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE postes_superieurs AUTO_INCREMENT = 1");

    // 4. Insérer les SERVICES
    $services = [
        [1, 'Secteur Développement Humain et Action Socio-économique', 'Éducation, Santé, Habitat, Social, Énergie, Mines, Agriculture'],
        [2, 'Secteur Développement des Programmes Locaux', 'Plans communaux, Comptes d\'affectation spéciale, Budgets décentralisés'],
        [3, 'Secteur Développement des Infrastructures et Régulation', 'Transports, Travaux Publics, Environnement, TIC'],
        [4, 'Secteur Synthèse Budgétaire', 'Suivi de l\'exécution, Consolidation budgétaire, Système d\'information'],
        [5, 'Direction de la DPSB', 'Bureau des Moyens et de la Formation']
    ];
    $stmt = $pdo->prepare("INSERT INTO services (id, libelle, description) VALUES (?, ?, ?)");
    foreach ($services as $s) $stmt->execute($s);
    echo "<p class='success'>✅ 5 Services créés.</p>";

    // 5. Insérer les BUREAUX
    $bureaux = [
        [1, 'S1-B1', 'Bureau des Secteurs de l\'Éducation Nationale, de la Formation et de l\'Enseignement Professionnels, de l\'Enseignement Supérieur et de la Recherche Scientifique.'],
        [1, 'S1-B2', 'Bureau des Secteurs de l\'Habitat et de l\'Urbanisme, de la Santé, de la Jeunesse et des Sports, des Affaires Religieuses et de la Culture, du Travail et de l\'Emploi, et des Transferts Sociaux et de la Protection Sociale.'],
        [1, 'S1-B3', 'Bureau des Secteurs de l\'Énergie et des Mines, de l\'Industrie, de la Petite et Moyenne Entreprise et de la Promotion des Investissements, du Tourisme et de l\'Artisanat, de la Pêche et des Ressources Halieutiques, de l\'Agriculture et du Développement Rural.'],
        [2, 'S2-B1', 'Bureau des Plans Communaux de Développement.'],
        [2, 'S2-B2', 'Bureau de Suivi des Ressources et des Financements des Comptes d\'Affectation Spéciale.'],
        [2, 'S2-B3', 'Bureau de Suivi des Investissements Financés par les Budgets Décentralisés des Collectivités Territoriales.'],
        [3, 'S3-B1', 'Bureau des Secteurs des Transports, des Télécommunications, des Travaux Publics, de la Communication et du Commerce.'],
        [3, 'S3-B2', 'Bureau des Secteurs de l\'Aménagement du Territoire et de l\'Environnement, des Ressources en Eau, de la Poste et des Technologies de l\'Information et de la Communication.'],
        [4, 'S4-B1', 'Bureau de la Mise en Place de Suivi de l\'Exécution et de l\'Analyse Budgétaires.'],
        [4, 'S4-B2', 'Bureau de la Synthèse et de la Consolidation Budgétaire.'],
        [4, 'S4-B3', 'Bureau du Système d\'Information, des Données et des Statistiques Budgétaires et des Équilibres Locaux.'],
        [5, 'S5-B1', 'Bureau des Moyens et de la Formation.']
    ];
    $stmt = $pdo->prepare("INSERT INTO bureaux (id_service, numero, libelle) VALUES (?, ?, ?)");
    foreach ($bureaux as $b) $stmt->execute($b);
    echo "<p class='success'>✅ 12 Bureaux créés.</p>";

    // 6. Insérer les POSTES
    $postes = [
        [1, 'CB-EDUC', 'Chef du Bureau de l\'Éducation et de la Recherche'],
        [2, 'CB-SANT', 'Chef du Bureau de l\'Habitat, de la Santé et du Social'],
        [3, 'CB-ECON', 'Chef du Bureau de l\'Économie et du Développement Rural'],
        [4, 'CB-PLAN', 'Chef du Bureau des Plans Communaux'],
        [5, 'CB-CAS', 'Chef du Bureau des Comptes d\'Affectation Spéciale'],
        [6, 'CB-BUDG', 'Chef du Bureau des Budgets Décentralisés'],
        [7, 'CB-TRNS', 'Chef du Bureau des Transports et Travaux Publics'],
        [8, 'CB-ENV', 'Chef du Bureau de l\'Environnement et des TIC'],
        [9, 'CB-EXEC', 'Chef du Bureau du Suivi de l\'Exécution Budgétaire'],
        [10, 'CB-CONS', 'Chef du Bureau de la Consolidation Budgétaire'],
        [11, 'CB-SI', 'Chef du Bureau du Système d\'Information'],
        [12, 'RESP-MF', 'Responsable du Bureau des Moyens et de la Formation']
    ];
    $stmt = $pdo->prepare("INSERT INTO postes (id, code, libelle) VALUES (?, ?, ?)");
    foreach ($postes as $p) $stmt->execute($p);
    echo "<p class='success'>✅ 12 Postes (Chefs de Bureau) créés.</p>";

    // 7. Insérer les POSTES SUPÉRIEURS
    $postes_sup = [
        [1, 1, 'Chef du Service du Développement Humain et de l\'Action Socio-économique', 'Responsable du Secteur 1'],
        [2, 4, 'Chef du Service du Développement des Programmes Locaux', 'Responsable du Secteur 2'],
        [3, 7, 'Chef du Service du Développement des Infrastructures et Régulation', 'Responsable du Secteur 3'],
        [4, 9, 'Chef du Service de la Synthèse Budgétaire', 'Responsable du Secteur 4'],
        [5, 12, 'Directeur de la D.P.S.B.', 'Directeur de la Direction']
    ];
    $stmt = $pdo->prepare("INSERT INTO postes_superieurs (id, id_poste, libelle, description) VALUES (?, ?, ?, ?)");
    foreach ($postes_sup as $ps) $stmt->execute($ps);
    echo "<p class='success'>✅ 5 Postes Supérieurs créés.</p>";

    // 8. Réactiver les contraintes
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "<p>✅ Contraintes de clés étrangères réactivées.</p>";

    echo "<hr><h2 class='success'>🎉 Mise à jour terminée avec succès !</h2>";
    echo "<p>Vous pouvez maintenant retourner sur l'application :</p>";
    echo "<ul>";
    echo "<li>👉 <a href='bureaux.html'>Voir les Bureaux</a></li>";
    echo "<li>👉 <a href='postes.html'>Voir les Postes</a></li>";
    echo "<li>👉 <a href='postes_superieurs.html'>Voir les Postes Supérieurs</a></li>";
    echo "</ul>";

} catch (Exception $e) {
    echo "<div class='error'><strong>❌ Erreur fatale :</strong> " . $e->getMessage() . "</div>";
    echo "<p>Veuillez vérifier votre configuration de base de données dans <code>config/db.php</code>.</p>";
}

echo "</div></body></html>";
