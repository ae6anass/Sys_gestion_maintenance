const express = require('express');
const path = require('path');
const { attachUser, getDefaultDashboardForRole } = require('./middleware/authMiddleware');

const app = express();

app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));

app.use(express.urlencoded({ extended: true }));
app.use(express.json());
app.use(express.static(path.join(__dirname, 'public')));

// Attach authenticated user, unread notification count, flash messages, and sidebar context
app.use(attachUser);

// Mount all unified branch routes
app.use('/', require('./routes/authRoutes'));
app.use('/notifications', require('./routes/notificationRoutes'));
app.use('/users', require('./routes/userRoutes'));
app.use('/technicians', require('./routes/technicienRoutes'));
app.use('/admin', require('./routes/adminRoutes'));

app.get('/', (req, res) => {
  if (!req.user) {
    return res.redirect('/login');
  }
  return res.redirect(getDefaultDashboardForRole(req.user.role));
});

const PORT = process.env.PORT || 3000;
if (require.main === module) {
  app.listen(PORT, () => {
    console.log(`MaintenanceApp démarré sur http://localhost:${PORT}`);
  });
}

module.exports = app;
