const db = require('../config/db');

class Notification {
  static async getByUser(userId, { onlyUnread = false, limit = 100 } = {}) {
    let sql = 'SELECT * FROM notifications WHERE user_id = ?';
    const params = [userId];
    if (onlyUnread) {
      sql += ' AND is_read = 0';
    }
    sql += ' ORDER BY created_at DESC, id DESC LIMIT ?';
    params.push(Number(limit));
    const [rows] = await db.query(sql, params);
    return rows;
  }

  static async getUnreadSummary(userId, limit = 5) {
    const [[countRow]] = await db.query(
      'SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0',
      [userId]
    );
    const [items] = await db.query(
      'SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC, id DESC LIMIT ?',
      [userId, Number(limit)]
    );
    return {
      unreadCount: countRow ? Number(countRow.total) : 0,
      unreadNotifications: items
    };
  }

  static async markAsRead(notificationId, userId) {
    const [result] = await db.query(
      'UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?',
      [notificationId, userId]
    );
    return result.affectedRows > 0;
  }

  static async markAllAsRead(userId) {
    const [result] = await db.query(
      'UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0',
      [userId]
    );
    return result.affectedRows;
  }

  static async deleteById(notificationId, userId) {
    const [result] = await db.query(
      'DELETE FROM notifications WHERE id = ? AND user_id = ?',
      [notificationId, userId]
    );
    return result.affectedRows > 0;
  }
}

module.exports = Notification;
