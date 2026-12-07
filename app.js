require('dotenv').config();
const path = require('path');
const express = require('express');
const session = require('express-session');

const { attachUser } = require('./middleware/authMiddleware');
const authRoutes = require('./routes/authRoutes');
const adminRoutes = require('./routes/adminRoutes');

const app = express();
const PORT = Number(process.env.PORT) || 3000;

// Moteur de vues EJS
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));

// Fichiers statiques & parsers
app.use(express.static(path.join(__dirname, 'public')));
app.use(express.urlencoded({ extended: true }));
app.use(express.json());

// Configuration de session
app.use(
  session({
    secret: process.env.SESSION_SECRET || 'dev_maintenance_secret_key',
    resave: false,
    saveUninitialized: false,
    cookie: {
      httpOnly: true,
      maxAge: 1000 * 60 * 60 * 8 // 8 heures
    }
  })
);

// Middleware global : attache req.user, currentUser, notifications & flash
app.use(attachUser);

// Page d'accueil -> Tableau de bord Admin
app.get('/', (_req, res) => {
  res.redirect('/admin/dashboard');
});

// Routes Authentification & Administration
app.use('/auth', authRoutes);
app.use('/admin', adminRoutes);

/*
 * =========================================================================
 * POINT D'INTÉGRATION DES BRANCHES COÉQUIPIERS (après merge dans main)
 * =========================================================================
 * // Branche feature/technicians :
 * const technicienRoutes = require('./routes/technicienRoutes');
 * app.use('/technicians', isAuthenticated, isTechnicien, technicienRoutes);
 *
 * // Branche feature/equipements :
 * const equipementRoutes = require('./routes/equipementRoutes');
 * app.use('/equipements', isAuthenticated, equipementRoutes);
 *
 * // Branche feature/pannes-interventions :
 * const panneRoutes = require('./routes/panneRoutes');
 * const interventionRoutes = require('./routes/interventionRoutes');
 * app.use('/pannes', isAuthenticated, panneRoutes);
 * app.use('/interventions', isAuthenticated, interventionRoutes);
 *
 * // Branche feature/historique-notifications :
 * const historiqueRoutes = require('./routes/historiqueRoutes');
 * const notificationRoutes = require('./routes/notificationRoutes');
 * app.use('/historique', isAuthenticated, historiqueRoutes);
 * app.use('/notifications', isAuthenticated, notificationRoutes);
 * =========================================================================
 */

// Gestion 404
app.use((req, res) => {
  if (req.path.startsWith('/admin')) {
    return res.status(404).render('admin/error', {
      pageTitle: 'Page introuvable',
      message: `La page demandée (${req.originalUrl}) n'existe pas.`
    });
  }
  return res.status(404).send('Page introuvable (404)');
});

// Gestion erreurs serveur
app.use((err, req, res, _next) => {
  console.error('Erreur serveur :', err);
  if (req.path.startsWith('/admin')) {
    return res.status(500).render('admin/error', {
      pageTitle: 'Erreur serveur',
      message: 'Une erreur interne est survenue.'
    });
  }
  return res.status(500).send('Erreur interne du serveur (500)');
});

if (require.main === module) {
  app.listen(PORT, () => {
    console.log(`Serveur MaintenanceApp démarré sur http://localhost:${PORT}`);
  });
}

module.exports = app;
