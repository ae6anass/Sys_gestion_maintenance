const Notification = require('../models/Notification');
const { setFlash } = require('../middleware/authMiddleware');

exports.index = async (req, res) => {
  try {
    const onlyUnread = req.query.filtre === 'non-lues';
    const notifications = await Notification.getByUser(req.user.id, { onlyUnread, limit: 150 });

    return res.render('admin/notifications/index', {
      pageTitle: 'Centre de Notifications',
      notifications,
      onlyUnread
    });
  } catch (err) {
    console.error('Erreur notifications :', err);
    return res.status(500).render('admin/error', {
      pageTitle: 'Erreur',
      message: 'Erreur lors du chargement des notifications.'
    });
  }
};

exports.markRead = async (req, res) => {
  try {
    await Notification.markAsRead(Number(req.params.id), req.user.id);
    if (req.headers.accept && req.headers.accept.includes('application/json')) {
      return res.json({ ok: true });
    }
    const back = req.body.returnTo && req.body.returnTo.startsWith('/admin/') ? req.body.returnTo : '/admin/notifications';
    return res.redirect(back);
  } catch (err) {
    console.error('Erreur markRead :', err);
    setFlash(req, 'danger', 'Erreur lors de la mise à jour de la notification.');
    return res.redirect('/admin/notifications');
  }
};

exports.markAllRead = async (req, res) => {
  try {
    const count = await Notification.markAllAsRead(req.user.id);
    setFlash(req, 'success', `${count} notification(s) marquée(s) comme lue(s).`);
    const back = req.body.returnTo && req.body.returnTo.startsWith('/admin/') ? req.body.returnTo : '/admin/notifications';
    return res.redirect(back);
  } catch (err) {
    console.error('Erreur markAllRead :', err);
    setFlash(req, 'danger', 'Erreur lors de la mise à jour des notifications.');
    return res.redirect('/admin/notifications');
  }
};

exports.remove = async (req, res) => {
  try {
    await Notification.deleteById(Number(req.params.id), req.user.id);
    setFlash(req, 'success', 'Notification supprimée.');
    return res.redirect('/admin/notifications');
  } catch (err) {
    console.error('Erreur suppression notification :', err);
    setFlash(req, 'danger', 'Erreur lors de la suppression.');
    return res.redirect('/admin/notifications');
  }
};
