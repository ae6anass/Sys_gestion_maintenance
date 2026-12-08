const express = require('express');
const router = express.Router();
const technicienController = require('../controllers/technicienController');
const { isAuthenticated, requireRole } = require('../middleware/authMiddleware');

router.use(isAuthenticated, requireRole('technicien'));

router.get('/dashboard', technicienController.getDashboard);
router.get('/pannes', technicienController.getPannesList);
router.post('/pannes/:id/accept', technicienController.acceptPanne);

router.get('/interventions/:id', technicienController.getInterventionForm);
router.post('/interventions/:id', technicienController.updateIntervention);

router.get('/equipements/:id/historique', technicienController.getEquipmentHistory);

module.exports = router;
