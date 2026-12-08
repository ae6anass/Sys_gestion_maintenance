const Panne = require('../models/Panne');
const Equipement = require('../models/Equipement');
const notificationService = require('../services/notificationService');
const { setFlash } = require('../middleware/authMiddleware');

exports.getDashboard = async (req, res) => {
  try {
    const myPannes = await Panne.findAll({ user_id: req.user.id });
    const stats = {
      total: myPannes.length,
      enAttente: myPannes.filter((p) => p.statut === 'signalée').length,
      enCours: myPannes.filter((p) => ['en cours', 'en réparation'].includes(p.statut)).length,
      terminees: myPannes.filter((p) => ['réparée', 'non réparable'].includes(p.statut)).length
    };
    const activePannes = myPannes.filter((p) => !['réparée', 'non réparable'].includes(p.statut));

    return res.render('users/dashboard', { activePannes, stats });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur chargement tableau de bord employé');
  }
};

exports.getReportForm = async (req, res) => {
  try {
    const equipements = await Equipement.findAll();
    return res.render('users/reportForm', { equipements, error: null });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur chargement formulaire de panne');
  }
};

exports.createPanne = async (req, res) => {
  try {
    const { equipement_id, description, priorite } = req.body;
    if (!equipement_id || !description || !description.trim()) {
      const equipements = await Equipement.findAll();
      return res.status(400).render('users/reportForm', {
        equipements,
        error: 'Veuillez sélectionner un équipement et décrire le problème.'
      });
    }

    const panne = await Panne.create({
      equipement_id,
      user_id: req.user.id,
      description,
      priorite: priorite || 'moyenne'
    });

    await notificationService.notifyNewPanne(panne);
    setFlash(res, 'success', 'Panne signalée avec succès. Les techniciens ont été notifiés.');
    return res.redirect('/users/pannes');
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur lors de la déclaration de la panne');
  }
};

exports.getPannesList = async (req, res) => {
  try {
    const { priorite = '', statut = '' } = req.query;
    const pannes = await Panne.findAll({
      user_id: req.user.id,
      priorite,
      statut
    });
    return res.render('users/pannesList', {
      pannes,
      filters: { priorite, statut }
    });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur chargement des demandes');
  }
};

exports.getPanneDetail = async (req, res) => {
  try {
    const panne = await Panne.findById(req.params.id);
    if (!panne) return res.status(404).send('Panne introuvable');
    return res.render('users/panneDetail', { panne });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur chargement détail de la panne');
  }
};

exports.getHistorique = async (req, res) => {
  try {
    const pannes = await Panne.findAll({
      user_id: req.user.id,
      onlyClosed: true
    });
    return res.render('users/historique', { pannes });
  } catch (err) {
    console.error(err);
    return res.status(500).send("Erreur chargement de l'historique personnel");
  }
};
