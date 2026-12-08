<?php
declare(strict_types=1);

/**
 * Seeds initial demo data if the users table is currently empty.
 */
function seedDemoData(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $daysAgo = static function (int $days): string {
        return (new DateTimeImmutable("-{$days} days"))->format('Y-m-d H:i:s');
    };

    $demoHash = password_hash('password123', PASSWORD_DEFAULT);

    $pdo->beginTransaction();
    try {
        // 1. Demo Users (preserving explicit IDs 1..5 for demo switcher compatibility)
        $userStmt = $pdo->prepare(
            'INSERT INTO users (id, nom, prenom, email, telephone, service, role, mot_de_passe, created_at)
             VALUES (:id, :nom, :prenom, :email, :telephone, :service, :role, :mot_de_passe, :created_at)'
        );
        $users = [
            [1, 'Essaghir', 'Anass', 'technicien@maintenance.local', '06 11 22 33 44', 'Maintenance IT', 'technicien', $daysAgo(45)],
            [2, 'Bouzegar', 'Amine', 'admin@maintenance.local', '06 10 10 10 10', 'Direction Technique', 'admin', $daysAgo(60)],
            [3, 'Elalaoui', 'Sara', 'employe@maintenance.local', '06 22 33 44 55', 'Comptabilité', 'employe', $daysAgo(40)],
            [4, 'Bennani', 'Yassine', 'yassine@maintenance.local', '06 33 44 55 66', 'RH', 'employe', $daysAgo(30)],
            [5, 'Alami', 'Omar', 'omar@maintenance.local', '06 44 55 66 77', 'Maintenance CVC', 'technicien', $daysAgo(25)],
        ];
        foreach ($users as [$id, $nom, $prenom, $email, $tel, $service, $role, $createdAt]) {
            $userStmt->execute([
                ':id'           => $id,
                ':nom'          => $nom,
                ':prenom'       => $prenom,
                ':email'        => $email,
                ':telephone'    => $tel,
                ':service'      => $service,
                ':role'         => $role,
                ':mot_de_passe' => $demoHash,
                ':created_at'   => $createdAt,
            ]);
        }

        // 2. Demo Equipements
        $eqStmt = $pdo->prepare(
            'INSERT INTO equipements (id, numero_equipement, nom, type, marque, date_achat, etat)
             VALUES (:id, :numero, :nom, :type, :marque, :date_achat, :etat)'
        );
        $equipements = [
            [1, 'EQ-2026-014', 'Imprimante HP LaserJet Pro', 'imprimante', 'HP', '2024-03-15', 'en panne'],
            [2, 'EQ-2026-042', 'PC Dell OptiPlex 7090', 'ordinateur', 'Dell', '2025-01-10', 'en panne'],
            [3, 'EQ-2025-003', 'Climatisation Daikin Salle Serveur', 'climatisation', 'Daikin', '2023-06-20', 'en maintenance'],
            [4, 'EQ-2024-019', 'Serveur Rack Lenovo ThinkSystem', 'ordinateur', 'Lenovo', '2024-09-05', 'fonctionnel'],
            [5, 'EQ-2022-008', 'Compresseur Atlas Copco Atelier B', 'machine industrielle', 'Atlas Copco', '2022-02-11', 'fonctionnel'],
            [6, 'EQ-2021-011', 'Utilitaire Renault Kangoo', 'véhicule', 'Renault', '2021-11-02', 'hors service'],
        ];
        foreach ($equipements as [$id, $num, $nom, $type, $marque, $dateAchat, $etat]) {
            $eqStmt->execute([
                ':id'         => $id,
                ':numero'     => $num,
                ':nom'        => $nom,
                ':type'       => $type,
                ':marque'     => $marque,
                ':date_achat' => $dateAchat,
                ':etat'       => $etat,
            ]);
        }

        // 3. Demo Pannes
        $panneStmt = $pdo->prepare(
            'INSERT INTO pannes (id, equipement_id, user_id, description, date_signalement, priorite, statut)
             VALUES (:id, :equipement_id, :user_id, :description, :date_signalement, :priorite, :statut)'
        );
        $pannes = [
            [1, 1, 3, 'Bourrage papier constant et erreur unité de fusion', $daysAgo(1), 'urgente', 'signalée'],
            [2, 2, 4, 'Écran bleu au démarrage de Windows', $daysAgo(2), 'moyenne', 'signalée'],
            [3, 3, 3, 'Fuite de gaz réfrigérant, température salle serveur élevée', $daysAgo(3), 'urgente', 'en réparation'],
            [4, 1, 3, 'Rouleau d’entraînement usé sur le bac principal', $daysAgo(35), 'moyenne', 'réparée'],
            [5, 5, 4, 'Vibration anormale et baisse de pression au compresseur', $daysAgo(18), 'urgente', 'réparée'],
            [6, 6, 4, 'Boîte de vitesses bloquée lors du déplacement terrain', $daysAgo(12), 'faible', 'non réparable'],
        ];
        foreach ($pannes as [$id, $eqId, $uId, $desc, $dateSig, $prio, $statut]) {
            $panneStmt->execute([
                ':id'               => $id,
                ':equipement_id'    => $eqId,
                ':user_id'          => $uId,
                ':description'      => $desc,
                ':date_signalement' => $dateSig,
                ':priorite'         => $prio,
                ':statut'           => $statut,
            ]);
        }

        // 4. Demo Interventions
        $intStmt = $pdo->prepare(
            'INSERT INTO interventions (id, panne_id, technicien_id, date_intervention, description_reparation, duree_reparation, pieces_remplacees)
             VALUES (:id, :panne_id, :technicien_id, :date_intervention, :description_reparation, :duree_reparation, :pieces_remplacees)'
        );
        $interventions = [
            [1, 3, 1, $daysAgo(2), 'Recharge gaz R410A en cours et contrôle étanchéité.', '1h45', 'Joint détendeur'],
            [2, 4, 1, $daysAgo(34), 'Remplacement du kit de rouleaux bac 1 et nettoyage capteurs.', '45 min', 'Kit rouleaux HP RM2-5452'],
            [3, 5, 5, $daysAgo(17), 'Remplacement courroie principale et recalibrage soupape.', '2h30', 'Courroie trapézoïdale, filtre air'],
            [4, 6, 5, $daysAgo(10), 'Transmission endommagée au-delà du seuil économique de réparation.', '1h15', 'Aucune'],
        ];
        foreach ($interventions as [$id, $panneId, $techId, $dateInt, $descRep, $duree, $pieces]) {
            $intStmt->execute([
                ':id'                     => $id,
                ':panne_id'               => $panneId,
                ':technicien_id'          => $techId,
                ':date_intervention'      => $dateInt,
                ':description_reparation' => $descRep,
                ':duree_reparation'       => $duree,
                ':pieces_remplacees'      => $pieces,
            ]);
        }

        // 5. Demo Notifications
        $notifStmt = $pdo->prepare(
            'INSERT INTO notifications (id, user_id, titre, message, type, lu, created_at)
             VALUES (:id, :user_id, :titre, :message, :type, :lu, :created_at)'
        );
        $notifications = [
            [1, 1, 'Nouvelle panne urgente', 'Sara Elalaoui a signalé une panne urgente sur Imprimante HP LaserJet Pro.', 'nouvelle_panne', 0, $daysAgo(1)],
            [2, 2, 'Nouvelle panne urgente', 'Panne urgente signalée sur Imprimante HP LaserJet Pro (EQ-2026-014).', 'nouvelle_panne', 0, $daysAgo(1)],
            [3, 3, 'Intervention en cours', 'Anass Essaghir travaille sur Climatisation Daikin Salle Serveur.', 'intervention_assignee', 0, $daysAgo(2)],
            [4, 3, 'Réparation terminée', 'La panne sur Imprimante HP LaserJet Pro (rouleau) a été marquée réparée.', 'reparation_terminee', 1, $daysAgo(34)],
            [5, 2, 'Équipement hors service', 'Utilitaire Renault Kangoo (EQ-2021-011) a été classé non réparable.', 'reparation_terminee', 1, $daysAgo(10)],
        ];
        foreach ($notifications as [$id, $uId, $titre, $msg, $type, $lu, $createdAt]) {
            $notifStmt->execute([
                ':id'         => $id,
                ':user_id'    => $uId,
                ':titre'      => $titre,
                ':message'    => $msg,
                ':type'       => $type,
                ':lu'         => $lu,
                ':created_at' => $createdAt,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once __DIR__ . '/db.php';
    $pdo = getPDO();
    seedDemoData($pdo);
    echo "Base de données initialisée et peuplée avec succès.\n";
}
