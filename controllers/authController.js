const User = require('../models/User');
const {
  setSessionCookie,
  clearSessionCookie,
  setFlash,
  getDefaultDashboardForRole
} = require('../middleware/authMiddleware');

exports.getLogin = (req, res) => {
  if (req.user) {
    return res.redirect(getDefaultDashboardForRole(req.user.role));
  }
  return res.render('auth/login', { error: null, email: '' });
};

exports.postLogin = async (req, res) => {
  try {
    const { email, password } = req.body;
    const user = await User.findByEmail(email);

    if (!user || !User.verifyPassword(password, user.mot_de_passe)) {
      return res.status(401).render('auth/login', {
        error: 'Email ou mot de passe incorrect.',
        email: email || ''
      });
    }

    setSessionCookie(res, user.id);
    setFlash(res, 'success', `Bienvenue ${user.prenom} ${user.nom} !`);
    return res.redirect(getDefaultDashboardForRole(user.role));
  } catch (err) {
    console.error(err);
    return res.status(500).render('auth/login', {
      error: 'Erreur lors de la connexion.',
      email: ''
    });
  }
};

exports.getRegister = (req, res) => {
  if (req.user) {
    return res.redirect(getDefaultDashboardForRole(req.user.role));
  }
  return res.render('auth/register', { error: null, form: {} });
};

exports.postRegister = async (req, res) => {
  try {
    const { nom, prenom, telephone, service, email, password } = req.body;
    if (!nom || !prenom || !email || !password) {
      return res.status(400).render('auth/register', {
        error: 'Veuillez remplir tous les champs obligatoires.',
        form: req.body
      });
    }

    const user = await User.create({
      nom,
      prenom,
      telephone,
      service,
      email,
      password,
      role: 'employe'
    });

    setSessionCookie(res, user.id);
    setFlash(res, 'success', 'Compte créé avec succès !');
    return res.redirect(getDefaultDashboardForRole(user.role));
  } catch (err) {
    const message =
      err.code === 'DUPLICATE_EMAIL'
        ? 'Cet email possède déjà un compte.'
        : 'Erreur lors de la création du compte.';
    return res.status(400).render('auth/register', {
      error: message,
      form: req.body
    });
  }
};

exports.logout = (req, res) => {
  clearSessionCookie(res);
  setFlash(res, 'info', 'Vous avez été déconnecté.');
  return res.redirect('/login');
};

exports.getProfile = (req, res) => {
  return res.render('profile/edit', { user: req.user, error: null });
};

exports.postProfile = async (req, res) => {
  try {
    const { nom, prenom, telephone, service, email, password } = req.body;
    await User.updateProfile(req.user.id, {
      nom,
      prenom,
      telephone,
      service,
      email,
      password
    });
    setFlash(res, 'success', 'Profil mis à jour avec succès.');
    return res.redirect('/profile');
  } catch (err) {
    const message =
      err.code === 'DUPLICATE_EMAIL'
        ? 'Cet email est déjà utilisé par un autre compte.'
        : 'Erreur lors de la mise à jour du profil.';
    return res.status(400).render('profile/edit', {
      user: { ...req.user, ...req.body },
      error: message
    });
  }
};

exports.switchDemoRole = async (req, res) => {
  const { role } = req.body;
  const demoMap = {
    admin: 2,
    technicien: 1,
    employe: 3
  };
  const targetId = demoMap[role];
  if (!targetId) {
    return res.redirect('/login');
  }
  const user = await User.findById(targetId);
  if (!user) {
    return res.redirect('/login');
  }
  setSessionCookie(res, user.id);
  setFlash(res, 'info', `Vue basculée sur ${user.prenom} ${user.nom} (${user.role}).`);
  return res.redirect(getDefaultDashboardForRole(user.role));
};
