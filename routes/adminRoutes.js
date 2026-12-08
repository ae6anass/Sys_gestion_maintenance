const express = require('express');
const router = express.Router();
const adminController = require('../controllers/adminController');
const { isAuthenticated, requireRole } = require('../middleware/authMiddleware');

router.use(isAuthenticated, requireRole('admin'));

router.get('/dashboard', adminController.getDashboard);

router.get('/equipements', adminController.getEquipements);
router.post('/equipements', adminController.createEquipement);
router.post('/equipements/:id', adminController.updateEquipement);
router.post('/equipements/:id/delete', adminController.deleteEquipement);

router.get('/users', adminController.getUsers);
router.post('/users/:id/role', adminController.updateUserRole);
router.post('/users/:id/delete', adminController.deleteUser);

router.get('/pannes', adminController.getPannes);
router.post('/pannes/:id/assign', adminController.assignTechnicien);

router.get('/historique', adminController.getHistorique);
router.get('/historique/export', adminController.exportHistoriqueCsv);

module.exports = router;
