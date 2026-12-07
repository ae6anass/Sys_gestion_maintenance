# Guide d'installation & d'intégration — Admin Board (`feature/admin`)

Ce document explique comment installer, initialiser et exécuter le **Tableau de bord Administrateur** (`feature/admin`), ainsi que la méthode d'intégration avec les autres branches du projet `Sys_gestion_maintenance`.

---

## 1. Prérequis

- **Node.js** >= 18.x et **npm**
- **MySQL** 8.x ou **MariaDB** 10.6+

---

## 2. Installation & Configuration

1. Installer les dépendances Node.js :
   ```bash
   npm install
   ```

2. Créer le fichier `.env` à partir de `.env.example` :
   ```bash
   cp .env.example .env
   ```
   Adaptez `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME` selon votre serveur MySQL/MariaDB local.
   - `DEV_ADMIN_BYPASS=true` permet d'accéder directement à `/admin/dashboard` sans passer par `/auth/login` pendant le développement. Passez-le à `false` en production ou pour tester le flux de connexion complet.

3. Initialiser le schéma MySQL et les données de démonstration :
   ```bash
   npm run db:init
   ```
   *(Alternative manuelle via client MySQL :)*
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/seed.sql
   ```

4. Démarrer le serveur Express :
   ```bash
   npm start
   ```
   Ouvrir `http://localhost:3000` (redirige automatiquement vers `/admin/dashboard`).

---

## 3. Comptes de démonstration (`database/seed.sql`)

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@maintenance.ma` | `admin123` |
| Technicien | `youssef.tech@maintenance.ma` | `tech123` |
| Employé | `sara.alami@maintenance.ma` | `emp123` |

---

## 4. Architecture & Intégration avec les autres branches

La branche `feature/admin` a été conçue pour s'intégrer sans conflit avec `feature/technicians` et les autres modules :

- `config/db.js` expose un pool `mysql2/promise` compatible avec `db.query(...)` et `db.getConnection()` utilisé dans `origin/feature/technicians:models/Intervention.js`.
- Aucun fichier réservé à `feature/technicians` (`models/Intervention.js`, `controllers/technicienController.js`, `routes/technicienRoutes.js`, `views/technicians/*`) n'est créé ou modifié sur `feature/admin` (la gestion admin des interventions utilise `models/AdminIntervention.js`).
- `database/schema.sql` unifie les 5 tables (`users`, `equipements`, `pannes`, `interventions`, `notifications`) et garde `duree_reparation` en `VARCHAR(100)` pour accepter aussi bien `"2h30"` que des durées en minutes.
- `app.js` contient des emplacements commentés prêts pour monter les routeurs coéquipiers (`/technicians`, `/equipements`, `/pannes`, `/interventions`, `/historique`, `/notifications`).
