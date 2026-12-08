# Sys_gestion_maintenance

Application unifiée de gestion de maintenance (pannes, interventions, parc équipements, notifications et administration).

## Stack Technique

- **Front-end :** HTML5 + CSS3 + Bootstrap 5.3 + Bootstrap Icons + JavaScript (Vanilla JS)
- **Back-end :** PHP 8.x (Front Controller `index.php` + `.htaccess`, architecture MVC)
- **Base de données :** MySQL / MariaDB via **PDO** (`config/db.php`, requêtes préparées)

## Structure du Projet

- `index.php` & `.htaccess` : Routeur central (compatible Apache/XAMPP et `php -S`)
- `config/` : Configuration (`config.php`), connexion PDO auto-initialisée (`db.php`), schéma SQL (`schema.sql`), données de démo (`seed.php`) et helpers (`helpers.php`)
- `middleware/` : Authentification par session PHP et contrôle d'accès par rôle (`AuthMiddleware.php`)
- `models/` : Modèles PDO (`User.php`, `Equipement.php`, `Panne.php`, `Intervention.php`, `Notification.php`)
- `controllers/` : Contrôleurs (`AuthController.php`, `AdminController.php`, `TechnicienController.php`, `UserController.php`, `NotificationController.php`)
- `services/` : Service de notifications in-app (`NotificationService.php`)
- `views/` : Vues HTML5/PHP modulaires (`auth/`, `profile/`, `notifications/`, `admin/`, `technicians/`, `users/`, `partials/`)
- `public/` : Ressources statiques (`css/app.css`, `js/app.js`)

## Installation & Lancement (XAMPP ou PHP CLI)

1. Démarrez **MySQL** (et **Apache** si vous passez par XAMPP).
2. Option A — **XAMPP :** Placez ou liez le dossier dans `C:\xampp\htdocs\Sys_gestion_maintenance` et ouvrez `http://localhost/Sys_gestion_maintenance/`.
3. Option B — **Serveur PHP intégré :**
   ```bash
   php -S localhost:8000 index.php
   ```
   Puis ouvrez `http://localhost:8000/`.
4. Au premier accès, `config/db.php` crée automatiquement la base `maintenance`, les tables de `config/schema.sql` et les données de démonstration (ou importez manuellement `config/schema.sql` et exécutez `php config/seed.php`).

**Comptes de démonstration (mot de passe : `password123`) :**
- **Administrateur :** `admin@maintenance.local`
- **Technicien :** `technicien@maintenance.local`
- **Employé :** `employe@maintenance.local`

---

# Répartition Complète des Tâches par Branche (`Projet 8`)

---

## 1. Branche `feature/auth-users` — Authentification, Profil & Socle Commun

### Modèles & Services
- [ ] **Modèle `User` :** Créer le schéma/table avec `id`, `nom`, `prenom`, `email` (unique), `telephone`, `service`, `role` (`Employé` par défaut, `Technicien`, `Administrateur`), `mot_de_passe` (hashé), `created_at`.
- [ ] **Modèle `Notification` :** Créer le schéma/table avec `id`, `user_id`, `titre`, `message`, `type` (`nouvelle_panne`, `intervention_assignee`, `reparation_terminee`), `lu` (booléen, défaut `false`), `created_at`.
- [ ] **Service `notificationService` :**
  - [ ] Fonction `notifyUser(userId, titre, message, type)` : enregistre la notification en base de données (in-app).
  - [ ] Fonction `sendEmailNotification(email, sujet, contenu)` : envoi d'email via SMTP / Nodemailer / Mailer.

### Contrôleurs, Routes & Sécurité
- [ ] **Inscription (`GET/POST /register`) :** Validation des champs, hashage du mot de passe, création du compte avec rôle `Employé`.
- [ ] **Connexion (`GET/POST /login`) :** Vérification des identifiants, création de session ou token JWT, redirection vers le tableau de bord selon le rôle (`admin` / `techniciens` / `users`).
- [ ] **Déconnexion (`POST/GET /logout`) :** Destruction de la session / suppression du token.
- [ ] **Gestion du profil (`GET/PUT /profile`) :** Affichage et modification des informations personnelles (`nom`, `prenom`, `telephone`, `service`) et changement de mot de passe.
- [ ] **Middlewares de contrôle d'accès (`roleMiddleware`) :**
  - [ ] `isAuthenticated` : bloque les visiteurs non connectés.
  - [ ] `isAdmin`, `isTechnicien`, `isEmploye` : restreint l'accès aux routes selon le rôle.
