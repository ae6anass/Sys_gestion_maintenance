-- Schéma unifié de la base de données : Sys_gestion_maintenance
-- Compatible avec tous les modules (Admin, Auth/Users, Équipements, Techniciens, Historique/Notifications)

CREATE DATABASE IF NOT EXISTS gestion_maintenance
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE gestion_maintenance;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS interventions;
DROP TABLE IF EXISTS pannes;
DROP TABLE IF EXISTS equipements;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  prenom VARCHAR(100) NOT NULL,
  email VARCHAR(191) NOT NULL UNIQUE,
  telephone VARCHAR(30) DEFAULT NULL,
  service VARCHAR(100) DEFAULT NULL,
  role ENUM('admin', 'technicien', 'employe') NOT NULL DEFAULT 'employe',
  password VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_role (role),
  INDEX idx_users_service (service)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE equipements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero_equipement VARCHAR(80) NOT NULL UNIQUE,
  nom VARCHAR(150) NOT NULL,
  type VARCHAR(100) NOT NULL,
  marque VARCHAR(100) NOT NULL,
  date_achat DATE DEFAULT NULL,
  etat ENUM('fonctionnel', 'en maintenance', 'hors service') NOT NULL DEFAULT 'fonctionnel',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_equipements_etat (etat),
  INDEX idx_equipements_type (type),
  INDEX idx_equipements_marque (marque)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pannes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  equipement_id INT NOT NULL,
  user_id INT DEFAULT NULL,
  description TEXT NOT NULL,
  date_signalement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  priorite ENUM('faible', 'moyenne', 'urgente') NOT NULL DEFAULT 'moyenne',
  statut ENUM('signalée', 'en cours', 'en réparation', 'réparée', 'non réparable') NOT NULL DEFAULT 'signalée',
  CONSTRAINT fk_pannes_equipement
    FOREIGN KEY (equipement_id) REFERENCES equipements(id) ON DELETE CASCADE,
  CONSTRAINT fk_pannes_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_pannes_statut (statut),
  INDEX idx_pannes_priorite (priorite),
  INDEX idx_pannes_date (date_signalement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE interventions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  panne_id INT NOT NULL,
  technicien_id INT DEFAULT NULL,
  date_intervention DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  description_reparation TEXT DEFAULT NULL,
  duree_reparation VARCHAR(100) DEFAULT NULL,
  pieces_remplacees TEXT DEFAULT NULL,
  CONSTRAINT fk_interventions_panne
    FOREIGN KEY (panne_id) REFERENCES pannes(id) ON DELETE CASCADE,
  CONSTRAINT fk_interventions_technicien
    FOREIGN KEY (technicien_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_interventions_panne (panne_id),
  INDEX idx_interventions_tech (technicien_id),
  INDEX idx_interventions_date (date_intervention)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notifications_user_read (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
