-- ============================================================
-- Application de Gestion du Personnel (GRH)
-- Base de données : grh_db
-- ============================================================

CREATE DATABASE IF NOT EXISTS grh_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE grh_db;

-- ============================================================
-- 1. UTILISATEUR GRH (UN SEUL UTILISATEUR)
-- ============================================================
DROP TABLE IF EXISTS utilisateurs;
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(32) NOT NULL COMMENT 'MD5 hash',
    role VARCHAR(20) DEFAULT 'grh',
    id_employe INT NULL COMMENT 'Lien vers employes.id pour les comptes employé',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Compte gestionnaire RH — Password: grh123
INSERT INTO utilisateurs (username, password, role) VALUES
('grh', MD5('grh123'), 'grh');
-- NB : les comptes EMPLOYÉ sont créés plus bas, après l'insertion des employés.

-- ============================================================
-- 2. SERVICES
-- ============================================================
DROP TABLE IF EXISTS services;
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle TEXT NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO services (id, libelle, description) VALUES
(1, 'Secteur Développement Humain et Action Socio-économique', 'Éducation, Santé, Habitat, Social, Énergie, Mines, Agriculture'),
(2, 'Secteur Développement des Programmes Locaux', 'Plans communaux, Comptes d\'affectation spéciale, Budgets décentralisés'),
(3, 'Secteur Développement des Infrastructures et Régulation', 'Transports, Travaux Publics, Environnement, TIC'),
(4, 'Secteur Synthèse Budgétaire', 'Suivi de l\'exécution, Consolidation budgétaire, Système d\'information'),
(5, 'Direction de la DPSB', 'Bureau des Moyens et de la Formation');

-- ============================================================
-- 3. BUREAUX
-- ============================================================
DROP TABLE IF EXISTS bureaux;
CREATE TABLE bureaux (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_service INT NOT NULL,
    numero VARCHAR(20) NOT NULL,
    libelle TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_service) REFERENCES services(id) ON DELETE CASCADE
);

INSERT INTO bureaux (id_service, numero, libelle) VALUES
(1, 'S1-B1', 'Bureau des Secteurs de l\'Éducation Nationale, de la Formation et de l\'Enseignement Professionnels, de l\'Enseignement Supérieur et de la Recherche Scientifique.'),
(1, 'S1-B2', 'Bureau des Secteurs de l\'Habitat et de l\'Urbanisme, de la Santé, de la Jeunesse et des Sports, des Affaires Religieuses et de la Culture, du Travail et de l\'Emploi, et des Transferts Sociaux et de la Protection Sociale.'),
(1, 'S1-B3', 'Bureau des Secteurs de l\'Énergie et des Mines, de l\'Industrie, de la Petite et Moyenne Entreprise et de la Promotion des Investissements, du Tourisme et de l\'Artisanat, de la Pêche et des Ressources Halieutiques, de l\'Agriculture et du Développement Rural.'),
(2, 'S2-B1', 'Bureau des Plans Communaux de Développement.'),
(2, 'S2-B2', 'Bureau de Suivi des Ressources et des Financements des Comptes d\'Affectation Spéciale.'),
(2, 'S2-B3', 'Bureau de Suivi des Investissements Financés par les Budgets Décentralisés des Collectivités Territoriales.'),
(3, 'S3-B1', 'Bureau des Secteurs des Transports, des Télécommunications, des Travaux Publics, de la Communication et du Commerce.'),
(3, 'S3-B2', 'Bureau des Secteurs de l\'Aménagement du Territoire et de l\'Environnement, des Ressources en Eau, de la Poste et des Technologies de l\'Information et de la Communication.'),
(4, 'S4-B1', 'Bureau de la Mise en Place de Suivi de l\'Exécution et de l\'Analyse Budgétaires.'),
(4, 'S4-B2', 'Bureau de la Synthèse et de la Consolidation Budgétaire.'),
(4, 'S4-B3', 'Bureau du Système d\'Information, des Données et des Statistiques Budgétaires et des Équilibres Locaux.'),
(5, 'S5-B1', 'Bureau des Moyens et de la Formation.');

