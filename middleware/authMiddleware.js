const db = require('../config/db');
const Notification = require('../models/Notification');

const FALLBACK_DEV_ADMIN = {
  id: 1,
  nom: 'El Amrani',
  prenom: 'Karim',
  email: 'admin@maintenance.ma',
  telephone: '+212 661-102030',
  service: 'Direction SI',
  role: 'admin'
};

/**
 * Attache l'utilisateur connecté (ou le compte admin de démo si DEV_ADMIN_BYPASS=true),
 * les notifications non lues, et les messages flash aux variables locales EJS.
 */
async function attachUser(req, res, next) {
  res.locals.currentPath = req.path;
  res.locals.devBypassActive = false;
  res.locals.unreadCount = 0;
  res.locals.unreadNotifications = [];
  res.locals.flash = req.session && req.session.flash ? req.session.flash : null;
  if (req.session && req.session.flash) {
    delete req.session.flash;
  }

  try {
    let user = null;

    if (req.session && req.session.userId) {
      const [rows] = await db.query(
        'SELECT id, nom, prenom, email, telephone, service, role, created_at FROM users WHERE id = ?',
        [req.session.userId]
      );
      if (rows.length > 0) {
        user = rows[0];
      } else {
        delete req.session.userId;
      }
    } else if (process.env.DEV_ADMIN_BYPASS === 'true') {
      res.locals.devBypassActive = true;
      try {
        const [admins] = await db.query(
          "SELECT id, nom, prenom, email, telephone, service, role, created_at FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1"
        );
        user = admins.length > 0 ? admins[0] : FALLBACK_DEV_ADMIN;
      } catch (_dbErr) {
        user = FALLBACK_DEV_ADMIN;
      }
    }

    req.user = user;
    res.locals.currentUser = user;

    if (user && user.id) {
      try {
        const summary = await Notification.getUnreadSummary(user.id, 5);
        res.locals.unreadCount = summary.unreadCount;
        res.locals.unreadNotifications = summary.unreadNotifications;
      } catch (_notifErr) {
        // Ne pas bloquer le rendu si la table notifications n'est pas encore initialisée
      }
    }

    return next();
  } catch (err) {
    return next(err);
  }
}

function setFlash(req, type, message) {
  if (req.session) {
    req.session.flash = { type, message };
  }
}

function isAuthenticated(req, res, next) {
  if (req.user) {
    return next();
  }
  setFlash(req, 'warning', 'Veuillez vous connecter pour accéder à cette page.');
  return res.redirect('/auth/login');
}

function isAdmin(req, res, next) {
  if (req.user && req.user.role === 'admin') {
    return next();
  }
  if (!req.user) {
    return res.redirect('/auth/login');
  }
  return res.status(403).send('Accès refusé : droits administrateur requis.');
}

function isTechnicien(req, res, next) {
  if (req.user && (req.user.role === 'technicien' || req.user.role === 'admin')) {
    return next();
  }
  if (!req.user) {
    return res.redirect('/auth/login');
  }
  return res.status(403).send('Accès refusé : espace réservé aux techniciens.');
}

function isEmploye(req, res, next) {
  if (req.user && ['employe', 'technicien', 'admin'].includes(req.user.role)) {
    return next();
  }
  if (!req.user) {
    return res.redirect('/auth/login');
  }
  return res.status(403).send('Accès refusé.');
}

module.exports = {
  attachUser,
  setFlash,
  isAuthenticated,
  isAdmin,
  isTechnicien,
  isEmploye
};
