const bcrypt = require('bcryptjs');
const User = require('../models/User');
const { setFlash } = require('../middleware/authMiddleware');

exports.getLogin = (req, res) => {
  if (req.session && req.session.userId && req.user && req.user.role === 'admin') {
    return res.redirect('/admin/dashboard');
  }
  return res.render('auth/login', {
    error: null,
    email: ''
  });
};

exports.postLogin = async (req, res) => {
  const email = (req.body.email || '').trim().toLowerCase();
  const password = req.body.password || '';

  if (!email || !password) {
    return res.status(400).render('auth/login', {
      error: 'Veuillez saisir votre adresse e-mail et votre mot de passe.',
      email
    });
  }

  try {
    const user = await User.findByEmailWithPassword(email);
    if (!user) {
      return res.status(401).render('auth/login', {
        error: 'Identifiants invalides.',
        email
      });
    }

    const valid = await bcrypt.compare(password, user.password);
    if (!valid) {
      return res.status(401).render('auth/login', {
        error: 'Identifiants invalides.',
        email
      });
    }

    req.session.userId = user.id;
    setFlash(req, 'success', `Bienvenue, ${user.prenom} ${user.nom}.`);

    if (user.role === 'admin') {
      return res.redirect('/admin/dashboard');
    }
    if (user.role === 'technicien') {
      return res.redirect('/technicians/dashboard');
    }
    return res.redirect('/auth/login');
  } catch (err) {
    console.error('Erreur connexion :', err);
    return res.status(500).render('auth/login', {
      error: 'Erreur serveur lors de la connexion. Vérifiez la base de données.',
      email
    });
  }
};

exports.logout = (req, res) => {
  if (!req.session) {
    return res.redirect('/auth/login');
  }
  req.session.destroy(() => {
    res.clearCookie('connect.sid');
    return res.redirect('/auth/login');
  });
};
