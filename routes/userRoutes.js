const express = require('express');
const router = express.Router();
const userPanneController = require('../controllers/userPanneController');

router.get('/', (_req, res) => res.redirect('/users/dashboard'));
router.get('/dashboard', userPanneController.dashboard);
router.get('/pannes', userPanneController.listPannes);
router.get('/pannes/new', userPanneController.showReportForm);
router.post('/pannes', userPanneController.createPanne);
router.get('/pannes/:id', userPanneController.panneDetail);
router.get('/historique', userPanneController.historique);

module.exports = router;