-- ============================================================
-- 4. POSTES
-- ============================================================
DROP TABLE IF EXISTS postes;
CREATE TABLE postes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    libelle TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO postes (id, code, libelle) VALUES
(1, 'ADM', 'Administrateur'),
(2, 'ATT-ADM', 'Attaché Administrateur'),
(3, 'AGT-BUR', 'Agent de Bureau'),
(4, 'TECH-SUP', 'Technicien Supérieur'),
(5, 'ING-INFO', 'Ingénieur en Informatique');

-- ============================================================
-- 5. POSTES SUPÉRIEURS
-- ============================================================
DROP TABLE IF EXISTS postes_superieurs;
CREATE TABLE postes_superieurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_poste INT NOT NULL,
    libelle TEXT NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_poste) REFERENCES postes(id) ON DELETE CASCADE
);

INSERT INTO postes_superieurs (id, id_poste, libelle, description) VALUES
(1, 1, 'Chef de Service du Développement Humain et de l\'Action Socio-économique', 'Responsable du Secteur 1'),
(2, 2, 'Chef de Service du Développement des Programmes Locaux', 'Responsable du Secteur 2'),
(3, 3, 'Chef de Service du Développement des Infrastructures et Régulation', 'Responsable du Secteur 3'),
(4, 4, 'Chef de Service de la Synthèse Budgétaire', 'Responsable du Secteur 4'),
(5, 5, 'Directeur de la D.P.S.B.', 'Directeur de la Direction');

-- ============================================================
-- 6. EMPLOYÉS
-- ============================================================
DROP TABLE IF EXISTS employes;
CREATE TABLE employes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100),
    telephone VARCHAR(20),
    date_naissance DATE,
    sexe ENUM('M', 'F') DEFAULT 'M',
    echelon INT DEFAULT 1,
    adresse TEXT,
    date_entree DATE NOT NULL,
    date_sortie DATE,
    type_employeur VARCHAR(50) DEFAULT 'CDI',
    salaire DECIMAL(10,2) DEFAULT 0.00,
    id_service INT,
    id_bureau INT,
    id_poste INT,
    id_poste_superieur INT,
    statut ENUM('present','absent','conge','mission','depart') DEFAULT 'present',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_service) REFERENCES services(id) ON DELETE SET NULL,
    FOREIGN KEY (id_bureau) REFERENCES bureaux(id) ON DELETE SET NULL,
    FOREIGN KEY (id_poste) REFERENCES postes(id) ON DELETE SET NULL,
    FOREIGN KEY (id_poste_superieur) REFERENCES postes_superieurs(id) ON DELETE SET NULL
);

INSERT INTO employes (matricule, nom, prenom, email, telephone, date_naissance, sexe, echelon, adresse, date_entree, type_employeur, salaire, id_service, id_bureau, id_poste, statut) VALUES
('EMP001', 'Benali', 'Ahmed', 'ahmed.benali@grh.dz', '0555123456', '1985-03-15', 'M', 5, '12 Rue de la Paix, Alger', '2015-01-10', 'CDI', 85000.00, 1, 1, 1, 'present'),
('EMP002', 'Mansouri', 'Fatima', 'fatima.mansouri@grh.dz', '0551234567', '1990-07-22', 'F', 3, '45 Avenue des Fleurs, Oran', '2018-03-15', 'CDI', 65000.00, 2, 2, 3, 'present'),
('EMP003', 'Khelil', 'Karim', 'karim.khelil@grh.dz', '0662345678', '1988-11-05', 'M', 4, '78 Rue Didouche, Constantine', '2016-06-01', 'CDI', 75000.00, 3, 5, 5, 'conge'),
('EMP004', 'Hamidi', 'Soraya', 'soraya.hamidi@grh.dz', '0550987654', '1992-02-18', 'F', 2, '23 Cité Nouar, Annaba', '2020-09-01', 'CDD', 55000.00, 4, 6, 4, 'present'),
('EMP005', 'Saidi', 'Omar', 'omar.saidi@grh.dz', '0771234567', '1987-06-30', 'M', 6, '5 Rue Larbi Ben Mhidi, Alger', '2013-04-20', 'CDI', 90000.00, 5, 7, 1, 'absent'),
('EMP006', 'Bouzid', 'Nadia', 'nadia.bouzid@grh.dz', '0561234567', '1995-09-12', 'F', 1, '30 Avenue Soumam, Béjaia', '2022-01-15', 'CDD', 48000.00, 6, 8, 2, 'present'),
('EMP007', 'Cherif', 'Rachid', 'rachid.cherif@grh.dz', '0664567890', '1983-12-28', 'M', 7, '9 Rue 8 Mai 1945, Sétif', '2010-07-10', 'CDI', 95000.00, 3, 4, 5, 'present'),
('EMP008', 'Aouadi', 'Leila', 'leila.aouadi@grh.dz', '0553456789', '1993-04-06', 'F', 3, '17 Boulevard Krim Belkacem, Tizi Ouzou', '2019-05-20', 'CDI', 62000.00, 2, 3, 3, 'mission');

