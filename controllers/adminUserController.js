const User = require('../models/User');
const { setFlash } = require('../middleware/authMiddleware');

const ALLOWED_ROLES = ['admin', 'technicien', 'employe'];

exports.list = async (req, res) => {
  try {
    const filters = {
      search: (req.query.search || '').trim(),
      role: (req.query.role || '').trim(),
      service: (req.query.service || '').trim()
    };

    const [users, services] = await Promise.all([
      User.findAll(filters),
      User.findDistinctServices()
    ]);

    const counts = {
      total: users.length,
      admins: users.filter((u) => u.role === 'admin').length,
      techniciens: users.filter((u) => u.role === 'technicien').length,
      employes: users.filter((u) => u.role === 'employe').length
    };

    return res.render('admin/users/index', {
      pageTitle: 'Utilisateurs & Techniciens',
      users,
      services,
      filters,
      counts
    });
  } catch (err) {
    console.error('Erreur liste utilisateurs :', err);
    return res.status(500).render('admin/error', {
      pageTitle: 'Erreur',
      message: 'Erreur lors du chargement des utilisateurs.'
    });
  }
};

exports.create = async (req, res) => {
  const { nom, prenom, email, telephone, service, role, password } = req.body;

  if (!nom || !prenom || !email || !password || !ALLOWED_ROLES.includes(role)) {
    setFlash(req, 'danger', 'Veuillez remplir tous les champs obligatoires.');
    return res.redirect('/admin/users');
  }
  if (password.length < 6) {
    setFlash(req, 'danger', 'Le mot de passe doit contenir au moins 6 caractères.');
    return res.redirect('/admin/users');
  }

  try {
    const existing = await User.findByEmailWithPassword(email.trim().toLowerCase());
    if (existing) {
      setFlash(req, 'danger', `L'adresse e-mail « ${email.trim()} » est déjà utilisée.`);
      return res.redirect('/admin/users');
    }

    await User.create({ nom, prenom, email, telephone, service, role, password });
    setFlash(req, 'success', `Utilisateur ${prenom.trim()} ${nom.trim()} créé avec succès.`);
    return res.redirect('/admin/users');
  } catch (err) {
    console.error('Erreur création utilisateur :', err);
    setFlash(req, 'danger', "Erreur lors de la création de l'utilisateur.");
    return res.redirect('/admin/users');
  }
};

exports.update = async (req, res) => {
  const id = Number(req.params.id);
  const { nom, prenom, email, telephone, service, role, password } = req.body;

  if (!nom || !prenom || !email || !ALLOWED_ROLES.includes(role)) {
    setFlash(req, 'danger', 'Données invalides pour la modification.');
    return res.redirect('/admin/users');
  }
  if (password && password.trim().length > 0 && password.trim().length < 6) {
    setFlash(req, 'danger', 'Le nouveau mot de passe doit contenir au moins 6 caractères.');
    return res.redirect('/admin/users');
  }

  try {
    const existing = await User.findByEmailWithPassword(email.trim().toLowerCase());
    if (existing && existing.id !== id) {
      setFlash(req, 'danger', `L'e-mail « ${email.trim()} » appartient déjà à un autre compte.`);
      return res.redirect('/admin/users');
    }

    const updated = await User.update(id, { nom, prenom, email, telephone, service, role, password });
    if (!updated) {
      setFlash(req, 'warning', 'Utilisateur introuvable.');
    } else {
      setFlash(req, 'success', 'Utilisateur mis à jour avec succès.');
    }
    return res.redirect('/admin/users');
  } catch (err) {
    console.error('Erreur modification utilisateur :', err);
    setFlash(req, 'danger', "Erreur lors de la modification de l'utilisateur.");
    return res.redirect('/admin/users');
  }
};

exports.remove = async (req, res) => {
  const targetId = Number(req.params.id);

  if (req.user && targetId === Number(req.user.id)) {
    setFlash(req, 'danger', 'Vous ne pouvez pas supprimer votre propre compte administrateur.');
    return res.redirect('/admin/users');
  }

  try {
    const deleted = await User.deleteById(targetId);
    if (deleted) {
      setFlash(req, 'success', 'Utilisateur supprimé avec succès.');
    } else {
      setFlash(req, 'warning', 'Utilisateur introuvable.');
    }
    return res.redirect('/admin/users');
  } catch (err) {
    console.error('Erreur suppression utilisateur :', err);
    setFlash(req, 'danger', "Impossible de supprimer cet utilisateur.");
    return res.redirect('/admin/users');
  }
};
