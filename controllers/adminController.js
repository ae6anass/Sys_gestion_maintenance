const Equipement = require('../models/Equipement');
const User = require('../models/User');
const Panne = require('../models/Panne');
const Intervention = require('../models/Intervention');
const notificationService = require('../services/notificationService');
const { setFlash } = require('../middleware/authMiddleware');

function parseDurationToMinutes(text) {
  if (!text) return 0;
  const s = String(text).toLowerCase().trim();
  const hm = s.match(/^(\d+)\s*h\s*(\d+)?/);
  if (hm) {
    return parseInt(hm[1], 10) * 60 + (hm[2] ? parseInt(hm[2], 10) : 0);
  }
  const mins = s.match(/^(\d+)\s*(min|m)/);
  if (mins) return parseInt(mins[1], 10);
  const num = parseFloat(s);
  return Number.isFinite(num) ? Math.round(num * 60) : 0;
}

exports.getDashboard = async (req, res) => {
  try {
    const [equipements, pannes, history, users] = await Promise.all([
      Equipement.findAll(),
      Panne.findAll(),
      Intervention.getAllHistory(),
      User.findAll()
    ]);

    const completedDurations = history
      .filter((h) => ['réparée', 'non réparable'].includes(h.statut))
      .map((h) => parseDurationToMinutes(h.duree_reparation))
      .filter((m) => m > 0);

    const avgMinutes = completedDurations.length
      ? Math.round(completedDurations.reduce((a, b) => a + b, 0) / completedDurations.length)
      : 0;
    const avgDurationLabel = avgMinutes
      ? `${Math.floor(avgMinutes / 60)}h${String(avgMinutes % 60).padStart(2, '0')}`
      : '—';

    const stats = {
      totalEquipements: equipements.length,
      pannesActives: pannes.filter((p) => !['réparée', 'non réparable'].includes(p.statut)).length,
      reparationsTerminees: pannes.filter((p) => p.statut === 'réparée').length,
      avgDurationLabel,
      totalUsers: users.length
    };

    // Breakdown frequency by equipment type
    const typeCounts = {};
    pannes.forEach((p) => {
      const t = p.equipement_type || 'autre';
      typeCounts[t] = (typeCounts[t] || 0) + 1;
    });
    const byType = Object.entries(typeCounts)
      .map(([type, count]) => ({ type, count }))
      .sort((a, b) => b.count - a.count);

    // Breakdown frequency by month
    const monthCounts = {};
    pannes.forEach((p) => {
      const d = new Date(p.date_signalement);
      const key = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
      const label = d.toLocaleDateString('fr-FR', { month: 'short', year: 'numeric' });
      if (!monthCounts[key]) monthCounts[key] = { key, label, count: 0 };
      monthCounts[key].count += 1;
    });
    const byMonth = Object.values(monthCounts).sort((a, b) => a.key.localeCompare(b.key));

    // Top problematic equipments
    const equipCounts = {};
    pannes.forEach((p) => {
      if (!equipCounts[p.equipement_id]) {
        equipCounts[p.equipement_id] = {
          id: p.equipement_id,
          nom: p.equipement_nom,
          numero: p.numero_equipement,
          type: p.equipement_type,
          etat: p.equipement_etat,
          count: 0
        };
      }
      equipCounts[p.equipement_id].count += 1;
    });
    const problematicEquipements = Object.values(equipCounts)
      .sort((a, b) => b.count - a.count)
      .slice(0, 5);

    const recentPannes = pannes.slice(0, 5);

    return res.render('admin/dashboard', {
      stats,
      byType,
      byMonth,
      problematicEquipements,
      recentPannes
    });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur chargement tableau de bord admin');
  }
};

exports.getEquipements = async (req, res) => {
  try {
    const { type = '', etat = '', q = '', edit = '' } = req.query;
    const equipements = await Equipement.findAll({ type, etat, q });
    const allEquipements = await Equipement.findAll();
    const types = [...new Set(allEquipements.map((e) => e.type).filter(Boolean))];
    const editEquipement = edit ? await Equipement.findById(edit) : null;

    return res.render('admin/equipements', {
      equipements,
      types,
      filters: { type, etat, q },
      editEquipement
    });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur chargement des équipements');
  }
};

exports.createEquipement = async (req, res) => {
  try {
    await Equipement.create(req.body);
    setFlash(res, 'success', 'Équipement ajouté avec succès.');
    return res.redirect('/admin/equipements');
  } catch (err) {
    setFlash(res, 'danger', err.message || 'Erreur ajout équipement.');
    return res.redirect('/admin/equipements');
  }
};

