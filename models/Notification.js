const { store, nextId } = require('../config/db');

class Notification {
  static async findByUser(userId) {
    return store.notifications
      .filter((n) => n.user_id === Number(userId))
      .sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
  }

  static async countUnread(userId) {
    return store.notifications.filter((n) => n.user_id === Number(userId) && !n.lu).length;
  }

  static async create({ user_id, titre, message, type = 'nouvelle_panne' }) {
    const notif = {
      id: nextId('notifications'),
      user_id: Number(user_id),
      titre,
      message,
      type,
      lu: false,
      created_at: new Date()
    };
    store.notifications.push(notif);
    return notif;
  }

  static async markAsRead(id, userId) {
    const notif = store.notifications.find(
      (n) => n.id === Number(id) && n.user_id === Number(userId)
    );
    if (!notif) return false;
    notif.lu = true;
    return true;
  }

  static async markAllAsRead(userId) {
    store.notifications.forEach((n) => {
      if (n.user_id === Number(userId)) n.lu = true;
    });
    return true;
  }
}

module.exports = Notification;
