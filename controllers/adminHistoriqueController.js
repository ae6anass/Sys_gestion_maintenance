const DashboardStats = require('../models/DashboardStats');
const Equipement = require('../models/Equipement');
const User = require('../models/User');

function escapeCsvField(value) {
  const str = value === null || value === undefined ? '' : String(value);
  const escaped = str.replace(/"/g, '""');
  return `"${escaped}"`;
}

exports.index = async (req, res) => {
  try {
    const filters = {
      date_from: (req.query.date_from || '').trim(),
      date_to: (req.query.date_to || '').trim(),
      equipement_id: (req.query.equipement_id || '').trim(),
      technicien_id: (req.query.technicien_id || '').trim(),
      statut: (req.query.statut || '').trim()
    };

    const [historique, equipements, technicians] = await Promise.all([
      DashboardStats.getHistorique(filters),
      Equipement.findSimpleList(),
      User.findTechniciansWithWorkload()
    ]);

    return res.render('admin/historique/index', {
      pageTitle: 'Historique & Statistiques',
      ...historique,
      equipements,
      technicians,
      filters
    });
  } catch (err) {
    console.error('Erreur historique :', err);
    return res.status(500).render('admin/error', {
      pageTitle: 'Erreur',
      message: "Erreur lors du chargement de l'historique."
    });
  }
};

exports.exportCsv = async (req, res) => {
  try {
    const filters = {
      date_from: (req.query.date_from || '').trim(),
      date_to: (req.query.date_to || '').trim(),
      equipement_id: (req.query.equipement_id || '').trim(),
      technicien_id: (req.query.technicien_id || '').trim(),
      statut: (req.query.statut || '').trim()
    };

    const { records } = await DashboardStats.getHistorique(filters);

    const headers = [
      'ID Panne',
      'ID Intervention',
      'Numéro Équipement',
      'Équipement',
      'Type',
      'Description Panne',
      'Priorité',
      'Statut',
      'Date Signalement',
      'Date Intervention',
      'Technicien',
      'Durée Réparation',
      'Pièces Remplacées',
      'Description Réparation'
    ];

    const lines = [headers.map(escapeCsvField).join(';')];
    for (const r of records) {
      const tech = r.tech_nom ? `${r.tech_prenom || ''} ${r.tech_nom}`.trim() : 'Non assigné';
      const dateSig = r.date_signalement ? new Date(r.date_signalement).toISOString().slice(0, 16).replace('T', ' ') : '';
      const dateInt = r.date_intervention ? new Date(r.date_intervention).toISOString().slice(0, 16).replace('T', ' ') : '';

      lines.push(
        [
          r.panne_id,
          r.intervention_id || '',
          r.numero_equipement || '',
          r.equipement_nom || '',
          r.equipement_type || '',
          r.panne_description || '',
          r.priorite || '',
          r.statut || '',
          dateSig,
          dateInt,
          tech,
          r.duree_reparation || '',
          r.pieces_remplacees || '',
          r.description_reparation || ''
        ]
          .map(escapeCsvField)
          .join(';')
      );
    }

    const csvContent = '\uFEFF' + lines.join('\r\n');
    res.setHeader('Content-Type', 'text/csv; charset=utf-8');
    res.setHeader('Content-Disposition', 'attachment; filename="historique_maintenance.csv"');
    return res.send(csvContent);
  } catch (err) {
    console.error('Erreur export CSV :', err);
    return res.status(500).send("Erreur lors de l'export CSV.");
  }
};
