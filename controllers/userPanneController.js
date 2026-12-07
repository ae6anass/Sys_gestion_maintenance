const db = require('../config/db');

let NotificationService = null;
try {
  NotificationService = require('../services/notificationService');
} catch (_err) {
  NotificationService = null;
}

const VALID_PRIORITES = ['faible', 'moyenne', 'urgente'];
const VALID_STATUTS = ['signalée', 'en cours', 'en réparation', 'réparée', 'non réparable'];

function setFlashSafe(req, type, message) {
  if (req.session) {
    req.session.flash = { type, message };
  }
}

exports.dashboard = async (req, res, next) => {
  try {
    const userId = req.user.id;

    const [[statsRow]] = await db.query(
      `SELECT
         COUNT(*) AS total,
         SUM(CASE WHEN statut IN ('signalée', 'en cours', 'en réparation') THEN 1 ELSE 0 END) AS actives,
         SUM(CASE WHEN statut IN ('signalée', 'en cours', 'en réparation') AND priorite = 'urgente' THEN 1 ELSE 0 END) AS urgentes_actives,
         SUM(CASE WHEN statut IN ('réparée', 'non réparable') THEN 1 ELSE 0 END) AS cloturees
       FROM pannes
       WHERE user_id = ?`,
      [userId]
    );

    const [recentPannes] = await db.query(
      `SELECT p.*,
              e.nom AS equipement_nom,
              e.numero_equipement,
              t.nom AS tech_nom,
              t.prenom AS tech_prenom
       FROM pannes p
       LEFT JOIN equipements e ON p.equipement_id = e.id
       LEFT JOIN interventions i ON i.id = (
         SELECT i2.id FROM interventions i2 WHERE i2.panne_id = p.id ORDER BY i2.id DESC LIMIT 1
       )
       LEFT JOIN users t ON i.technicien_id = t.id
       WHERE p.user_id = ?
       ORDER BY FIELD(p.priorite, 'urgente', 'moyenne', 'faible'), p.date_signalement DESC
       LIMIT 6`,
      [userId]
    );

    return res.render('users/dashboard', {
      pageTitle: 'Espace Employé — Tableau de bord',
      stats: {
        total: Number(statsRow.total || 0),
        actives: Number(statsRow.actives || 0),
        urgentes_actives: Number(statsRow.urgentes_actives || 0),
        cloturees: Number(statsRow.cloturees || 0)
      },
      recentPannes
    });
  } catch (err) {
    return next(err);
  }
};

exports.showReportForm = async (_req, res, next) => {
  try {
    const [equipements] = await db.query(
      'SELECT id, numero_equipement, nom, etat FROM equipements ORDER BY nom ASC'
    );

    return res.render('users/reportForm', {
      pageTitle: 'Signaler une panne',
      equipements,
      formData: { equipement_id: '', priorite: 'moyenne', description: '' }
    });
  } catch (err) {
    return next(err);
  }
};

exports.createPanne = async (req, res, next) => {
  const conn = await db.getConnection();
  try {
    const { equipement_id, priorite, description } = req.body;
    const cleanDesc = (description || '').trim();
    const cleanPriorite = VALID_PRIORITES.includes(priorite) ? priorite : 'moyenne';
    const eqId = Number(equipement_id);

    if (!eqId || !cleanDesc) {
      conn.release();
      setFlashSafe(req, 'danger', 'Veuillez sélectionner un équipement et décrire la panne.');
      const [equipements] = await db.query(
        'SELECT id, numero_equipement, nom, etat FROM equipements ORDER BY nom ASC'
      );
      return res.status(400).render('users/reportForm', {
        pageTitle: 'Signaler une panne',
        equipements,
        formData: { equipement_id: equipement_id || '', priorite: cleanPriorite, description: cleanDesc }
      });
    }

    await conn.beginTransaction();

    const [eqRows] = await conn.query(
      'SELECT id, nom, numero_equipement FROM equipements WHERE id = ?',
      [eqId]
    );
    if (eqRows.length === 0) {
      await conn.rollback();
      conn.release();
      setFlashSafe(req, 'danger', 'Équipement introuvable.');
      return res.redirect('/users/pannes/new');
    }

    const [insertResult] = await conn.query(
      `INSERT INTO pannes (equipement_id, user_id, description, date_signalement, priorite, statut)
       VALUES (?, ?, ?, NOW(), ?, 'signalée')`,
      [eqId, req.user.id, cleanDesc, cleanPriorite]
    );

    await conn.query(
      "UPDATE equipements SET etat = 'en maintenance' WHERE id = ?",
      [eqId]
    );

    if (NotificationService && typeof NotificationService.notifyNewPanne === 'function') {
      await NotificationService.notifyNewPanne(
        {
          panneId: insertResult.insertId,
          equipementNom: eqRows[0].nom,
          numeroEquipement: eqRows[0].numero_equipement,
          priorite: cleanPriorite
        },
        conn
      );
    }

    await conn.commit();
    conn.release();

    setFlashSafe(req, 'success', 'Votre signalement de panne a bien été enregistré.');
    return res.redirect('/users/pannes');
  } catch (err) {
    try {
      await conn.rollback();
    } catch (_rbErr) {}
    conn.release();
    return next(err);
  }
};

