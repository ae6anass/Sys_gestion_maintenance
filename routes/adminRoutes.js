const express = require('express');
const router = express.Router();

const { isAuthenticated, isAdmin } = require('../middleware/authMiddleware');
const dashboardCtrl = require('../controllers/adminDashboardController');
const equipementCtrl = require('../controllers/adminEquipementController');
const userCtrl = require('../controllers/adminUserController');
const panneCtrl = require('../controllers/adminPanneController');
const interventionCtrl = require('../controllers/adminInterventionController');
const historiqueCtrl = require('../controllers/adminHistoriqueController');
const notificationCtrl = require('../controllers/adminNotificationController');
const profilCtrl = require('../controllers/adminProfilController');

// Toutes les routes /admin/* nécessitent une authentification administrateur
router.use(isAuthenticated, isAdmin);

router.get('/', (_req, res) => res.redirect('/admin/dashboard'));
router.get('/dashboard', dashboardCtrl.getDashboard);

// Gestion des équipements
router.get('/equipements', equipementCtrl.list);
router.post('/equipements', equipementCtrl.create);
router.get('/equipements/:id', equipementCtrl.detail);
router.post('/equipements/:id/update', equipementCtrl.update);
router.post('/equipements/:id/delete', equipementCtrl.remove);

// Gestion des utilisateurs & techniciens
router.get('/users', userCtrl.list);
router.post('/users', userCtrl.create);
router.post('/users/:id/update', userCtrl.update);
router.post('/users/:id/delete', userCtrl.remove);

// Supervision des pannes & assignation
router.get('/pannes', panneCtrl.list);
router.post('/pannes', panneCtrl.create);
router.post('/pannes/:id/assign', panneCtrl.assign);
router.post('/pannes/:id/status', panneCtrl.updateStatus);
router.post('/pannes/:id/delete', panneCtrl.remove);

// Suivi des interventions
router.get('/interventions', interventionCtrl.list);
router.post('/interventions/:id/update', interventionCtrl.update);
router.post('/interventions/:id/delete', interventionCtrl.remove);

// Historique & Statistiques + Export CSV
router.get('/historique', historiqueCtrl.index);
router.get('/historique/export.csv', historiqueCtrl.exportCsv);

// Centre de notifications
router.get('/notifications', notificationCtrl.index);
router.post('/notifications/:id/read', notificationCtrl.markRead);
router.post('/notifications/read-all', notificationCtrl.markAllRead);
router.post('/notifications/:id/delete', notificationCtrl.remove);

// Profil administrateur
router.get('/profil', profilCtrl.index);
router.post('/profil', profilCtrl.update);

module.exports = router;
