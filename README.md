# 🏛️ GRH — Système de Gestion du Personnel (DPSB)

> Application web sécurisée de gestion des ressources humaines pour une administration publique.
> Elle remplace la gestion manuelle par une solution numérique centralisée, traçable et sécurisée.

![PHP](https://img.shields.io/badge/PHP-8-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?logo=javascript&logoColor=black)
![Chart.js](https://img.shields.io/badge/Chart.js-Graphs-FF6384?logo=chartdotjs&logoColor=white)

---

## ✨ Fonctionnalités

### 👔 Espace Gestionnaire RH
- 🔐 Authentification sécurisée + gestion de sessions
- 📊 **Tableau de bord** temps réel avec graphiques auto-rafraîchis (statut, service, sexe)
- 👥 **Gestion des employés** : ajout, modification, suppression, recherche, photo de profil
- 🗂️ **Suivi de carrière** complet : congés, absences, missions, sanctions, promotions, avancements, départs, diplômes
- ✅ **Validation des demandes** de congé (notification + Accepter / Refuser)
- 🏢 Gestion des services, bureaux, postes et postes supérieurs
- 📄 Génération d'**attestation de travail** (impression / PDF)
- 🔑 **Mot de passe oublié** par e-mail (jeton sécurisé, expirant, à usage unique)

### 🧑‍💼 Espace Employé (accès restreint)
- Consultation de **son propre profil** et de **son suivi de carrière** (lecture seule)
- **Demande de congé**
- **Téléchargement de son attestation** de travail
- ❌ Aucun accès aux données des autres employés ni à l'administration

---

## 🛠️ Stack technique

| Couche | Technologies |
|--------|--------------|
| Frontend | HTML5, CSS3, JavaScript (vanilla), Chart.js |
| Backend | PHP 8 (API REST), PDO |
| Base de données | MySQL (15 tables + 1 vue) |
| Serveur local | Apache (WAMP) |

**Architecture :** client-serveur de type **RESTful** — le frontend appelle des endpoints PHP (`/api`) qui dialoguent avec MySQL et renvoient du **JSON**.

---

## 🗄️ Base de données

15 tables reliées par des **clés étrangères** + une **vue** `v_employes` (jointures employé / service / poste / bureau) :

`employes`, `services`, `postes`, `postes_superieurs`, `bureaux`, `conges`, `absences`, `missions`, `sanctions`, `promotions`, `avancements`, `departs`, `suivi_diplomes`, `utilisateurs`, `password_resets`.

---

## 🚀 Installation

1. Installer **WAMP** (ou XAMPP) et le démarrer (icône verte).
2. Cloner le projet dans le dossier `www` :
   ```bash
   git clone https://github.com/<votre-utilisateur>/grh-dpsb.git grh_project
   ```
3. Dans **phpMyAdmin**, créer une base **`prj`** et importer :
   - `grh_db.sql`
   - `password_resets.sql`
4. Configurer l'e-mail :
   ```bash
   cd config
   cp mailer.example.php mailer.php
   # puis renseigner votre Gmail + mot de passe d'application dans mailer.php
   ```
5. Ouvrir : **`http://localhost/grh_project/`**

---

## 🔑 Comptes de démonstration

| Rôle | Identifiant | Mot de passe |
|------|-------------|--------------|
| Gestionnaire RH | `grh` | `grh123` |
| Employé | `EMP001` … `EMP008` | `employe` |

---

## 📸 Captures d'écran

> Placez vos images dans un dossier `screenshots/` et décommentez les lignes ci-dessous.

<!-- ![Connexion](screenshots/login.png) -->
<!-- ![Tableau de bord](screenshots/dashboard.png) -->
<!-- ![Fiche employé](screenshots/employe_detail.png) -->
<!-- ![Espace employé](screenshots/espace_employe.png) -->

---

## 🔒 Sécurité

- Mots de passe **hachés** (à migrer vers `password_hash`/bcrypt — MD5 actuel à des fins pédagogiques)
- **Requêtes préparées** (PDO) contre l'injection SQL
- **Contrôle d'accès par rôle** (RBAC) côté serveur
- Identifiant de l'employé lu **depuis la session** (jamais depuis l'URL)
- Jeton de réinitialisation **aléatoire, expirant et à usage unique**
- ⚠️ Les secrets (mot de passe Gmail) sont **hors dépôt** (`mailer.php` ignoré ; voir `mailer.example.php`)

---

## 🔭 Améliorations futures
Pagination de la liste des employés, stockage des photos en fichiers (au lieu de base64), notifications automatiques, application mobile, passage en HTTPS.

---

## 👩‍💻 Auteur
Projet de fin d'études — Gestion du Personnel d'une Administration Publique (DPSB).
