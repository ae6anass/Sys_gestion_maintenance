const bcrypt = require('bcryptjs');
const User = require('../models/User');
const { setFlash } = require('../middleware/authMiddleware');

exports.index = (req, res) => {
  return res.render('admin/profil/index', {
    pageTitle: 'Mon Profil'
  });
};

exports.update = async (req, res) => {
  const { nom, prenom, email, telephone, service, current_password, new_password, confirm_password } = req.body;

  if (!nom || !prenom || !email) {
    setFlash(req, 'danger', 'Nom, prénom et adresse e-mail sont obligatoires.');
    return res.redirect('/admin/profil');
  }

  try {
    const userId = req.user.id;
    const existingByEmail = await User.findByEmailWithPassword(email.trim().toLowerCase());
    if (existingByEmail && existingByEmail.id !== userId) {
      setFlash(req, 'danger', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
      return res.redirect('/admin/profil');
    }

    let passwordToSave = null;
    if (new_password && new_password.trim().length > 0) {
      if (new_password.trim().length < 6) {
        setFlash(req, 'danger', 'Le nouveau mot de passe doit contenir au moins 6 caractères.');
        return res.redirect('/admin/profil');
      }
      if (new_password !== confirm_password) {
        setFlash(req, 'danger', 'La confirmation du mot de passe ne correspond pas.');
        return res.redirect('/admin/profil');
      }
      const userRecord = await User.findByIdWithPassword(userId);
      if (userRecord && userRecord.password) {
        if (!current_password) {
          setFlash(req, 'danger', 'Veuillez saisir votre mot de passe actuel pour le modifier.');
          return res.redirect('/admin/profil');
        }
        const match = await bcrypt.compare(current_password, userRecord.password);
        if (!match) {
          setFlash(req, 'danger', 'Le mot de passe actuel est incorrect.');
          return res.redirect('/admin/profil');
        }
      }
      passwordToSave = new_password.trim();
    }

    await User.updateProfile(userId, {
      nom,
      prenom,
      email,
      telephone,
      service,
      newPassword: passwordToSave
    });

    setFlash(req, 'success', 'Votre profil a été mis à jour avec succès.');
    return res.redirect('/admin/profil');
  } catch (err) {
    console.error('Erreur mise à jour profil :', err);
    setFlash(req, 'danger', 'Erreur lors de la mise à jour du profil.');
    return res.redirect('/admin/profil');
  }
};
