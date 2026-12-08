const crypto = require('crypto');
const User = require('../models/User');
const Notification = require('../models/Notification');
const { store } = require('../config/db');

const SESSION_SECRET = process.env.SESSION_SECRET || 'sys_gestion_maintenance_secret_2026';
const SESSION_COOKIE = 'mgm_session';
const FLASH_COOKIE = 'mgm_flash';

function parseCookies(req) {
  const header = req.headers.cookie || '';
  const cookies = {};
  header.split(';').forEach((part) => {
    const idx = part.indexOf('=');
    if (idx === -1) return;
    const key = part.slice(0, idx).trim();
    const val = part.slice(idx + 1).trim();
    if (key) {
      cookies[key] = decodeURIComponent(val);
    }
  });
  return cookies;
}

function signValue(value) {
  const sig = crypto.createHmac('sha256', SESSION_SECRET).update(value).digest('hex');
  return `${value}.${sig}`;
}

function verifyValue(signed) {
  if (!signed || !signed.includes('.')) return null;
  const idx = signed.lastIndexOf('.');
  const value = signed.slice(0, idx);
  const sig = signed.slice(idx + 1);
  const expected = crypto.createHmac('sha256', SESSION_SECRET).update(value).digest('hex');
  const a = Buffer.from(sig);
  const b = Buffer.from(expected);
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return null;
  return value;
}

function setSessionCookie(res, userId) {
  const payload = signValue(String(userId));
  res.cookie(SESSION_COOKIE, payload, {
    httpOnly: true,
    sameSite: 'lax',
    path: '/'
  });
}

function clearSessionCookie(res) {
  res.cookie(SESSION_COOKIE, 'logged_out', {
    httpOnly: true,
    sameSite: 'lax',
    path: '/'
  });
}

function setFlash(res, type, message) {
  const encoded = Buffer.from(JSON.stringify({ type, message }), 'utf8').toString('base64');
  res.cookie(FLASH_COOKIE, encoded, {
    httpOnly: true,
    sameSite: 'lax',
    path: '/',
    maxAge: 30000
  });
}

function readAndClearFlash(req, res) {
  const cookies = parseCookies(req);
  if (!cookies[FLASH_COOKIE]) return null;
  res.clearCookie(FLASH_COOKIE, { path: '/' });
  try {
    return JSON.parse(Buffer.from(cookies[FLASH_COOKIE], 'base64').toString('utf8'));
  } catch {
    return null;
  }
}

function getDefaultDashboardForRole(role) {
  if (role === 'admin') return '/admin/dashboard';
  if (role === 'technicien') return '/technicians/dashboard';
  return '/users/dashboard';
}

async function attachUser(req, res, next) {
  try {
    const cookies = parseCookies(req);
    const raw = cookies[SESSION_COOKIE];
    let user = null;

    if (raw && raw !== 'logged_out') {
      const userId = verifyValue(raw);
      if (userId) {
        user = await User.findById(userId);
      }
    } else if (!raw && process.env.PREVIEW_MODE === '1') {
      // Auto-login as demo Admin on first visit when running preview.js
      user = await User.findById(2);
      if (user) {
        setSessionCookie(res, user.id);
      }
    }

    req.user = user || null;
    res.locals.currentUser = req.user;
    res.locals.currentPath = req.path;
    res.locals.flash = readAndClearFlash(req, res);
    res.locals.unreadCount = req.user ? await Notification.countUnread(req.user.id) : 0;

    // Provide a quick link target for active interventions / equipment history in the sidebar
    const firstIntervention = req.user
      ? store.interventions.find((i) =>
          req.user.role === 'technicien' ? i.technicien_id === req.user.id : true
        ) || store.interventions[0]
      : null;
    res.locals.defaultInterventionId = firstIntervention ? firstIntervention.id : 1;
    res.locals.defaultEquipementId = store.equipements[0] ? store.equipements[0].id : 1;
    res.locals.isPreviewMode = process.env.PREVIEW_MODE === '1';

    next();
  } catch (err) {
    next(err);
  }
}

function isAuthenticated(req, res, next) {
  if (req.user) return next();
  setFlash(res, 'warning', 'Veuillez vous connecter pour accéder à cette page.');
  return res.redirect('/login');
}

function requireRole(...allowedRoles) {
  return (req, res, next) => {
    if (!req.user) {
      setFlash(res, 'warning', 'Veuillez vous connecter pour accéder à cette page.');
      return res.redirect('/login');
    }
    if (allowedRoles.includes(req.user.role) || req.user.role === 'admin') {
      return next();
    }
    setFlash(res, 'danger', 'Accès non autorisé pour votre rôle.');
    return res.redirect(getDefaultDashboardForRole(req.user.role));
  };
}

module.exports = {
  attachUser,
  isAuthenticated,
  requireRole,
  setSessionCookie,
  clearSessionCookie,
  setFlash,
  getDefaultDashboardForRole
};
