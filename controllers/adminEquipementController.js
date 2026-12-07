const Equipement = require('../models/Equipement');
const { setFlash } = require('../middleware/authMiddleware');

const ALLOWED_ETATS = ['fonctionnel', 'en maintenance', 'hors service'];

exports.list = async (req, res) => {
  try {
    const filters = {
      search: (req.query.search || '').trim(),
      type: (req.query.type || '').trim(),
      marque: (req.query.marque || '').trim(),
      etat: (req.query.etat || '').trim()
    };

    const [equipements, summary, options] = await Promise.all([
      Equipement.findAll(filters),
      Equipement.getSummaryCounts(),
      Equipement.getFilterOptions()
    ]);

    return res.render('admin/equipements/index', {
      pageTitle: 'Gestion des Équipements',
      equipements,
      summary,
      options,
      filters
    });
  } catch (err) {
    console.error('Erreur liste équipements :', err);
    return res.status(500).render('admin/error', {
      pageTitle: 'Erreur',
      message: 'Erreur lors du chargement des équipements.'
    });
  }
};

exports.detail = async (req, res) => {
  try {
    const data = await Equipement.getWithHistory(req.params.id);
    if (!data) {
      setFlash(req, 'danger', 'Équipement introuvable.');
      return res.redirect('/admin/equipements');
    }

    return res.render('admin/equipements/detail', {
      pageTitle: `Équipement ${data.equipement.numero_equipement}`,
      ...data
    });
  } catch (err) {
    console.error('Erreur détail équipement :', err);
    return res.status(500).render('admin/error', {
      pageTitle: 'Erreur',
      message: "Erreur lors du chargement de la fiche équipement."
    });
  }
};

exports.create = async (req, res) => {
  const { numero_equipement, nom, type, marque, date_achat, etat } = req.body;

  if (!numero_equipement || !nom || !type || !marque) {
    setFlash(req, 'danger', 'Veuillez remplir tous les champs obligatoires.');
    return res.redirect('/admin/equipements');
  }
  if (etat && !ALLOWED_ETATS.includes(etat)) {
    setFlash(req, 'danger', "État d'équipement invalide.");
    return res.redirect('/admin/equipements');
  }

  try {
    const existing = await Equipement.findByNumero(numero_equipement);
    if (existing) {
      setFlash(req, 'danger', `Le numéro d'équipement « ${numero_equipement.trim()} » existe déjà.`);
      return res.redirect('/admin/equipements');
    }

    await Equipement.create({ numero_equipement, nom, type, marque, date_achat, etat });
    setFlash(req, 'success', `Équipement « ${nom.trim()} » ajouté avec succès.`);
    return res.redirect('/admin/equipements');
  } catch (err) {
    console.error('Erreur création équipement :', err);
    setFlash(req, 'danger', "Erreur lors de l'ajout de l'équipement.");
    return res.redirect('/admin/equipements');
  }
};

exports.update = async (req, res) => {
  const id = req.params.id;
  const { numero_equipement, nom, type, marque, date_achat, etat } = req.body;

  if (!numero_equipement || !nom || !type || !marque || !ALLOWED_ETATS.includes(etat)) {
    setFlash(req, 'danger', 'Données invalides pour la mise à jour de l’équipement.');
    return res.redirect('/admin/equipements');
  }

  try {
    const existing = await Equipement.findByNumero(numero_equipement, id);
    if (existing) {
      setFlash(req, 'danger', `Le numéro « ${numero_equipement.trim()} » est déjà utilisé par un autre équipement.`);
      return res.redirect('/admin/equipements');
    }

    const updated = await Equipement.update(id, { numero_equipement, nom, type, marque, date_achat, etat });
    if (!updated) {
      setFlash(req, 'warning', 'Équipement introuvable.');
    } else {
      setFlash(req, 'success', 'Équipement mis à jour avec succès.');
    }
    return res.redirect('/admin/equipements');
  } catch (err) {
    console.error('Erreur mise à jour équipement :', err);
    setFlash(req, 'danger', "Erreur lors de la mise à jour de l'équipement.");
    return res.redirect('/admin/equipements');
  }
};

exports.remove = async (req, res) => {
  try {
    const deleted = await Equipement.deleteById(req.params.id);
    if (deleted) {
      setFlash(req, 'success', 'Équipement supprimé avec succès.');
    } else {
      setFlash(req, 'warning', 'Équipement introuvable.');
    }
    return res.redirect('/admin/equipements');
  } catch (err) {
    console.error('Erreur suppression équipement :', err);
    setFlash(req, 'danger', "Impossible de supprimer l'équipement.");
    return res.redirect('/admin/equipements');
  }
};
