-- MySQL / MariaDB Schema for Sys_gestion_maintenance
CREATE DATABASE IF NOT EXISTS maintenance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE maintenance;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  prenom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  telephone VARCHAR(30) DEFAULT '',
  service VARCHAR(100) DEFAULT '',
  role ENUM('employe', 'technicien', 'admin') NOT NULL DEFAULT 'employe',
  mot_de_passe VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS equipements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero_equipement VARCHAR(60) NOT NULL UNIQUE,
  nom VARCHAR(150) NOT NULL,
  type VARCHAR(80) NOT NULL,
  marque VARCHAR(80) DEFAULT '',
  date_achat DATE NULL,
  etat ENUM('fonctionnel', 'en panne', 'en maintenance', 'hors service') NOT NULL DEFAULT 'fonctionnel'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pannes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  equipement_id INT NOT NULL,
  user_id INT NOT NULL,
  description TEXT NOT NULL,
  date_signalement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  priorite ENUM('faible', 'moyenne', 'urgente') NOT NULL DEFAULT 'moyenne',
  statut ENUM('signalée', 'en cours', 'en réparation', 'réparée', 'non réparable') NOT NULL DEFAULT 'signalée',
  INDEX idx_pannes_statut (statut),
  INDEX idx_pannes_user (user_id),
  FOREIGN KEY (equipement_id) REFERENCES equipements(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS interventions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  panne_id INT NOT NULL,
  technicien_id INT NULL,
  date_intervention DATETIME NULL,
  description_reparation TEXT NULL,
  duree_reparation VARCHAR(50) NULL,
  pieces_remplacees VARCHAR(255) NULL,
  FOREIGN KEY (panne_id) REFERENCES pannes(id) ON DELETE CASCADE,
  FOREIGN KEY (technicien_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  titre VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  type ENUM('nouvelle_panne', 'intervention_assignee', 'reparation_terminee') NOT NULL,
  lu BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_user_lu (user_id, lu),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