- [ ] **API/Routes Notifications (`GET /notifications`, `PUT /notifications/:id/read`) :** Récupération et marquage des notifications comme lues.

### Interfaces (Vues)
- [ ] `views/auth/login.*` : Formulaire de connexion.
- [ ] `views/auth/register.*` : Formulaire d'inscription (`nom`, `prénom`, `email`, `téléphone`, `service`, `mot de passe`).
- [ ] `views/profile/edit.*` : Page de modification du profil utilisateur.
- [ ] Composant **Cloche de notifications** dans la barre de navigation globale (`Navbar`) avec compteur de messages non lus.

---

## 2. Branche `feature/admin` — Espace Administrateur

### Modèles
- [ ] **Modèle `Equipement` :** Créer le schéma/table avec `id`, `numero_equipement` (unique), `nom`, `type` (`ordinateur`, `imprimante`, `climatisation`, `machine industrielle`, `véhicule`, etc.), `marque`, `date_achat`, `etat` (`fonctionnel`, `en panne`, `en maintenance`, `hors service`).

### Contrôleurs & Routes
- [ ] **CRUD Équipements (`/admin/equipements`) :**
  - [ ] `GET /admin/equipements` : Lister tous les équipements avec filtres par `type` et `etat` et barre de recherche (`numero_equipement` / `nom`).
  - [ ] `POST /admin/equipements` : Ajouter un nouvel équipement.
  - [ ] `PUT /admin/equipements/:id` : Modifier les informations ou l'état d'un équipement.
  - [ ] `DELETE /admin/equipements/:id` : Supprimer un équipement.
- [ ] **Gestion des Utilisateurs & Techniciens (`/admin/users`) :**
  - [ ] `GET /admin/users` : Lister tous les utilisateurs inscrits (filtrable par rôle : `Employé`, `Technicien`, `Administrateur`).
  - [ ] `PUT /admin/users/:id/role` : Modifier le rôle d'un utilisateur (ex. promouvoir un compte en `Technicien` ou `Administrateur`).
  - [ ] `DELETE /admin/users/:id` : Supprimer ou désactiver un compte.