exports.updateEquipement = async (req, res) => {
  try {
    await Equipement.update(req.params.id, req.body);
    setFlash(res, 'success', 'Équipement modifié avec succès.');
    return res.redirect('/admin/equipements');
  } catch (err) {
    setFlash(res, 'danger', err.message || 'Erreur modification équipement.');
    return res.redirect('/admin/equipements');
  }
};

exports.deleteEquipement = async (req, res) => {
  try {
    await Equipement.delete(req.params.id);
    setFlash(res, 'info', 'Équipement supprimé.');
    return res.redirect('/admin/equipements');
  } catch (err) {
    console.error(err);
    return res.redirect('/admin/equipements');
  }
};

exports.getUsers = async (req, res) => {
  try {
    const { role = '', q = '' } = req.query;
    const users = await User.findAll({ role, q });
    return res.render('admin/users', { users, filters: { role, q } });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur chargement utilisateurs');
  }
};

exports.updateUserRole = async (req, res) => {
  try {
    await User.updateRole(req.params.id, req.body.role);
    setFlash(res, 'success', 'Rôle utilisateur mis à jour.');
    return res.redirect('/admin/users');
  } catch (err) {
    console.error(err);
    return res.redirect('/admin/users');
  }
};

exports.deleteUser = async (req, res) => {
  try {
    if (Number(req.params.id) === req.user.id) {
      setFlash(res, 'warning', 'Vous ne pouvez pas supprimer votre propre compte actif.');
      return res.redirect('/admin/users');
    }
    await User.delete(req.params.id);
    setFlash(res, 'info', 'Utilisateur supprimé.');
    return res.redirect('/admin/users');
  } catch (err) {
    console.error(err);
    return res.redirect('/admin/users');
  }
};

exports.getPannes = async (req, res) => {
  try {
    const { priorite = '', statut = '' } = req.query;
    const [pannes, techniciens] = await Promise.all([
      Panne.findAll({ priorite, statut }),
      User.findByRole('technicien')
    ]);
    return res.render('admin/pannes', {
      pannes,
      techniciens,
      filters: { priorite, statut }
    });
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur supervision des pannes');
  }
};

exports.assignTechnicien = async (req, res) => {
  try {
    const { technicien_id } = req.body;
    const panne = await Panne.findById(req.params.id);
    if (!panne || !technicien_id) {
      setFlash(res, 'warning', 'Veuillez sélectionner un technicien.');
      return res.redirect('/admin/pannes');
    }

    await Intervention.assignOrAcceptPanne(panne.id, technicien_id);
    await notificationService.notifyAssigned(panne, technicien_id);
    setFlash(res, 'success', 'Technicien assigné et notifié avec succès.');
    return res.redirect('/admin/pannes');
  } catch (err) {
    console.error(err);
    return res.redirect('/admin/pannes');
  }
};

exports.getHistorique = async (req, res) => {
  try {
    const { technicien_id = '', statut = '', q = '' } = req.query;
    const [history, techniciens] = await Promise.all([
      Intervention.getAllHistory({ technicien_id, statut, q }),
      User.findByRole('technicien')
    ]);
    return res.render('admin/historique', {
      history,
      techniciens,
      filters: { technicien_id, statut, q }
    });
  } catch (err) {
    console.error(err);
    return res.status(500).send("Erreur chargement de l'historique global");
  }
};

exports.exportHistoriqueCsv = async (req, res) => {
  try {
    const history = await Intervention.getAllHistory(req.query);
    const esc = (v) => `"${String(v || '').replace(/"/g, '""')}"`;
    const header = [
      'ID',
      'Date',
      'Équipement',
      'N° Équipement',
      'Panne',
      'Statut',
      'Technicien',
      'Durée',
      'Pièces remplacées',
      'Diagnostic / Réparation'
    ].join(';');

    const rows = history.map((h) =>
      [
        h.id,
        h.date_intervention ? new Date(h.date_intervention).toLocaleDateString('fr-FR') : '',
        h.equipement_nom,
        h.numero_equipement,
        h.panne_description,
        h.statut,
        h.tech_prenom ? `${h.tech_prenom} ${h.tech_nom}` : '',
        h.duree_reparation,
        h.pieces_remplacees,
        h.description_reparation
      ]
        .map(esc)
        .join(';')
    );

    res.setHeader('Content-Type', 'text/csv; charset=utf-8');
    res.setHeader('Content-Disposition', 'attachment; filename="historique-maintenance.csv"');
    return res.send('\uFEFF' + [header, ...rows].join('\n'));
  } catch (err) {
    console.error(err);
    return res.status(500).send('Erreur export CSV');
  }
};
