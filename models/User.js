const bcrypt = require('bcryptjs');
const db = require('../config/db');

class User {
  static async findAll({ search = '', role = '', service = '' } = {}) {
    let sql = `
      SELECT u.id, u.nom, u.prenom, u.email, u.telephone, u.service, u.role, u.created_at,
             COUNT(CASE WHEN p.statut IN ('en cours', 'en réparation') THEN 1 END) AS active_interventions,
             COUNT(CASE WHEN p.statut = 'réparée' THEN 1 END) AS completed_interventions
      FROM users u
      LEFT JOIN interventions i ON i.technicien_id = u.id
      LEFT JOIN pannes p ON p.id = i.panne_id
      WHERE 1=1
    `;
    const params = [];

    if (search) {
      sql += ' AND (u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ? OR u.service LIKE ?)';
      const like = `%${search}%`;
      params.push(like, like, like, like);
    }
    if (role) {
      sql += ' AND u.role = ?';
      params.push(role);
    }
    if (service) {
      sql += ' AND u.service = ?';
      params.push(service);
    }

    sql += ' GROUP BY u.id ORDER BY FIELD(u.role, "admin", "technicien", "employe"), u.nom ASC, u.prenom ASC';
    const [rows] = await db.query(sql, params);
    return rows;
  }

  static async findTechniciansWithWorkload() {
    const [rows] = await db.query(`
      SELECT u.id, u.nom, u.prenom, u.email, u.service,
             COUNT(CASE WHEN p.statut IN ('en cours', 'en réparation') THEN 1 END) AS active_interventions
      FROM users u
      LEFT JOIN interventions i ON i.technicien_id = u.id
      LEFT JOIN pannes p ON p.id = i.panne_id
      WHERE u.role = 'technicien'
      GROUP BY u.id
      ORDER BY active_interventions ASC, u.nom ASC
    `);
    return rows;
  }

  static async findDistinctServices() {
    const [rows] = await db.query(
      "SELECT DISTINCT service FROM users WHERE service IS NOT NULL AND service <> '' ORDER BY service ASC"
    );
    return rows.map((r) => r.service);
  }

  static async findById(id) {
    const [rows] = await db.query(
      'SELECT id, nom, prenom, email, telephone, service, role, created_at FROM users WHERE id = ?',
      [id]
    );
    return rows[0] || null;
  }

  static async findByEmailWithPassword(email) {
    const [rows] = await db.query(
      'SELECT * FROM users WHERE email = ? LIMIT 1',
      [email]
    );
    return rows[0] || null;
  }

  static async findByIdWithPassword(id) {
    const [rows] = await db.query(
      'SELECT * FROM users WHERE id = ? LIMIT 1',
      [id]
    );
    return rows[0] || null;
  }

  static async create({ nom, prenom, email, telephone, service, role, password }) {
    const hashed = await bcrypt.hash(password, 10);
    const [result] = await db.query(
      `INSERT INTO users (nom, prenom, email, telephone, service, role, password, created_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, NOW())`,
      [nom.trim(), prenom.trim(), email.trim().toLowerCase(), telephone || null, service || null, role || 'employe', hashed]
    );
    return result.insertId;
  }

  static async update(id, { nom, prenom, email, telephone, service, role, password }) {
    const fields = ['nom = ?', 'prenom = ?', 'email = ?', 'telephone = ?', 'service = ?', 'role = ?'];
    const params = [
      nom.trim(),
      prenom.trim(),
      email.trim().toLowerCase(),
      telephone || null,
      service || null,
      role
    ];

    if (password && password.trim().length > 0) {
      const hashed = await bcrypt.hash(password, 10);
      fields.push('password = ?');
      params.push(hashed);
    }

    params.push(id);
    const [result] = await db.query(
      `UPDATE users SET ${fields.join(', ')} WHERE id = ?`,
      params
    );
    return result.affectedRows > 0;
  }

  static async updateProfile(id, { nom, prenom, email, telephone, service, newPassword }) {
    const fields = ['nom = ?', 'prenom = ?', 'email = ?', 'telephone = ?', 'service = ?'];
    const params = [
      nom.trim(),
      prenom.trim(),
      email.trim().toLowerCase(),
      telephone || null,
      service || null
    ];

    if (newPassword && newPassword.trim().length > 0) {
      const hashed = await bcrypt.hash(newPassword, 10);
      fields.push('password = ?');
      params.push(hashed);
    }

    params.push(id);
    const [result] = await db.query(
      `UPDATE users SET ${fields.join(', ')} WHERE id = ?`,
      params
    );
    return result.affectedRows > 0;
  }

  static async deleteById(id) {
    const [result] = await db.query('DELETE FROM users WHERE id = ?', [id]);
    return result.affectedRows > 0;
  }
}

module.exports = User;
