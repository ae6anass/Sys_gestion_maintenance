const AdminIntervention = require('../models/AdminIntervention');
const User = require('../models/User');
const { setFlash } = require('../middleware/authMiddleware');

const ALLOWED_STATUTS = ['signalée', 'en cours', 'en réparation', 'réparée', 'non réparable'];

exports.list = async (req, res) => {
  try {
    const filters = {
      technicien_id: (req.query.technicien_id || '').trim(),
      statut: (req.query.statut || '').trim(),
      search: (req.query.search || '').trim()
    };

    const [interventions, technicians] = await Promise.all([
      AdminIntervention.findAll(filters),
      User.findTechniciansWithWorkload()
    ]);

    return res.render('admin/interventions/index', {
      pageTitle: 'Suivi des Interventions',
      interventions,
      technicians,
      filters
    });
  } catch (err) {
    console.error('Erreur liste interventions :', err);
    return res.status(500).render('admin/error', {
      pageTitle: 'Erreur',
      message: 'Erreur lors du chargement des interventions.'
    });
  }
};

exports.update = async (req, res) => {
  const id = Number(req.params.id);
  const {
    technicien_id,
    date_intervention,
    description_reparation,
    duree_reparation,
    pieces_remplacees,
    statut
  } = req.body;

  if (!ALLOWED_STATUTS.includes(statut)) {
    setFlash(req, 'danger', 'Statut de réparation invalide.');
    return res.redirect('/admin/interventions');
  }

  try {
    await AdminIntervention.update(id, {
      technicien_id,
      date_intervention,
      description_reparation,
      duree_reparation,
      pieces_remplacees,
      statut
    });
    setFlash(req, 'success', `Intervention #${id} mise à jour avec succès.`);
    return res.redirect('/admin/interventions');
  } catch (err) {
    console.error('Erreur mise à jour intervention :', err);
    setFlash(req, 'danger', err.message || "Erreur lors de la mise à jour de l'intervention.");
    return res.redirect('/admin/interventions');
  }
};

exports.remove = async (req, res) => {
  try {
    const deleted = await AdminIntervention.deleteById(req.params.id);
    if (deleted) {
      setFlash(req, 'success', 'Intervention supprimée.');
    } else {
      setFlash(req, 'warning', 'Intervention introuvable.');
    }
    return res.redirect('/admin/interventions');
  } catch (err) {
    console.error('Erreur suppression intervention :', err);
    setFlash(req, 'danger', "Impossible de supprimer l'intervention.");
    return res.redirect('/admin/interventions');
  }
};
