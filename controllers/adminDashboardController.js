const DashboardStats = require('../models/DashboardStats');
const User = require('../models/User');

exports.getDashboard = async (req, res) => {
  try {
    const [dashboard, technicians] = await Promise.all([
      DashboardStats.getDashboardData(),
      User.findTechniciansWithWorkload()
    ]);

    return res.render('admin/dashboard', {
      pageTitle: 'Tableau de bord',
      ...dashboard,
      technicians
    });
  } catch (err) {
    console.error('Erreur dashboard admin :', err);
    return res.status(500).render('admin/error', {
      pageTitle: 'Erreur',
      message: "Impossible de charger le tableau de bord. Vérifiez la connexion MySQL et l'initialisation du schéma."
    });
  }
};
