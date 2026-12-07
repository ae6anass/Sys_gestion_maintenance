-- Données de démonstration réalistes en français
-- Mots de passe de démonstration :
--   Admins      : admin123
--   Techniciens : tech123
--   Employés    : emp123

USE gestion_maintenance;

-- 1. Utilisateurs (2 admins, 3 techniciens, 4 employés)
INSERT INTO users (id, nom, prenom, email, telephone, service, role, password, created_at) VALUES
(1, 'El Amrani', 'Karim', 'admin@maintenance.ma', '+212 661-102030', 'Direction SI', 'admin', '$2b$10$83Se1vymY6HmY28GE5lQqO/3cSfPZ6Cmf.TGRb1U.JM1HgnChP.jq', DATE_SUB(NOW(), INTERVAL 120 DAY)),
(2, 'Benjelloun', 'Salma', 'salma.admin@maintenance.ma', '+212 661-405060', 'Moyens Généraux', 'admin', '$2b$10$83Se1vymY6HmY28GE5lQqO/3cSfPZ6Cmf.TGRb1U.JM1HgnChP.jq', DATE_SUB(NOW(), INTERVAL 110 DAY)),

(3, 'Bennani', 'Youssef', 'youssef.tech@maintenance.ma', '+212 662-112233', 'Support Technique', 'technicien', '$2b$10$1gK0bDImjspYbeMYK4S4YeTylIzvNRFWUiLMCsM37fknK73H3guVK', DATE_SUB(NOW(), INTERVAL 100 DAY)),
(4, 'Chraibi', 'Nadia', 'nadia.tech@maintenance.ma', '+212 663-445566', 'Infrastructure & Réseau', 'technicien', '$2b$10$1gK0bDImjspYbeMYK4S4YeTylIzvNRFWUiLMCsM37fknK73H3guVK', DATE_SUB(NOW(), INTERVAL 95 DAY)),
(5, 'Tazi', 'Mehdi', 'mehdi.tech@maintenance.ma', '+212 664-778899', 'Maintenance Matérielle', 'technicien', '$2b$10$1gK0bDImjspYbeMYK4S4YeTylIzvNRFWUiLMCsM37fknK73H3guVK', DATE_SUB(NOW(), INTERVAL 85 DAY)),

(6, 'Alami', 'Sara', 'sara.alami@maintenance.ma', '+212 665-101010', 'Comptabilité', 'employe', '$2b$10$P07uS.bkfMUC0kELehrZk.C4VuUPxqAjRqG/hC8OQ/mB27y97NpJC', DATE_SUB(NOW(), INTERVAL 80 DAY)),
(7, 'Idrissi', 'Omar', 'omar.idrissi@maintenance.ma', '+212 666-202020', 'Ressources Humaines', 'employe', '$2b$10$P07uS.bkfMUC0kELehrZk.C4VuUPxqAjRqG/hC8OQ/mB27y97NpJC', DATE_SUB(NOW(), INTERVAL 75 DAY)),
(8, 'Fassi', 'Laila', 'laila.fassi@maintenance.ma', '+212 667-303030', 'Scolarité', 'employe', '$2b$10$P07uS.bkfMUC0kELehrZk.C4VuUPxqAjRqG/hC8OQ/mB27y97NpJC', DATE_SUB(NOW(), INTERVAL 60 DAY)),
(9, 'Berrada', 'Hamza', 'hamza.berrada@maintenance.ma', '+212 668-404040', 'Logistique', 'employe', '$2b$10$P07uS.bkfMUC0kELehrZk.C4VuUPxqAjRqG/hC8OQ/mB27y97NpJC', DATE_SUB(NOW(), INTERVAL 50 DAY));

