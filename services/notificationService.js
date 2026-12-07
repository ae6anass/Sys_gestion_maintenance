const db = require('../config/db');

/**
 * Service centralisé de notifications in-app (prêt pour la branche historique-notifications).
 */
class NotificationService {
  static async notifyUser(userId, message, conn = null) {
    if (!userId || !message) return null;
    const executor = conn || db;
    const [result] = await executor.query(
      'INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())',
      [userId, message]
    );
    return result.insertId;
  }

  static async notifyAdmins(message, conn = null) {
    if (!message) return [];
    const executor = conn || db;
    const [admins] = await executor.query(
      "SELECT id FROM users WHERE role = 'admin'"
    );
    const ids = [];
    for (const admin of admins) {
      const id = await this.notifyUser(admin.id, message, executor);
      if (id) ids.push(id);
    }
    return ids;
  }

  static async notifyNewPanne({ panneId, equipementNom, numeroEquipement, priorite }, conn = null) {
    const labelPriorite = priorite === 'urgente' ? 'URGENTE ' : '';
    const ref = numeroEquipement ? ` (${numeroEquipement})` : '';
    const msg = `Nouvelle panne ${labelPriorite}signalée (#${panneId}) sur ${equipementNom}${ref}.`;
    return this.notifyAdmins(msg, conn);
  }

  static async notifyAssigned({ technicienId, panneId, equipementNom, numeroEquipement }, conn = null) {
    if (!technicienId) return null;
    const ref = numeroEquipement ? ` (${numeroEquipement})` : '';
    const msg = `Une intervention vous a été assignée pour la panne #${panneId} sur ${equipementNom}${ref}.`;
    return this.notifyUser(technicienId, msg, conn);
  }

  static async notifyCompleted({ demandeurId, panneId, equipementNom, statut }, conn = null) {
    const results = [];
    const adminMsg = `La panne #${panneId} sur ${equipementNom} est passée au statut « ${statut} ».`;
    await this.notifyAdmins(adminMsg, conn);

    if (demandeurId) {
      const userMsg = `Votre signalement #${panneId} concernant ${equipementNom} a été mis à jour : ${statut}.`;
      const id = await this.notifyUser(demandeurId, userMsg, conn);
      if (id) results.push(id);
    }
    return results;
  }
}

module.exports = NotificationService;
