const Panne = require('../models/Panne');
const Equipement = require('../models/Equipement');
const User = require('../models/User');
const { setFlash } = require('../middleware/authMiddleware');

const ALLOWED_PRIORITES = ['faible', 'moyenne', 'urgente'];
const ALLOWED_STATUTS = ['signalée', 'en cours', 'en réparation', 'réparée', 'non réparable'];

function getSafeAdminRedirect(target, fallback = '/admin/pannes') {
  if (typeof target === 'string' && target.startsWith('/admin/')) {
    return target;
  }
  return fallback;
}

exports.list = async (req, res) => {
  try {
    const filters = {
      search: (req.query.search || '').trim(),
      statut: (req.query.statut || '').trim(),
      priorite: (req.query.priorite || '').trim(),
      equipement_id: (req.query.equipement_id || '').trim()
    };

    const [pannes, equipements, technicians, users] = await Promise.all([
      Panne.findAll(filters),
      Equipement.findSimpleList(),
      User.findTechniciansWithWorkload(),
      User.findAll()
    ]);

    return res.render('admin/pannes/index', {
      pageTitle: 'Supervision des Pannes',
      pannes,
      equipements,
      technicians,
      users,
      filters
    });
  } catch (err) {
    console.error('Erreur liste pannes :', err);
    return res.status(500).render('admin/error', {
      pageTitle: 'Erreur',
      message: 'Erreur lors du chargement des pannes.'
    });
  }
};

exports.create = async (req, res) => {
  const { equipement_id, user_id, description, priorite } = req.body;
  const redirectUrl = getSafeAdminRedirect(req.body.returnTo, '/admin/pannes');

  if (!equipement_id || !description || !description.trim()) {
    setFlash(req, 'danger', "Veuillez sélectionner un équipement et décrire la panne.");
    return res.redirect(redirectUrl);
  }
  if (priorite && !ALLOWED_PRIORITES.includes(priorite)) {
    setFlash(req, 'danger', 'Priorité invalide.');
    return res.redirect(redirectUrl);
  }

  try {
    const reporterId = user_id ? Number(user_id) : (req.user ? req.user.id : null);
    await Panne.create({
      equipement_id: Number(equipement_id),
      user_id: reporterId,
      description,
      priorite: priorite || 'moyenne'
    });
    setFlash(req, 'success', 'Panne enregistrée et notification envoyée.');
    return res.redirect(redirectUrl);
  } catch (err) {
    console.error('Erreur création panne :', err);
    setFlash(req, 'danger', err.message || 'Erreur lors du signalement de la panne.');
    return res.redirect(redirectUrl);
  }
};

exports.assign = async (req, res) => {
  const panneId = Number(req.params.id);
  const technicienId = Number(req.body.technicien_id);
  const redirectUrl = getSafeAdminRedirect(req.body.returnTo, '/admin/pannes');

  if (!technicienId) {
    setFlash(req, 'danger', 'Veuillez sélectionner un technicien.');
    return res.redirect(redirectUrl);
  }

  try {
    await Panne.assignTechnician(panneId, technicienId);
    setFlash(req, 'success', 'Technicien assigné, intervention ouverte et notification envoyée.');
    return res.redirect(redirectUrl);
  } catch (err) {
    console.error('Erreur assignation technicien :', err);
    setFlash(req, 'danger', err.message || "Impossible d'assigner ce technicien.");
    return res.redirect(redirectUrl);
  }
};

exports.updateStatus = async (req, res) => {
  const panneId = Number(req.params.id);
  const { statut, priorite } = req.body;
  const redirectUrl = getSafeAdminRedirect(req.body.returnTo, '/admin/pannes');

  if (!ALLOWED_STATUTS.includes(statut) || !ALLOWED_PRIORITES.includes(priorite)) {
    setFlash(req, 'danger', 'Statut ou priorité invalide.');
    return res.redirect(redirectUrl);
  }

  try {
    await Panne.updateStatusAndPriority(panneId, { statut, priorite });
    setFlash(req, 'success', 'Statut de la panne et état de l’équipement mis à jour.');
    return res.redirect(redirectUrl);
  } catch (err) {
    console.error('Erreur mise à jour panne :', err);
    setFlash(req, 'danger', err.message || 'Erreur lors de la mise à jour de la panne.');
    return res.redirect(redirectUrl);
  }
};

exports.remove = async (req, res) => {
  try {
    const deleted = await Panne.deleteById(req.params.id);
    if (deleted) {
      setFlash(req, 'success', 'Panne supprimée avec succès.');
    } else {
      setFlash(req, 'warning', 'Panne introuvable.');
    }
    return res.redirect('/admin/pannes');
  } catch (err) {
    console.error('Erreur suppression panne :', err);
    setFlash(req, 'danger', 'Erreur lors de la suppression de la panne.');
    return res.redirect('/admin/pannes');
  }
};
