const express = require('express');
const router = express.Router();
const userController = require('../controllers/userController');
const { isAuthenticated, requireRole } = require('../middleware/authMiddleware');

router.use(isAuthenticated, requireRole('employe'));

router.get('/dashboard', userController.getDashboard);
router.get('/pannes/new', userController.getReportForm);
router.post('/pannes', userController.createPanne);
router.get('/pannes', userController.getPannesList);
router.get('/pannes/:id', userController.getPanneDetail);
router.get('/historique', userController.getHistorique);

module.exports = router;