-- 2. Équipements (12 équipements variés)
INSERT INTO equipements (id, numero_equipement, nom, type, marque, date_achat, etat, created_at) VALUES
(1, 'EQ-SRV-001', 'Serveur Principal ERP', 'Serveur', 'Dell', '2023-03-15', 'en maintenance', DATE_SUB(NOW(), INTERVAL 120 DAY)),
(2, 'EQ-IMP-002', 'Imprimante Laser Couleur R2', 'Imprimante', 'HP', '2022-09-10', 'en maintenance', DATE_SUB(NOW(), INTERVAL 115 DAY)),
(3, 'EQ-PC-003', 'Poste Comptabilité 04', 'Ordinateur fixe', 'Lenovo', '2024-01-20', 'fonctionnel', DATE_SUB(NOW(), INTERVAL 100 DAY)),
(4, 'EQ-LAP-004', 'Laptop Direction RH', 'Ordinateur portable', 'Dell', '2024-05-08', 'fonctionnel', DATE_SUB(NOW(), INTERVAL 90 DAY)),
(5, 'EQ-NET-005', 'Switch Cœur Bâtiment B', 'Switch Réseau', 'Cisco', '2023-06-22', 'en maintenance', DATE_SUB(NOW(), INTERVAL 85 DAY)),
(6, 'EQ-CLIM-006', 'Climatiseur Salle Serveurs', 'Climatiseur', 'Daikin', '2021-07-01', 'fonctionnel', DATE_SUB(NOW(), INTERVAL 80 DAY)),
(7, 'EQ-PROJ-007', 'Vidéoprojecteur Amphi A', 'Vidéoprojecteur', 'Epson', '2022-11-12', 'hors service', DATE_SUB(NOW(), INTERVAL 70 DAY)),
(8, 'EQ-OND-008', 'Onduleur Rack 3000VA', 'Onduleur', 'APC', '2023-02-14', 'fonctionnel', DATE_SUB(NOW(), INTERVAL 65 DAY)),
(9, 'EQ-IMP-009', 'Multifonction Scolarité', 'Imprimante', 'Canon', '2023-08-30', 'fonctionnel', DATE_SUB(NOW(), INTERVAL 55 DAY)),
(10, 'EQ-LAP-010', 'Workstation CAO 02', 'Station de travail', 'HP', '2024-02-18', 'fonctionnel', DATE_SUB(NOW(), INTERVAL 45 DAY)),
(11, 'EQ-SCAN-011', 'Scanner Haute Vitesse', 'Scanner', 'Epson', '2023-10-05', 'fonctionnel', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(12, 'EQ-NET-012', 'Point d\'Accès Wi-Fi Hall', 'Borne Wi-Fi', 'Cisco', '2024-04-12', 'fonctionnel', DATE_SUB(NOW(), INTERVAL 20 DAY));

-- 3. Pannes (10 pannes couvrant toutes les priorités et tous les statuts)
INSERT INTO pannes (id, equipement_id, user_id, description, date_signalement, priorite, statut) VALUES
-- Pannes clôturées (historique sur les derniers mois)
(1, 3, 6, 'Écran bleu récurrent au démarrage de la session Windows', DATE_SUB(NOW(), INTERVAL 92 DAY), 'moyenne', 'réparée'),
(2, 2, 7, 'Bourrage papier permanent dans le bac supérieur et bruit mécanique', DATE_SUB(NOW(), INTERVAL 64 DAY), 'moyenne', 'réparée'),
(3, 6, 1, 'Fuite d\'eau au niveau de l\'unité intérieure et baisse de refroidissement', DATE_SUB(NOW(), INTERVAL 48 DAY), 'urgente', 'réparée'),
(4, 8, 9, 'Alarme batterie faible continue sur l\'onduleur du rack B', DATE_SUB(NOW(), INTERVAL 35 DAY), 'urgente', 'réparée'),
(5, 7, 8, 'Lampe grillée et carte mère vidéo endommagée suite à une surtension', DATE_SUB(NOW(), INTERVAL 21 DAY), 'faible', 'non réparable'),
(6, 9, 8, 'Perte de connexion réseau intermittente lors de l\'envoi de lots PDF', DATE_SUB(NOW(), INTERVAL 14 DAY), 'faible', 'réparée'),

-- Pannes actives (en cours / en réparation)
(7, 1, 6, 'Surchauffe du contrôleur RAID et ralentissement critique du serveur ERP', DATE_SUB(NOW(), INTERVAL 3 DAY), 'urgente', 'en réparation'),
(8, 5, 9, 'Ports 13 à 24 hors ligne sur le switch de l\'étage B', DATE_SUB(NOW(), INTERVAL 2 DAY), 'urgente', 'en cours'),

-- Pannes signalées non encore assignées
(9, 2, 7, 'Traces noires verticales sur toutes les impressions recto-verso', DATE_SUB(NOW(), INTERVAL 1 DAY), 'urgente', 'signalée'),
(10, 11, 8, 'Le chargeur automatique de documents (ADF) ne détecte plus les feuilles', DATE_SUB(NOW(), INTERVAL 5 HOUR), 'moyenne', 'signalée');

-- 4. Interventions (clôturées et en cours)
INSERT INTO interventions (id, panne_id, technicien_id, date_intervention, description_reparation, duree_reparation, pieces_remplacees) VALUES
(1, 1, 3, DATE_SUB(NOW(), INTERVAL 91 DAY), 'Remplacement de la barrette RAM défectueuse et mise à jour du BIOS.', '1h15', 'Module RAM DDR4 16 Go'),
(2, 2, 5, DATE_SUB(NOW(), INTERVAL 63 DAY), 'Nettoyage complet des rouleaux d\'entraînement et remplacement du patin de prise papier.', '45 min', 'Kit galets d\'entraînement HP'),
(3, 3, 5, DATE_SUB(NOW(), INTERVAL 47 DAY), 'Débouchage du tuyau d\'évacuation des condensats et recharge en fluide frigorigène.', '2h30', 'Joint d\'étanchéité, Gaz R32'),
(4, 4, 4, DATE_SUB(NOW(), INTERVAL 34 DAY), 'Remplacement du pack batteries interne et test d\'autonomie sous charge.', '1h30', 'Pack batteries APC RBC7'),
(5, 5, 3, DATE_SUB(NOW(), INTERVAL 20 DAY), 'Diagnostic complet : carte mère HS suite à surtension, coût de réparation supérieur au remplacement.', '1h00', 'Aucune (appareil réformé)'),
(6, 6, 4, DATE_SUB(NOW(), INTERVAL 13 DAY), 'Attribution d\'une IP fixe, mise à jour firmware et remplacement du câble RJ45 Cat6.', '50 min', 'Câble RJ45 Cat6 3m'),
(7, 7, 4, DATE_SUB(NOW(), INTERVAL 2 DAY), 'Remplacement du ventilateur châssis en cours, sauvegarde préventive des volumes RAID.', '1h45', 'Ventilateur Dell PowerEdge'),
(8, 8, 3, DATE_SUB(NOW(), INTERVAL 1 DAY), 'Diagnostic des ports PoE et vérification de l\'alimentation redondante.', NULL, NULL);

-- 5. Notifications
INSERT INTO notifications (user_id, message, is_read, created_at) VALUES
(1, 'Nouvelle panne URGENTE signalée sur Imprimante Laser Couleur R2 (EQ-IMP-002).', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'Nouvelle panne signalée sur Scanner Haute Vitesse (EQ-SCAN-011) par Scolarité.', 0, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(1, 'Intervention #7 passée en statut « en réparation » sur Serveur Principal ERP.', 0, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(1, 'Équipement Vidéoprojecteur Amphi A (EQ-PROJ-007) marqué « hors service ».', 1, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(2, 'Nouvelle panne URGENTE signalée sur Imprimante Laser Couleur R2 (EQ-IMP-002).', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'Intervention assignée sur Switch Cœur Bâtiment B (EQ-NET-005).', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 'Intervention assignée sur Serveur Principal ERP (EQ-SRV-001).', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(6, 'Votre panne sur Poste Comptabilité 04 a été marquée comme réparée.', 1, DATE_SUB(NOW(), INTERVAL 91 DAY));