- [ ] **Supervision & Affectation des Interventions (`/admin/interventions`) :**
  - [ ] `GET /admin/pannes` : Consulter toutes les pannes signalées et l'état de toutes les réparations en cours.
  - [ ] `POST /admin/pannes/:id/assign` : Assigner manuellement un technicien à une panne (crée l'intervention, passe le statut à `en cours` et déclenche la notification *"Intervention assignée à un technicien"*).
- [ ] **Historique Global & Statistiques (`/admin/dashboard` & `/admin/historique`) :**
  - [ ] Calcul des KPIs : total équipements, pannes actives, réparations terminées, temps moyen de réparation.
  - [ ] Analyse de la fréquence des pannes (par mois / par type d'équipement).
  - [ ] Identification automatique des **équipements problématiques** (classement des équipements ayant le plus grand nombre de pannes).
  - [ ] Historique complet exportable/filtrable de toutes les réparations passées et des techniciens responsables.

### Interfaces (Vues)
- [ ] `views/admin/dashboard.*` : Vue d'ensemble avec KPIs, graphiques de fréquence des pannes et top des équipements problématiques.
- [ ] `views/admin/equipements/*` : Liste des équipements, formulaire d'ajout et formulaire de modification.
- [ ] `views/admin/users/*` : Tableau de gestion des utilisateurs et sélecteur de rôle.
- [ ] `views/admin/pannes/*` : Supervision des pannes avec modal/sélecteur d'affectation d'un technicien.
- [ ] `views/admin/historique.*` : Journal complet de maintenance.

---

## 3. Branche `feature/users` — Espace Utilisateur (Employé)

### Modèles
- [ ] **Modèle `Panne` :** Créer le schéma/table avec `id`, `equipement_id` (FK → `Equipement`), `user_id` (FK → `User`), `description`, `date_signalement`, `priorite` (`faible`, `moyenne`, `urgente`), `statut` (`signalée`, `en cours`, `en réparation`, `réparée`, `non réparable` — défaut : `signalée`).

### Contrôleurs & Routes
- [ ] **Signalement d'une panne (`/users/pannes/new`) :**
  - [ ] `GET /users/pannes/new` : Charger la liste des équipements disponibles et afficher le formulaire.
  - [ ] `POST /users/pannes` : Enregistrer la panne (`statut = 'signalée'`, `date_signalement = NOW()`), passer l'état de l'équipement à `en panne` et déclencher la notification *"Nouvelle panne signalée"* (in-app + email) vers les administrateurs et techniciens.
- [ ] **Suivi des demandes en cours (`/users/pannes`) :**
  - [ ] `GET /users/pannes` : Lister toutes les pannes déclarées par l'employé connecté avec filtre par statut et priorité.
  - [ ] `GET /users/pannes/:id` : Afficher le détail d'une demande (équipement, description, priorité, statut actuel, nom du technicien assigné et compte-rendu d'intervention s'il existe).
- [ ] **Historique personnel des réparations (`/users/historique`) :**
  - [ ] `GET /users/historique` : Lister uniquement les demandes clôturées (`réparée` ou `non réparable`) de l'employé avec date de résolution et détails de réparation.

### Interfaces (Vues)
- [ ] `views/users/dashboard.*` : Résumé des demandes actives de l'employé + bouton rapide **"Signaler une panne"**.
- [ ] `views/users/reportForm.*` : Formulaire de déclaration de panne (sélecteur d'équipement, description du problème, choix de priorité : `faible` / `moyenne` / `urgente`).
- [ ] `views/users/pannesList.*` : Tableau de suivi avec badges colorés de priorité et de statut (`signalée`, `en cours`, `en réparation`, `réparée`, `non réparable`).
- [ ] `views/users/panneDetail.*` : Fiche détaillée d'une panne et de son intervention associée.
- [ ] `views/users/historique.*` : Historique personnel des réparations terminées.

---

## 4. Branche `feature/technicians` — Espace Technicien

### Modèles
- [ ] **Modèle `Intervention` :** Créer le schéma/table avec `id`, `panne_id` (FK → `Panne`), `technicien_id` (FK → `User`), `date_intervention`, `description_reparation`, `duree_reparation` (en heures/minutes), `pieces_remplacees`.

### Contrôleurs & Routes
- [ ] **Consultation des pannes à traiter (`/technicians/pannes`) :**
  - [ ] `GET /technicians/pannes` : Afficher la file des pannes `signalée` (triées par urgence : `urgente` → `moyenne` → `faible`) ainsi que les interventions déjà assignées au technicien connecté.
- [ ] **Acceptation d'une intervention (`/technicians/pannes/:id/accept`) :**
  - [ ] `POST /technicians/pannes/:id/accept` : Créer l'enregistrement `Intervention` lié au technicien connecté, faire passer `panne.statut` à `en cours`, et notifier l'employé que sa demande est prise en charge.
- [ ] **Enregistrement & Mise à jour de la réparation (`/technicians/interventions/:id`) :**
  - [ ] `GET /technicians/interventions/:id` : Afficher la fiche complète de la panne et le formulaire d'intervention technique.
  - [ ] `PUT /technicians/interventions/:id` : Enregistrer/mettre à jour `date_intervention`, `description_reparation`, `duree_reparation`, `pieces_remplacees` et changer le statut (`en cours` → `en réparation` → `réparée` ou `non réparable`).
  - [ ] **Automatisation de clôture :** Si le statut passe à `réparée` (ou `non réparable`), mettre à jour `equipement.etat` (`fonctionnel` ou `hors service`) et déclencher la notification *"Réparation terminée"* (in-app + email) vers l'employé ayant signalé la panne.
- [ ] **Historique technique par équipement (`/technicians/equipements/:id/historique`) :**
  - [ ] `GET /technicians/equipements/:id/historique` : Afficher toutes les interventions antérieures réalisées sur cet équipement (dates, pannes précédentes, pièces déjà remplacées) pour faciliter le diagnostic.

### Interfaces (Vues)
- [ ] `views/technicians/dashboard.*` : File des pannes urgentes disponibles + liste *"Mes interventions en cours"*.
- [ ] `views/technicians/pannesList.*` : Tableau complet des pannes filtrable par priorité/statut avec bouton **"Accepter l'intervention"**.
- [ ] `views/technicians/interventionForm.*` : Fiche technique d'intervention (saisie date, description de réparation, durée, pièces remplacées, sélecteur de statut).
- [ ] `views/technicians/equipementHistory.*` : Vue de l'historique technique d'un équipement lors du diagnostic.
middlewares/roleMiddleware.*
services/notificationService.*
views/auth/*
views/profile/*
controllers/panneController.* & controllers/interventionController.* — Call notificationService functions when a breakdown is created, assigned, or completed.
