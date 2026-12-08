const crypto = require('crypto');

function hashPassword(password) {
  const salt = crypto.randomBytes(16).toString('hex');
  const derived = crypto.scryptSync(String(password), salt, 64).toString('hex');
  return `${salt}:${derived}`;
}

function verifyPassword(password, storedHash) {
  if (!storedHash || !storedHash.includes(':')) return false;
  const [salt, keyHex] = storedHash.split(':');
  const derived = crypto.scryptSync(String(password), salt, 64);
  const keyBuf = Buffer.from(keyHex, 'hex');
  if (derived.length !== keyBuf.length) return false;
  return crypto.timingSafeEqual(derived, keyBuf);
}

const defaultDemoPasswordHash = hashPassword('password123');

function createInitialStore() {
  const now = Date.now();
  const daysAgo = (d) => new Date(now - d * 24 * 60 * 60 * 1000);

  return {
    counters: {
      users: 5,
      equipements: 6,
      pannes: 6,
      interventions: 4,
      notifications: 5
    },
    users: [
      {
        id: 1,
        nom: 'Essaghir',
        prenom: 'Anass',
        email: 'technicien@maintenance.local',
        telephone: '06 11 22 33 44',
        service: 'Maintenance IT',
        role: 'technicien',
        mot_de_passe: defaultDemoPasswordHash,
        created_at: daysAgo(45)
      },
      {
        id: 2,
        nom: 'Bouzegar',
        prenom: 'Amine',
        email: 'admin@maintenance.local',
        telephone: '06 10 10 10 10',
        service: 'Direction Technique',
        role: 'admin',
        mot_de_passe: defaultDemoPasswordHash,
        created_at: daysAgo(60)
      },
      {
        id: 3,
        nom: 'Elalaoui',
        prenom: 'Sara',
        email: 'employe@maintenance.local',
        telephone: '06 22 33 44 55',
        service: 'Comptabilité',
        role: 'employe',
        mot_de_passe: defaultDemoPasswordHash,
        created_at: daysAgo(40)
      },
      {
        id: 4,
        nom: 'Bennani',
        prenom: 'Yassine',
        email: 'yassine@maintenance.local',
        telephone: '06 33 44 55 66',
        service: 'RH',
        role: 'employe',
        mot_de_passe: defaultDemoPasswordHash,
        created_at: daysAgo(30)
      },
      {
        id: 5,
        nom: 'Alami',
        prenom: 'Omar',
        email: 'omar@maintenance.local',
        telephone: '06 44 55 66 77',
        service: 'Maintenance CVC',
        role: 'technicien',
        mot_de_passe: defaultDemoPasswordHash,
        created_at: daysAgo(25)
      }
    ],
    equipements: [
      {
        id: 1,
        numero_equipement: 'EQ-2026-014',
        nom: 'Imprimante HP LaserJet Pro',
        type: 'imprimante',
        marque: 'HP',
        date_achat: '2024-03-15',
        etat: 'en panne'
      },
      {
        id: 2,
        numero_equipement: 'EQ-2026-042',
        nom: 'PC Dell OptiPlex 7090',
        type: 'ordinateur',
        marque: 'Dell',
        date_achat: '2025-01-10',
        etat: 'en panne'
      },
      {
        id: 3,
        numero_equipement: 'EQ-2025-003',
        nom: 'Climatisation Daikin Salle Serveur',
        type: 'climatisation',
        marque: 'Daikin',
        date_achat: '2023-06-20',
        etat: 'en maintenance'
      },
      {
        id: 4,
        numero_equipement: 'EQ-2024-019',
        nom: 'Serveur Rack Lenovo ThinkSystem',
        type: 'ordinateur',
        marque: 'Lenovo',
        date_achat: '2024-09-05',
        etat: 'fonctionnel'
      },
      {
        id: 5,
        numero_equipement: 'EQ-2022-008',
        nom: 'Compresseur Atlas Copco Atelier B',
        type: 'machine industrielle',
        marque: 'Atlas Copco',
        date_achat: '2022-02-11',
        etat: 'fonctionnel'
      },
      {
        id: 6,
        numero_equipement: 'EQ-2021-011',
        nom: 'Utilitaire Renault Kangoo',
        type: 'véhicule',
        marque: 'Renault',
        date_achat: '2021-11-02',
        etat: 'hors service'
      }
    ],
    pannes: [
      {
        id: 1,
        equipement_id: 1,
        user_id: 3,
        description: 'Bourrage papier constant et erreur unité de fusion',
        date_signalement: daysAgo(1),
        priorite: 'urgente',
        statut: 'signalée'
      },
      {
        id: 2,
        equipement_id: 2,
        user_id: 4,
        description: 'Écran bleu au démarrage de Windows',
        date_signalement: daysAgo(2),
        priorite: 'moyenne',
        statut: 'signalée'
      },
      {
        id: 3,
        equipement_id: 3,
        user_id: 3,
        description: 'Fuite de gaz réfrigérant, température salle serveur élevée',
        date_signalement: daysAgo(3),
        priorite: 'urgente',
        statut: 'en réparation'
      },
      {
        id: 4,
        equipement_id: 1,
        user_id: 3,
        description: 'Rouleau d’entraînement usé sur le bac principal',
        date_signalement: daysAgo(35),
        priorite: 'moyenne',
        statut: 'réparée'
      },
      {
        id: 5,
        equipement_id: 5,
        user_id: 4,
        description: 'Vibration anormale et baisse de pression au compresseur',
        date_signalement: daysAgo(18),
        priorite: 'urgente',
        statut: 'réparée'
      },
      {
        id: 6,
        equipement_id: 6,
        user_id: 4,
        description: 'Boîte de vitesses bloquée lors du déplacement terrain',
        date_signalement: daysAgo(12),
        priorite: 'faible',
        statut: 'non réparable'
      }
    ],
    interventions: [
      {
        id: 1,
        panne_id: 3,
        technicien_id: 1,
        date_intervention: daysAgo(2),
        description_reparation: 'Recharge gaz R410A en cours et contrôle étanchéité.',
        duree_reparation: '1h45',
        pieces_remplacees: 'Joint détendeur'
      },
      {
        id: 2,
        panne_id: 4,
        technicien_id: 1,
        date_intervention: daysAgo(34),
        description_reparation: 'Remplacement du kit de rouleaux bac 1 et nettoyage capteurs.',
        duree_reparation: '45 min',
        pieces_remplacees: 'Kit rouleaux HP RM2-5452'
      },
      {
        id: 3,
        panne_id: 5,
        technicien_id: 5,
        date_intervention: daysAgo(17),
        description_reparation: 'Remplacement courroie principale et recalibrage soupape.',
        duree_reparation: '2h30',
        pieces_remplacees: 'Courroie trapézoïdale, filtre air'
      },
      {
        id: 4,
        panne_id: 6,
        technicien_id: 5,
        date_intervention: daysAgo(10),
        description_reparation: 'Transmission endommagée au-delà du seuil économique de réparation.',
        duree_reparation: '1h15',
        pieces_remplacees: 'Aucune'
      }
    ],
    notifications: [
      {
        id: 1,
        user_id: 1,
        titre: 'Nouvelle panne urgente',
        message: 'Sara Elalaoui a signalé une panne urgente sur Imprimante HP LaserJet Pro.',
        type: 'nouvelle_panne',
        lu: false,
        created_at: daysAgo(1)
      },
      {
        id: 2,
        user_id: 2,
        titre: 'Nouvelle panne urgente',
        message: 'Panne urgente signalée sur Imprimante HP LaserJet Pro (EQ-2026-014).',
        type: 'nouvelle_panne',
        lu: false,
        created_at: daysAgo(1)
      },
      {
        id: 3,
        user_id: 3,
        titre: 'Intervention en cours',
        message: 'Anass Essaghir travaille sur Climatisation Daikin Salle Serveur.',
        type: 'intervention_assignee',
        lu: false,
        created_at: daysAgo(2)
      },
      {
        id: 4,
        user_id: 3,
        titre: 'Réparation terminée',
        message: 'La panne sur Imprimante HP LaserJet Pro (rouleau) a été marquée réparée.',
        type: 'reparation_terminee',
        lu: true,
        created_at: daysAgo(34)
      },
      {
        id: 5,
        user_id: 2,
        titre: 'Équipement hors service',
        message: 'Utilitaire Renault Kangoo (EQ-2021-011) a été classé non réparable.',
        type: 'reparation_terminee',
        lu: true,
        created_at: daysAgo(10)
      }
    ]
  };
}

const store = createInitialStore();

function nextId(table) {
  store.counters[table] += 1;
  return store.counters[table];
}

module.exports = {
  store,
  nextId,
  hashPassword,
  verifyPassword
};
