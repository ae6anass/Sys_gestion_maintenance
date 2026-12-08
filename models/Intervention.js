const db = require('../config/db');

class Intervention {
  // Get all breakdowns available ('signalée') + interventions assigned to this technician
  static async getTechnicianWorkspace(technicienId) {
    const [unassignedPannes] = await db.query(
      `SELECT p.*, e.nom AS equipement_nom, e.numero_equipement, e.type AS equipement_type,
              u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, u.service
       FROM pannes p
       LEFT JOIN equipements e ON p.equipement_id = e.id
       LEFT JOIN users u ON p.user_id = u.id
       WHERE p.statut = 'signalée'
       ORDER BY FIELD(p.priorite, 'urgente', 'moyenne', 'faible'), p.date_signalement ASC`
    );

    const [myInterventions] = await db.query(
      `SELECT i.*, p.description AS panne_description, p.priorite, p.statut, p.date_signalement,
              e.id AS equipement_id, e.nom AS equipement_nom, e.numero_equipement
       FROM interventions i
       JOIN pannes p ON i.panne_id = p.id
       LEFT JOIN equipements e ON p.equipement_id = e.id
       WHERE i.technicien_id = ?
       ORDER BY FIELD(p.statut, 'en cours', 'en réparation', 'réparée', 'non réparable'), i.date_intervention DESC`,
      [technicienId]
    );

    return { unassignedPannes, myInterventions };
  }

  // Accept a breakdown: create Intervention and set panne.statut = 'en cours'
  static async acceptPanne(panneId, technicienId) {
    const conn = await db.getConnection();
    try {
      await conn.beginTransaction();

      const [result] = await conn.query(
        `INSERT INTO interventions (panne_id, technicien_id, date_intervention)
         VALUES (?, ?, NOW())`,
        [panneId, technicienId]
      );

      await conn.query(
        `UPDATE pannes SET statut = 'en cours' WHERE id = ?`,
        [panneId]
      );

      await conn.commit();
      return result.insertId;
    } catch (err) {
      await conn.rollback();
      throw err;
    } finally {
      conn.release();
    }
  }

  // Get single intervention details
  static async getById(interventionId) {
    const [rows] = await db.query(
      `SELECT i.*, p.id AS panne_id, p.description AS panne_description, p.priorite, p.statut,
              p.date_signalement, p.user_id AS demandeur_id,
              e.id AS equipement_id, e.nom AS equipement_nom, e.numero_equipement, e.type AS equipement_type,
              u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, u.email AS demandeur_email
       FROM interventions i
       JOIN pannes p ON i.panne_id = p.id
       LEFT JOIN equipements e ON p.equipement_id = e.id
       LEFT JOIN users u ON p.user_id = u.id
       WHERE i.id = ?`,
      [interventionId]
    );
    return rows[0];
  }

  // Update repair report & status (and equipment state if closed)
  static async updateReport(interventionId, data) {
    const {
      date_intervention,
      description_reparation,
      duree_reparation,
      pieces_remplacees,
      statut,
      panne_id,
      equipement_id
    } = data;

    const conn = await db.getConnection();
    try {
      await conn.beginTransaction();

      await conn.query(
        `UPDATE interventions
         SET date_intervention = ?,
             description_reparation = ?,
             duree_reparation = ?,
             pieces_remplacees = ?
         WHERE id = ?`,
        [date_intervention, description_reparation, duree_reparation, pieces_remplacees, interventionId]
      );

      await conn.query(
        `UPDATE pannes SET statut = ? WHERE id = ?`,
        [statut, panne_id]
      );

      if (equipement_id) {
        if (statut === 'réparée') {
          await conn.query(`UPDATE equipements SET etat = 'fonctionnel' WHERE id = ?`, [equipement_id]);
        } else if (statut === 'non réparable') {
          await conn.query(`UPDATE equipements SET etat = 'hors service' WHERE id = ?`, [equipement_id]);
        } else {
          await conn.query(`UPDATE equipements SET etat = 'en maintenance' WHERE id = ?`, [equipement_id]);
        }
      }

      await conn.commit();
    } catch (err) {
      await conn.rollback();
      throw err;
    } finally {
      conn.release();
    }
  }

  // Technical history for a specific equipment
  static async getEquipmentHistory(equipementId) {
    const [equipementRows] = await db.query(
      `SELECT * FROM equipements WHERE id = ?`,
      [equipementId]
    );

    const [history] = await db.query(
      `SELECT i.*, p.description AS panne_description, p.date_signalement, p.priorite, p.statut,
              u.nom AS tech_nom, u.prenom AS tech_prenom
       FROM interventions i
       JOIN pannes p ON i.panne_id = p.id
       LEFT JOIN users u ON i.technicien_id = u.id
       WHERE p.equipement_id = ?
       ORDER BY i.date_intervention DESC`,
      [equipementId]
    );

    return { equipement: equipementRows[0], history };
  }
}

module.exports = Intervention;