-- ============================================================
-- COMPTES EMPLOYÉ (un par employé) — identifiant = matricule,
-- mot de passe commun = 'employe' (ex: EMP001 / employe)
-- ============================================================
INSERT INTO utilisateurs (username, password, role, id_employe)
SELECT matricule, MD5('employe'), 'employe', id FROM employes;

-- ============================================================
-- 7. CONGÉS
-- ============================================================
DROP TABLE IF EXISTS conges;
CREATE TABLE conges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_employe INT NOT NULL,
    type_conge VARCHAR(50) NOT NULL COMMENT 'Annuel, Maladie, Maternité, Sans solde',
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    motif TEXT,
    statut ENUM('en_attente','accepte','refuse') DEFAULT 'en_attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_employe) REFERENCES employes(id) ON DELETE CASCADE
);

INSERT INTO conges (id_employe, type_conge, date_debut, date_fin, motif, statut) VALUES
(3, 'Annuel', '2026-02-01', '2026-02-28', 'Congé annuel 2026', 'accepte'),
(1, 'Maladie', '2025-11-10', '2025-11-20', 'Arrêt maladie', 'accepte'),
(4, 'Maternité', '2025-06-01', '2025-09-01', 'Congé maternité', 'accepte');

-- ============================================================
-- 8. ABSENCES
-- ============================================================
DROP TABLE IF EXISTS absences;
CREATE TABLE absences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_employe INT NOT NULL,
    date_absence DATE NOT NULL,
    motif TEXT,
    duree_jours INT DEFAULT 1,
    justifiee BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_employe) REFERENCES employes(id) ON DELETE CASCADE
);

INSERT INTO absences (id_employe, date_absence, motif, duree_jours, justifiee) VALUES
(5, '2026-03-03', 'Absence non justifiée', 1, FALSE),
(2, '2025-12-15', 'Problème familial', 1, TRUE),
(7, '2026-01-20', 'Absence injustifiée', 2, FALSE);

-- ============================================================
-- 9. MISSIONS
-- ============================================================
DROP TABLE IF EXISTS missions;
CREATE TABLE missions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_employe INT NOT NULL,
    lieu VARCHAR(100) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    objet TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_employe) REFERENCES employes(id) ON DELETE CASCADE
);

INSERT INTO missions (id_employe, lieu, date_debut, date_fin, objet) VALUES
(8, 'Oran', '2026-03-01', '2026-03-10', 'Formation management RH'),
(7, 'Paris', '2025-10-15', '2025-10-25', 'Conférence internationale informatique'),
(1, 'Alger', '2026-01-20', '2026-01-22', 'Réunion annuelle directeurs');

-- ============================================================
-- 10. SANCTIONS
-- ============================================================
DROP TABLE IF EXISTS sanctions;
CREATE TABLE sanctions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_employe INT NOT NULL,
    type_sanction VARCHAR(50) NOT NULL COMMENT 'Avertissement, Blâme, Mise à pied, Licenciement',
    date_sanction DATE NOT NULL,
    motif TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_employe) REFERENCES employes(id) ON DELETE CASCADE
);

INSERT INTO sanctions (id_employe, type_sanction, date_sanction, motif) VALUES
(5, 'Avertissement', '2026-01-15', 'Absences répétées non justifiées'),
(6, 'Blâme', '2025-09-20', 'Retards fréquents'),
(3, 'Avertissement', '2024-06-10', 'Non-respect des délais');

-- ============================================================
-- 11. PROMOTIONS
-- ============================================================
DROP TABLE IF EXISTS promotions;
CREATE TABLE promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_employe INT NOT NULL,
    ancien_poste VARCHAR(100),
    nouveau_poste VARCHAR(100) NOT NULL,
    date_promotion DATE NOT NULL,
    motif TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_employe) REFERENCES employes(id) ON DELETE CASCADE
);

