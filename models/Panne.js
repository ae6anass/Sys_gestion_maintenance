const db = require('../config/db');
const NotificationService = require('../services/notificationService');

function mapStatutToEquipementEtat(statut) {
  if (statut === 'réparée') return 'fonctionnel';
  if (statut === 'non réparable') return 'hors service';
  if (statut === 'en cours' || statut === 'en réparation') return 'en maintenance';
  return null;
}

class Panne {
  static async findAll({ search = '', statut = '', priorite = '', equipement_id = '' } = {}) {
    let sql = `
      SELECT p.*,
             e.nom AS equipement_nom, e.numero_equipement, e.type AS equipement_type, e.etat AS equipement_etat,
             u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, u.service AS demandeur_service,
             i.id AS intervention_id, i.technicien_id, i.date_intervention,
             t.nom AS tech_nom, t.prenom AS tech_prenom
      FROM pannes p
      LEFT JOIN equipements e ON p.equipement_id = e.id
      LEFT JOIN users u ON p.user_id = u.id
      LEFT JOIN interventions i ON i.id = (
        SELECT i2.id FROM interventions i2 WHERE i2.panne_id = p.id ORDER BY i2.id DESC LIMIT 1
      )
      LEFT JOIN users t ON i.technicien_id = t.id
      WHERE 1=1
    `;
    const params = [];

    if (search) {
      sql += ' AND (p.description LIKE ? OR e.nom LIKE ? OR e.numero_equipement LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ?)';
      const like = `%${search}%`;
      params.push(like, like, like, like, like);
    }
    if (statut) {
      sql += ' AND p.statut = ?';
      params.push(statut);
    }
    if (priorite) {
      sql += ' AND p.priorite = ?';
      params.push(priorite);
    }
    if (equipement_id) {
      sql += ' AND p.equipement_id = ?';
      params.push(Number(equipement_id));
    }

    sql += `
      ORDER BY
        FIELD(p.statut, 'signalée', 'en cours', 'en réparation', 'réparée', 'non réparable'),
        FIELD(p.priorite, 'urgente', 'moyenne', 'faible'),
        p.date_signalement DESC
    `;

    const [rows] = await db.query(sql, params);
    return rows;
  }

  static async findById(id) {
    const [rows] = await db.query(
      `SELECT p.*, e.nom AS equipement_nom, e.numero_equipement
       FROM pannes p
       LEFT JOIN equipements e ON p.equipement_id = e.id
       WHERE p.id = ?`,
      [id]
    );
    return rows[0] || null;
  }

