const db = require('../config/db');

class Equipement {
  static async findAll({ search = '', type = '', marque = '', etat = '' } = {}) {
    let sql = `
      SELECT e.*,
             COUNT(p.id) AS total_pannes,
             SUM(CASE WHEN p.statut IN ('signalée', 'en cours', 'en réparation') THEN 1 ELSE 0 END) AS pannes_actives
      FROM equipements e
      LEFT JOIN pannes p ON p.equipement_id = e.id
      WHERE 1=1
    `;
    const params = [];

    if (search) {
      sql += ' AND (e.numero_equipement LIKE ? OR e.nom LIKE ?)';
      const like = `%${search}%`;
      params.push(like, like);
    }
    if (type) {
      sql += ' AND e.type = ?';
      params.push(type);
    }
    if (marque) {
      sql += ' AND e.marque = ?';
      params.push(marque);
    }
    if (etat) {
      sql += ' AND e.etat = ?';
      params.push(etat);
    }

    sql += ' GROUP BY e.id ORDER BY e.created_at DESC, e.id DESC';
    const [rows] = await db.query(sql, params);
    return rows;
  }

  static async findSimpleList() {
    const [rows] = await db.query(
      'SELECT id, numero_equipement, nom, etat FROM equipements ORDER BY nom ASC'
    );
    return rows;
  }

  static async getSummaryCounts() {
    const [[row]] = await db.query(`
      SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN etat = 'fonctionnel' THEN 1 ELSE 0 END) AS fonctionnels,
        SUM(CASE WHEN etat = 'en maintenance' THEN 1 ELSE 0 END) AS en_maintenance,
        SUM(CASE WHEN etat = 'hors service' THEN 1 ELSE 0 END) AS hors_service
      FROM equipements
    `);
    return {
      total: Number(row.total || 0),
      fonctionnels: Number(row.fonctionnels || 0),
      en_maintenance: Number(row.en_maintenance || 0),
      hors_service: Number(row.hors_service || 0)
    };
  }

  static async getFilterOptions() {
    const [types] = await db.query('SELECT DISTINCT type FROM equipements ORDER BY type ASC');
    const [marques] = await db.query('SELECT DISTINCT marque FROM equipements ORDER BY marque ASC');
    return {
      types: types.map((r) => r.type),
      marques: marques.map((r) => r.marque)
    };
  }

  static async findById(id) {
    const [rows] = await db.query('SELECT * FROM equipements WHERE id = ?', [id]);
    return rows[0] || null;
  }

  static async findByNumero(numeroEquipement, excludeId = null) {
    let sql = 'SELECT id FROM equipements WHERE numero_equipement = ?';
    const params = [numeroEquipement.trim()];
    if (excludeId) {
      sql += ' AND id <> ?';
      params.push(excludeId);
    }
    const [rows] = await db.query(sql, params);
    return rows[0] || null;
  }

  static async create({ numero_equipement, nom, type, marque, date_achat, etat }) {
    const [result] = await db.query(
      `INSERT INTO equipements (numero_equipement, nom, type, marque, date_achat, etat, created_at)
       VALUES (?, ?, ?, ?, ?, ?, NOW())`,
      [
        numero_equipement.trim(),
        nom.trim(),
        type.trim(),
        marque.trim(),
        date_achat || null,
        etat || 'fonctionnel'
      ]
    );
    return result.insertId;
  }

  static async update(id, { numero_equipement, nom, type, marque, date_achat, etat }) {
    const [result] = await db.query(
      `UPDATE equipements
       SET numero_equipement = ?, nom = ?, type = ?, marque = ?, date_achat = ?, etat = ?
       WHERE id = ?`,
      [
        numero_equipement.trim(),
        nom.trim(),
        type.trim(),
        marque.trim(),
        date_achat || null,
        etat,
        id
      ]
    );
    return result.affectedRows > 0;
  }

  static async deleteById(id) {
    const [result] = await db.query('DELETE FROM equipements WHERE id = ?', [id]);
    return result.affectedRows > 0;
  }

  static async getWithHistory(id) {
    const equipement = await this.findById(id);
    if (!equipement) return null;

    const [pannes] = await db.query(
      `SELECT p.*,
              u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, u.service AS demandeur_service,
              i.id AS intervention_id, i.date_intervention, i.description_reparation,
              i.duree_reparation, i.pieces_remplacees,
              t.nom AS tech_nom, t.prenom AS tech_prenom
       FROM pannes p
       LEFT JOIN users u ON p.user_id = u.id
       LEFT JOIN interventions i ON i.id = (
         SELECT i2.id FROM interventions i2 WHERE i2.panne_id = p.id ORDER BY i2.id DESC LIMIT 1
       )
       LEFT JOIN users t ON i.technicien_id = t.id
       WHERE p.equipement_id = ?
       ORDER BY p.date_signalement DESC`,
      [id]
    );

    const [interventions] = await db.query(
      `SELECT i.*, p.description AS panne_description, p.priorite, p.statut, p.date_signalement,
              t.nom AS tech_nom, t.prenom AS tech_prenom
       FROM interventions i
       JOIN pannes p ON i.panne_id = p.id
       LEFT JOIN users t ON i.technicien_id = t.id
       WHERE p.equipement_id = ?
       ORDER BY i.date_intervention DESC`,
      [id]
    );

    return { equipement, pannes, interventions };
  }
}

module.exports = Equipement;
