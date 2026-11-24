# Sys_gestion_maintenance
# Maintenance Management Web App — Git Workflow & Branch Guide

This guide defines the repository structure, branch responsibilities, and file ownership for the 4-branch development workflow to minimize merge conflicts.

---

## Shared Base on `main` (Setup First)

Before creating feature branches, push these skeleton files to `main` so all branches build on the same foundation:

* `config/database.*` — Database connection + initial schema/migrations (`users`, `equipements`, `pannes`, `interventions`, `notifications`)
* `index.*` / `app.*` — Main server entry point
* `views/layouts/main.*` or `src/components/Navbar.*` — Shared header/sidebar skeleton
* `public/css/style.css` — Global stylesheet

---

## Branch Breakdown

### 1. `feature/auth-users` — Authentication &  (amine)

#### Files to Create
* **Backend**
  * `models/User.*` — User schema/queries (`nom`, `prenom`, `email`, `telephone`, `service`, `role`, `password`)
  * `controllers/authController.*` — Register, login, and logout logic
  * `controllers/userController.*` — Profile update + Admin CRUD for users/technicians
  * `middleware/authMiddleware.*` — Session/JWT verification + role guards (`isAdmin`, `isTechnicien`, `isEmploye`)
  * `routes/authRoutes.*` & `routes/userRoutes.*` — Endpoints for `/login`, `/register`, `/profile`, `/admin/users`
* **Frontend**
  * `views/auth/login.*` & `views/auth/register.*`
  * `views/users/profile.*` & `views/admin/usersList.*`

#### Files to Modify
* `app.*` — Register `authRoutes` and `userRoutes`
* `Navbar.*` — Add Login/Logout and Profile links

---

### 2. `feature/equipements` — Equipment Management (Omar)

#### Files to Create
* **Backend**
  * `models/Equipement.*` — Schema/queries (`numero`, `nom`, `type`, `marque`, `date_achat`, `etat`)
  * `controllers/equipementController.*` — Add, edit, delete, list, and filter equipment
  * `routes/equipementRoutes.*` — Endpoints for `/equipements` (Admin role required for write actions)
* **Frontend**
  * `views/equipements/list.*` — Equipment table with search/filter by type, brand, or status
  * `views/equipements/form.*` — Add/Edit equipment form (Admin)

#### Files to Modify
* `app.*` — Register `equipementRoutes`
* `Navbar.*` — Add **Équipements** link

---

### 3. `feature/pannes-interventions` — Breakdowns & Repairs (Anass)

#### Files to Create
* **Backend**
  * `models/Panne.*` — Schema/queries (`equipement_id`, `user_id`, `description`, `date_signalement`, `priorite`, `statut`)
  * `models/Intervention.*` — Schema/queries (`panne_id`, `technicien_id`, `date_intervention`, `description_reparation`, `duree`, `pieces_remplacees`)
  * `controllers/panneController.*` — Employee breakdown reporting and status tracking
  * `controllers/interventionController.*` — Technician assignment/acceptance, repair logging, and status updates (`signalée`, `en cours`, `en réparation`, `réparée`, `non réparable`)
  * `routes/panneRoutes.*` & `routes/interventionRoutes.*`
* **Frontend**
  * `views/pannes/reportForm.*` — Form for employees to select an equipment and report a breakdown
  * `views/pannes/list.*` — Breakdown list (filtered by role: employees see their own; technicians/admins see all)
  * `views/interventions/detail.*` — Technician view to accept interventions, log parts/duration, and update status

#### Files to Modify
* `app.*` — Register `panneRoutes` and `interventionRoutes`
* `Navbar.*` — Add **Pannes** and **Interventions** links

---

### 4. `feature/historique-notifications` — History & Alerts (Sarah)

#### Files to Create
* **Backend**
  * `models/Notification.*` — Schema/queries (`user_id`, `message`, `is_read`, `created_at`)
  * `services/notificationService.*` — Helper functions (`notifyNewPanne()`, `notifyAssigned()`, `notifyCompleted()`) for in-app DB inserts and email alerts
  * `controllers/historiqueController.*` — Past breakdowns, completed repairs, frequency stats, and problematic equipment queries
  * `controllers/notificationController.*` — Fetch unread notifications and mark as read
  * `routes/historiqueRoutes.*` & `routes/notificationRoutes.*`
* **Frontend**
  * `views/historique/dashboard.*` — Maintenance history table + breakdown frequency stats/charts
  * `views/components/notificationBell.*` — Dropdown/badge for in-app alerts

#### Files to Modify *(after Branch 3 is merged)*
* `app.*` — Register `historiqueRoutes` and `notificationRoutes`
* `Navbar.*` — Add **Historique** link and the `notificationBell` component
* `controllers/panneController.*` & `controllers/interventionController.*` — Trigger `notificationService` on breakdown creation, assignment, and completion

---

## Merge Order

Merge branches into `main` in the following order to respect dependencies:

1. `feature/auth-users`
2. `feature/equipements`
3. `feature/pannes-interventions`
4. `feature/historique-notifications`

> **Tip:** Avoid editing files outside your branch's scope. Shared edits should stay limited to route registration in `app.*` and navigation links in `Navbar.*`.cationRoutes.

Navbar.* — Add "Historique" link and the notificationBell component.

controllers/panneController.* & controllers/interventionController.* — Call notificationService functions when a breakdown is created, assigned, or completed.