exports.listPannes = async (req, res, next) => {
  try {
    const statut = VALID_STATUTS.includes(req.query.statut) ? req.query.statut : '';
    const priorite = VALID_PRIORITES.includes(req.query.priorite) ? req.query.priorite : '';

    let sql = `
      SELECT p.*,
             e.nom AS equipement_nom,
             e.numero_equipement,
             e.etat AS equipement_etat,
             t.nom AS tech_nom,
             t.prenom AS tech_prenom
      FROM pannes p
      LEFT JOIN equipements e ON p.equipement_id = e.id
      LEFT JOIN interventions i ON i.id = (
        SELECT i2.id FROM interventions i2 WHERE i2.panne_id = p.id ORDER BY i2.id DESC LIMIT 1
      )
      LEFT JOIN users t ON i.technicien_id = t.id
      WHERE p.user_id = ?
    `;
    const params = [req.user.id];

    if (statut) {
      sql += ' AND p.statut = ?';
      params.push(statut);
    }
    if (priorite) {
      sql += ' AND p.priorite = ?';
      params.push(priorite);
    }

    sql += " ORDER BY FIELD(p.priorite, 'urgente', 'moyenne', 'faible'), p.date_signalement DESC";

    const [pannes] = await db.query(sql, params);

    return res.render('users/pannesList', {
      pageTitle: 'Mes pannes signalées',
      pannes,
      filters: { statut, priorite }
    });
  } catch (err) {
    return next(err);
  }
};

exports.panneDetail = async (req, res, next) => {
  try {
    const panneId = Number(req.params.id);
    if (!panneId) {
      setFlashSafe(req, 'warning', 'Identifiant de panne invalide.');
      return res.redirect('/users/pannes');
    }

    const [rows] = await db.query(
      `SELECT p.*,
              e.nom AS equipement_nom,
              e.numero_equipement,
              e.type AS equipement_type,
              e.marque AS equipement_marque,
              e.etat AS equipement_etat,
              i.id AS intervention_id,
              i.date_intervention,
              i.description_reparation,
              i.duree_reparation,
              i.pieces_remplacees,
              t.nom AS tech_nom,
              t.prenom AS tech_prenom,
              t.telephone AS tech_telephone
       FROM pannes p
       LEFT JOIN equipements e ON p.equipement_id = e.id
       LEFT JOIN interventions i ON i.id = (
         SELECT i2.id FROM interventions i2 WHERE i2.panne_id = p.id ORDER BY i2.id DESC LIMIT 1
       )
       LEFT JOIN users t ON i.technicien_id = t.id
       WHERE p.id = ?`,
      [panneId]
    );

    const panne = rows[0] || null;
    const isPrivileged = req.user.role === 'admin' || req.user.role === 'technicien';

    if (!panne || (!isPrivileged && Number(panne.user_id) !== Number(req.user.id))) {
      setFlashSafe(req, 'danger', 'Demande introuvable ou accès non autorisé.');
      return res.redirect('/users/pannes');
    }

    return res.render('users/panneDetail', {
      pageTitle: `Détail panne #${panne.id}`,
      panne
    });
  } catch (err) {
    return next(err);
  }
};

exports.historique = async (req, res, next) => {
  try {
    const priorite = VALID_PRIORITES.includes(req.query.priorite) ? req.query.priorite : '';

    let sql = `
      SELECT p.*,
             e.nom AS equipement_nom,
             e.numero_equipement,
             i.date_intervention,
             i.description_reparation,
             i.duree_reparation,
             i.pieces_remplacees,
             t.nom AS tech_nom,
             t.prenom AS tech_prenom
      FROM pannes p
      LEFT JOIN equipements e ON p.equipement_id = e.id
      LEFT JOIN interventions i ON i.id = (
        SELECT i2.id FROM interventions i2 WHERE i2.panne_id = p.id ORDER BY i2.id DESC LIMIT 1
      )
      LEFT JOIN users t ON i.technicien_id = t.id
      WHERE p.user_id = ?
        AND p.statut IN ('réparée', 'non réparable')
    `;
    const params = [req.user.id];

    if (priorite) {
      sql += ' AND p.priorite = ?';
      params.push(priorite);
    }

    sql += ' ORDER BY COALESCE(i.date_intervention, p.date_signalement) DESC';

    const [pannes] = await db.query(sql, params);

    return res.render('users/historique', {
      pageTitle: 'Historique de mes réparations',
      pannes,
      filters: { priorite }
    });
  } catch (err) {
    return next(err);
  }
};
