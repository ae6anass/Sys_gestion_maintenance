# Sys_gestion_maintenance
Shared Base on main (Before creating branches)
Push these skeleton files first so all 4 branches work off the same foundation:

config/database.* (DB connection + initial schema/migrations for users, equipements, pannes, interventions, notifications)

index.* / app.* (main server entry point)

views/layouts/main.* or src/components/Navbar.* (shared header/sidebar skeleton)

public/css/style.css (global styles)

Branch 1: feature/auth-users
Files to CREATE:

Backend:

models/User.* — User schema/queries (nom, prenom, email, telephone, service, role, password).

controllers/authController.* — Logic for register, login, logout.

controllers/userController.* — Logic for profile update + Admin CRUD for users/technicians.

middleware/authMiddleware.* — Session/JWT check + role guards (isAdmin, isTechnicien, isEmploye).

routes/authRoutes.* & routes/userRoutes.* — Endpoints for /login, /register, /profile, /admin/users.

Frontend:

views/auth/login.* & views/auth/register.*

views/users/profile.* & views/admin/usersList.*

Files to MODIFY:

app.* — Register authRoutes and userRoutes.

Navbar.* — Add Login/Logout and Profile links.

Branch 2: feature/equipements
Files to CREATE:

Backend:

models/Equipement.* — Schema/queries (numero, nom, type, marque, date_achat, etat).

controllers/equipementController.* — Add, edit, delete, list, and filter equipment.

routes/equipementRoutes.* — Endpoints for /equipements (protected by admin role for write actions).

Frontend:

views/equipements/list.* — Table with search/filter by type, brand, or status.

views/equipements/form.* — Add/Edit equipment form (Admin).

Files to MODIFY:

app.* — Register equipementRoutes.

Navbar.* — Add "Équipements" link.

Branch 3: feature/pannes-interventions
Files to CREATE:

Backend:

models/Panne.* — Schema/queries (equipement_id, user_id, description, date_signalement, priorite, statut).

models/Intervention.* — Schema/queries (panne_id, technicien_id, date_intervention, description_reparation, duree, pieces_remplacees).

controllers/panneController.* — Employee reports a breakdown; view current status.

controllers/interventionController.* — Technician accepts/is assigned an intervention, logs repair details, updates status (signalée, en cours, en réparation, réparée, non réparable).

routes/panneRoutes.* & routes/interventionRoutes.*

Frontend:

views/pannes/reportForm.* — Form for employees to select an equipment and declare a breakdown.

views/pannes/list.* — List of breakdowns (filtered by role: employee sees theirs, technician/admin sees all).

views/interventions/detail.* — Technician view to accept, log parts/duration, and update status.

Files to MODIFY:

app.* — Register panneRoutes and interventionRoutes.

Navbar.* — Add "Pannes" and "Interventions" links.

Branch 4: feature/historique-notifications
Files to CREATE:

Backend:

models/Notification.* — Schema/queries (user_id, message, is_read, created_at).

services/notificationService.* — Reusable helper functions (notifyNewPanne(), notifyAssigned(), notifyCompleted()) handling both in-app DB inserts and email sending.

controllers/historiqueController.* — Queries for past breakdowns, completed repairs, breakdown frequency stats, and problematic equipment.

controllers/notificationController.* — Fetch unread notifications and mark as read.

routes/historiqueRoutes.* & routes/notificationRoutes.*

Frontend:

views/historique/dashboard.* — Maintenance history table + stats/charts for frequent breakdowns.

views/components/notificationBell.* — Dropdown/badge for in-app alerts.

Files to MODIFY (after Branch 3 is merged):

app.* — Register historiqueRoutes and notificationRoutes.

Navbar.* — Add "Historique" link and the notificationBell component.

controllers/panneController.* & controllers/interventionController.* — Call notificationService functions when a breakdown is created, assigned, or completed.
