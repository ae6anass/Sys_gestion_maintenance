const express = require('express');
const router = express.Router();
const authController = require('../controllers/authController');
const { isAuthenticated } = require('../middleware/authMiddleware');

router.get('/login', authController.getLogin);
router.post('/login', authController.postLogin);

router.get('/register', authController.getRegister);
router.post('/register', authController.postRegister);

router.get('/logout', authController.logout);
router.post('/logout', authController.logout);

router.get('/profile', isAuthenticated, authController.getProfile);
router.post('/profile', isAuthenticated, authController.postProfile);

router.post('/demo/switch-role', authController.switchDemoRole);

module.exports = router;