  static async create({ equipement_id, user_id, description, priorite }) {
    const conn = await db.getConnection();
    try {
      await conn.beginTransaction();

      const [eqRows] = await conn.query(
        'SELECT id, nom, numero_equipement FROM equipements WHERE id = ?',
        [equipement_id]
      );
      if (eqRows.length === 0) {
        throw new Error('Équipement introuvable.');
      }
      const eq = eqRows[0];

      const [result] = await conn.query(
        `INSERT INTO pannes (equipement_id, user_id, description, date_signalement, priorite, statut)
         VALUES (?, ?, ?, NOW(), ?, 'signalée')`,
        [equipement_id, user_id || null, description.trim(), priorite || 'moyenne']
      );

      await NotificationService.notifyNewPanne(
        {
          panneId: result.insertId,
          equipementNom: eq.nom,
          numeroEquipement: eq.numero_equipement,
          priorite: priorite || 'moyenne'
        },
        conn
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

  /**
   * Assigne un technicien à une panne :
   * - Crée ou met à jour l'intervention associée
   * - Passe pannes.statut à 'en cours'
   * - Passe equipements.etat à 'en maintenance'
   * - Envoie une notification au technicien
   */
  static async assignTechnician(panneId, technicienId) {
    const conn = await db.getConnection();
    try {
      await conn.beginTransaction();

      const [panneRows] = await conn.query(
        `SELECT p.*, e.nom AS equipement_nom, e.numero_equipement
         FROM pannes p
         LEFT JOIN equipements e ON p.equipement_id = e.id
         WHERE p.id = ? FOR UPDATE`,
        [panneId]
      );
      if (panneRows.length === 0) {
        throw new Error('Panne introuvable.');
      }
      const panne = panneRows[0];

      const [techRows] = await conn.query(
        "SELECT id FROM users WHERE id = ? AND role = 'technicien'",
        [technicienId]
      );
      if (techRows.length === 0) {
        throw new Error('Technicien invalide.');
      }

      const [existingInterventions] = await conn.query(
        'SELECT id FROM interventions WHERE panne_id = ? ORDER BY id DESC LIMIT 1',
        [panneId]
      );

      let interventionId;
      if (existingInterventions.length > 0) {
        interventionId = existingInterventions[0].id;
        await conn.query(
          'UPDATE interventions SET technicien_id = ? WHERE id = ?',
          [technicienId, interventionId]
        );
      } else {
        const [ins] = await conn.query(
          'INSERT INTO interventions (panne_id, technicien_id, date_intervention) VALUES (?, ?, NOW())',
          [panneId, technicienId]
        );
        interventionId = ins.insertId;
      }

      await conn.query(
        "UPDATE pannes SET statut = 'en cours' WHERE id = ?",
        [panneId]
      );

      if (panne.equipement_id) {
        await conn.query(
          "UPDATE equipements SET etat = 'en maintenance' WHERE id = ?",
          [panne.equipement_id]
        );
      }

      await NotificationService.notifyAssigned(
        {
          technicienId,
          panneId,
          equipementNom: panne.equipement_nom || `Équipement #${panne.equipement_id}`,
          numeroEquipement: panne.numero_equipement
        },
        conn
      );

      await conn.commit();
      return interventionId;
    } catch (err) {
      await conn.rollback();
      throw err;
    } finally {
      conn.release();
    }
  }

  static async updateStatusAndPriority(panneId, { statut, priorite }) {
    const conn = await db.getConnection();
    try {
      await conn.beginTransaction();

      const [rows] = await conn.query(
        `SELECT p.*, e.nom AS equipement_nom
         FROM pannes p
         LEFT JOIN equipements e ON p.equipement_id = e.id
         WHERE p.id = ? FOR UPDATE`,
        [panneId]
      );
      if (rows.length === 0) {
        throw new Error('Panne introuvable.');
      }
      const panne = rows[0];

      await conn.query(
        'UPDATE pannes SET statut = ?, priorite = ? WHERE id = ?',
        [statut, priorite, panneId]
      );

      if (panne.equipement_id) {
        const mappedEtat = mapStatutToEquipementEtat(statut);
        if (mappedEtat) {
          // Si on marque comme réparée, vérifier s'il reste d'autres pannes actives sur cet équipement
          if (mappedEtat === 'fonctionnel') {
            const [[otherActive]] = await conn.query(
              "SELECT COUNT(*) AS cnt FROM pannes WHERE equipement_id = ? AND id <> ? AND statut IN ('en cours', 'en réparation')",
              [panne.equipement_id, panneId]
            );
            if (Number(otherActive.cnt) === 0) {
              await conn.query(
                'UPDATE equipements SET etat = ? WHERE id = ?',
                ['fonctionnel', panne.equipement_id]
              );
            }
          } else {
            await conn.query(
              'UPDATE equipements SET etat = ? WHERE id = ?',
              [mappedEtat, panne.equipement_id]
            );
          }
        }
      }

      if ((statut === 'réparée' || statut === 'non réparable') && statut !== panne.statut) {
        await NotificationService.notifyCompleted(
          {
            demandeurId: panne.user_id,
            panneId,
            equipementNom: panne.equipement_nom || `Équipement #${panne.equipement_id}`,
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
    const [result] = await db.query('DELETE FROM pannes WHERE id = ?', [id]);
    return result.affectedRows > 0;
  }
}

module.exports = Panne;
