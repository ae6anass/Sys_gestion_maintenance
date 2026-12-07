const db = require('../config/db');
const NotificationService = require('../services/notificationService');

class AdminIntervention {
  static async findAll({ technicien_id = '', statut = '', search = '' } = {}) {
    let sql = `
      SELECT i.*,
             p.id AS panne_id, p.description AS panne_description, p.priorite, p.statut, p.date_signalement,
             e.id AS equipement_id, e.nom AS equipement_nom, e.numero_equipement, e.type AS equipement_type,
             t.nom AS tech_nom, t.prenom AS tech_prenom,
             u.nom AS demandeur_nom, u.prenom AS demandeur_prenom
      FROM interventions i
      JOIN pannes p ON i.panne_id = p.id
      LEFT JOIN equipements e ON p.equipement_id = e.id
      LEFT JOIN users t ON i.technicien_id = t.id
      LEFT JOIN users u ON p.user_id = u.id
      WHERE 1=1
    `;
    const params = [];

    if (technicien_id) {
      sql += ' AND i.technicien_id = ?';
      params.push(Number(technicien_id));
    }
    if (statut) {
      sql += ' AND p.statut = ?';
      params.push(statut);
    }
    if (search) {
      sql += ' AND (e.nom LIKE ? OR e.numero_equipement LIKE ? OR p.description LIKE ? OR i.description_reparation LIKE ? OR i.pieces_remplacees LIKE ?)';
      const like = `%${search}%`;
      params.push(like, like, like, like, like);
    }

    sql += `
      ORDER BY
        FIELD(p.statut, 'en cours', 'en réparation', 'signalée', 'réparée', 'non réparable'),
        i.date_intervention DESC,
        i.id DESC
    `;

    const [rows] = await db.query(sql, params);
    return rows;
  }

  static async findById(id) {
    const [rows] = await db.query(
      `SELECT i.*,
              p.id AS panne_id, p.description AS panne_description, p.priorite, p.statut,
              p.date_signalement, p.user_id AS demandeur_id,
              e.id AS equipement_id, e.nom AS equipement_nom, e.numero_equipement,
              t.nom AS tech_nom, t.prenom AS tech_prenom
       FROM interventions i
       JOIN pannes p ON i.panne_id = p.id
       LEFT JOIN equipements e ON p.equipement_id = e.id
       LEFT JOIN users t ON i.technicien_id = t.id
       WHERE i.id = ?`,
      [id]
    );
    return rows[0] || null;
  }

  static async update(id, { technicien_id, date_intervention, description_reparation, duree_reparation, pieces_remplacees, statut }) {
    const conn = await db.getConnection();
    try {
      await conn.beginTransaction();

      const [rows] = await conn.query(
        `SELECT i.*, p.statut AS old_statut, p.equipement_id, p.user_id AS demandeur_id,
                e.nom AS equipement_nom, e.numero_equipement
         FROM interventions i
         JOIN pannes p ON i.panne_id = p.id
         LEFT JOIN equipements e ON p.equipement_id = e.id
         WHERE i.id = ? FOR UPDATE`,
        [id]
      );
      if (rows.length === 0) {
        throw new Error('Intervention introuvable.');
      }
      const existing = rows[0];
      const newTechId = technicien_id ? Number(technicien_id) : null;

      await conn.query(
        `UPDATE interventions
         SET technicien_id = ?,
             date_intervention = ?,
             description_reparation = ?,
             duree_reparation = ?,
             pieces_remplacees = ?
         WHERE id = ?`,
        [
          newTechId,
          date_intervention || existing.date_intervention,
          description_reparation || null,
          duree_reparation || null,
          pieces_remplacees || null,
          id
        ]
      );

      await conn.query('UPDATE pannes SET statut = ? WHERE id = ?', [statut, existing.panne_id]);

      if (existing.equipement_id) {
        if (statut === 'réparée') {
          const [[otherActive]] = await conn.query(
            "SELECT COUNT(*) AS cnt FROM pannes WHERE equipement_id = ? AND id <> ? AND statut IN ('en cours', 'en réparation')",
            [existing.equipement_id, existing.panne_id]
          );
          if (Number(otherActive.cnt) === 0) {
            await conn.query("UPDATE equipements SET etat = 'fonctionnel' WHERE id = ?", [existing.equipement_id]);
          }
        } else if (statut === 'non réparable') {
          await conn.query("UPDATE equipements SET etat = 'hors service' WHERE id = ?", [existing.equipement_id]);
        } else if (statut === 'en cours' || statut === 'en réparation') {
          await conn.query("UPDATE equipements SET etat = 'en maintenance' WHERE id = ?", [existing.equipement_id]);
        }
      }

      if (newTechId && newTechId !== existing.technicien_id) {
        await NotificationService.notifyAssigned(
          {
            technicienId: newTechId,
            panneId: existing.panne_id,
            equipementNom: existing.equipement_nom || `Équipement #${existing.equipement_id}`,
            numeroEquipement: existing.numero_equipement
          },
          conn
        );
      }

      if ((statut === 'réparée' || statut === 'non réparable') && statut !== existing.old_statut) {
        await NotificationService.notifyCompleted(
          {
            demandeurId: existing.demandeur_id,
            panneId: existing.panne_id,
            equipementNom: existing.equipement_nom || `Équipement #${existing.equipement_id}`,
            statut
          },
          conn
        );
      }

      await conn.commit();
    } catch (err) {
      await conn.rollback();
      throw err;
    } finally {
      conn.release();
    }
  }

  static async deleteById(id) {
    const [result] = await db.query('DELETE FROM interventions WHERE id = ?', [id]);
    return result.affectedRows > 0;
  }
}

module.exports = AdminIntervention;
