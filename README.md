# Sys_gestion_maintenance
# Projet 8 : Système de Gestion de Maintenance et de Réparation

Application web centralisée permettant de gérer le cycle de vie des équipements, le signalement des pannes, le suivi des interventions techniques, l'historique de maintenance et les notifications multi-canaux (in-app & email).

---

## Architecture Git & Répartition des Tâches par Branche

Le développement est structuré autour de **4 branches fonctionnelles** rattachées à `main`, avec une séparation stricte des dossiers afin d'éviter tout conflit lors des Pull Requests.

### 1. `feature/auth-users` — Authentification, Profil & Socle Commun
**Objectifs :**
- **Gestion des comptes (Section 4.1) :** Inscription et connexion sécurisée (`nom`, `prénom`, `email`, `téléphone`, `service`, `rôle` par défaut : `Employé`).
- **Profil utilisateur :** Consultation et modification des informations personnelles et du mot de passe pour tout utilisateur connecté.
- **Sécurité & Middlewares :** Contrôle d'accès par rôle (`Employé`, `Technicien`, `Administrateur`).
- **Service de notifications (Section 10) :** Service centralisé (`notificationService`) pour l'enregistrement des alertes en base de données (in-app) et l'envoi d'emails, accompagné du composant de notifications dans la barre de navigation.

**Fichiers dédiés :**
```text
models/User.*
models/Notification.*
controllers/authController.*
middlewares/roleMiddleware.*
services/notificationService.*
views/auth/*
views/profile/*
controllers/panneController.* & controllers/interventionController.* — Call notificationService functions when a breakdown is created, assigned, or completed.