INSERT INTO promotions (id_employe, ancien_poste, nouveau_poste, date_promotion, motif) VALUES
(7, 'Technicien', 'Informaticien Senior', '2023-01-01', 'Excellent travail et ancienneté'),
(1, 'Directeur Adjoint', 'Directeur Général', '2018-06-01', 'Promotion méritée'),
(2, 'Agent RH', 'Gestionnaire RH', '2021-09-01', 'Compétences confirmées');

-- ============================================================
-- 12. AVANCEMENTS D'ÉCHELON
-- ============================================================
DROP TABLE IF EXISTS avancements;
CREATE TABLE avancements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_employe INT NOT NULL,
    ancien_echelon INT NOT NULL,
    nouvel_echelon INT NOT NULL,
    date_avancement DATE NOT NULL,
    condition_seniority VARCHAR(50) COMMENT '2.5-3.5 ans selon règle',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_employe) REFERENCES employes(id) ON DELETE CASCADE
);

INSERT INTO avancements (id_employe, ancien_echelon, nouvel_echelon, date_avancement, condition_seniority) VALUES
(1, 4, 5, '2022-01-10', '3 ans de séniorité'),
(7, 6, 7, '2023-07-10', '3 ans de séniorité'),
(3, 3, 4, '2023-06-01', '2.5 ans de séniorité');

-- ============================================================
-- 13. DÉPARTS
-- ============================================================
DROP TABLE IF EXISTS departs;
CREATE TABLE departs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_employe INT NOT NULL,
    date_depart DATE NOT NULL,
    motif TEXT NOT NULL,
    type_depart VARCHAR(50) NOT NULL COMMENT 'Retraite, Démission, Licenciement, Mutation, Décès',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_employe) REFERENCES employes(id) ON DELETE CASCADE
);

-- ============================================================
-- 14. SUIVI DIPLÔMES
-- ============================================================
DROP TABLE IF EXISTS suivi_diplomes;
CREATE TABLE suivi_diplomes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_employe INT NOT NULL,
    specialite VARCHAR(100) NOT NULL,
    etablissement VARCHAR(150) NOT NULL,
    date_obtention DATE NOT NULL,
    niveau VARCHAR(50) COMMENT 'Bac, Licence, Master, Doctorat, BTS, ...',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_employe) REFERENCES employes(id) ON DELETE CASCADE
);

INSERT INTO suivi_diplomes (id_employe, specialite, etablissement, date_obtention, niveau) VALUES
(1, 'Management des Organisations', 'Université d Alger 3', '2008-07-01', 'Master'),
(2, 'Gestion des Ressources Humaines', 'Université Oran 2', '2013-07-01', 'Licence'),
(3, 'Informatique', 'USTHB Alger', '2012-07-01', 'Master'),
(4, 'Finance et Comptabilité', 'Université Annaba', '2015-07-01', 'Licence'),
(5, 'Transport et Logistique', 'Institut National Logistique', '2010-07-01', 'BTS'),
(7, 'Génie Informatique', 'ESI Alger', '2007-07-01', 'Ingénieur d État'),
(8, 'Administration du Travail', 'Université Constantine', '2016-07-01', 'Licence');

-- ============================================================
-- VUES UTILES
-- ============================================================

-- Vue employé complet
CREATE OR REPLACE VIEW v_employes AS
SELECT 
    e.id, e.matricule, e.nom, e.prenom, e.email, e.telephone,
    e.date_naissance, e.sexe, e.echelon, e.adresse,
    e.date_entree, e.date_sortie, e.type_employeur, e.salaire, e.statut,
    s.libelle AS service,
    b.libelle AS bureau, b.numero AS numero_bureau,
    p.libelle AS poste, p.code AS code_poste,
    ps.libelle AS poste_superieur,
    e.id_service, e.id_bureau, e.id_poste, e.id_poste_superieur
FROM employes e
LEFT JOIN services s ON e.id_service = s.id
LEFT JOIN bureaux b ON e.id_bureau = b.id
LEFT JOIN postes p ON e.id_poste = p.id
LEFT JOIN postes_superieurs ps ON e.id_poste_superieur = ps.id;
