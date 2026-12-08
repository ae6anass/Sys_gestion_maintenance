const Intervention = require('../models/Intervention');
const Panne = require('../models/Panne');
const notificationService = require('../services/notificationService');
const { setFlash } = require('../middleware/authMiddleware');

const getTechId = (req) => (req.user && req.user.id ? req.user.id : 1);

exports.getDashboard = async (req, res) => {
  try {
    const techId = getTechId(req);
    const { unassignedPannes, myInterventions } = await Intervention.getTechnicianWorkspace(techId);

    const stats = {
      disponibles: unassignedPannes.length,
      urgentes: unassignedPannes.filter((p) => p.priorite === 'urgente').length,
      enCours: myInterventions.filter((i) => ['en cours', 'en réparation'].includes(i.statut)).length,
      terminees: myInterventions.filter((i) => i.statut === 'réparée').length
    };

    return res.render('technicians/dashboard', { unassignedPannes, myInterventions, stats });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur chargement tableau de bord technicien');
  }
};

exports.getPannesList = async (req, res) => {
  try {
    const techId = getTechId(req);
    const { priorite, statut } = req.query;
    let { unassignedPannes, myInterventions } = await Intervention.getTechnicianWorkspace(techId);

    if (priorite) {
      unassignedPannes = unassignedPannes.filter((p) => p.priorite === priorite);
      myInterventions = myInterventions.filter((i) => i.priorite === priorite);
    }
    if (statut) {
      unassignedPannes = unassignedPannes.filter((p) => p.statut === statut);
      myInterventions = myInterventions.filter((i) => i.statut === statut);
    }

    return res.render('technicians/pannesList', {
      unassignedPannes,
      myInterventions,
      filters: { priorite: priorite || '', statut: statut || '' }
    });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur chargement de la liste des pannes');
  }
};

exports.acceptPanne = async (req, res) => {
  try {
    const techId = getTechId(req);
    const panneId = req.params.id;
    const panne = await Panne.findById(panneId);
    const interventionId = await Intervention.acceptPanne(panneId, techId);

    if (panne) {
      await notificationService.notifyAssigned(panne, techId);
    }
    setFlash(res, 'success', 'Intervention acceptée. Vous pouvez compléter le rapport technique.');
    return res.redirect(`/technicians/interventions/${interventionId}`);
  } catch (err) {
    console.error(err);
    return res.status(500).send("Erreur lors de l'acceptation de l'intervention");
  }
};

exports.getInterventionForm = async (req, res) => {
  try {
    const intervention = await Intervention.getById(req.params.id);
    if (!intervention) return res.status(404).send('Intervention introuvable');

    return res.render('technicians/interventionForm', { intervention });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur chargement de la fiche intervention');
  }
};

exports.updateIntervention = async (req, res) => {
  try {
    const interventionId = req.params.id;
    const {
      date_intervention,
      description_reparation,
      duree_reparation,
      pieces_remplacees,
      statut,
      panne_id,
      equipement_id
    } = req.body;

    const updated = await Intervention.updateReport(interventionId, {
      date_intervention,
      description_reparation,
      duree_reparation,
      pieces_remplacees,
      statut,
      panne_id,
      equipement_id
    });

    if (['réparée', 'non réparable'].includes(statut)) {
      await notificationService.notifyCompleted(updated, statut);
    }

    setFlash(res, 'success', `Intervention mise à jour (statut : ${statut}).`);
    return res.redirect('/technicians/dashboard');
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur mise à jour de la réparation');
  }
};

exports.getEquipmentHistory = async (req, res) => {
  try {
    const { equipement, history } = await Intervention.getEquipmentHistory(req.params.id);
    return res.render('technicians/equipementHistory', { equipement, history });
  } catch (err) {
    console.error(err);
    return res.status(500).send("Erreur chargement de l'historique technique");
  }
};
