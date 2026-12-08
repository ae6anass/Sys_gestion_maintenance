const Notification = require('../models/Notification');
const { setFlash } = require('../middleware/authMiddleware');

exports.getNotifications = async (req, res) => {
  try {
    const notifications = await Notification.findByUser(req.user.id);
    return res.render('notifications/index', { notifications });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur lors du chargement des notifications');
  }
};

exports.markAsRead = async (req, res) => {
  try {
    await Notification.markAsRead(req.params.id, req.user.id);
    setFlash(res, 'success', 'Notification marquée comme lue.');
    return res.redirect('/notifications');
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur mise à jour notification');
  }
};

exports.markAllAsRead = async (req, res) => {
  try {
    await Notification.markAllAsRead(req.user.id);
    setFlash(res, 'success', 'Toutes les notifications ont été marquées comme lues.');
    return res.redirect('/notifications');
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur mise à jour notifications');
  }
};
