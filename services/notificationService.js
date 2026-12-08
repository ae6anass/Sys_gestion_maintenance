const Notification = require('../models/Notification');
const User = require('../models/User');

async function notifyUser(userId, titre, message, type = 'nouvelle_panne') {
  if (!userId) return null;
  return Notification.create({ user_id: userId, titre, message, type });
}

async function notifyRoles(roles, titre, message, type = 'nouvelle_panne') {
  const recipients = await User.findByRole(roles);
  return Promise.all(
    recipients.map((u) => notifyUser(u.id, titre, message, type))
  );
}

async function notifyNewPanne(panne) {
  const titre =
    panne.priorite === 'urgente' ? 'Nouvelle panne urgente' : 'Nouvelle panne signalée';
  const demandeur = panne.demandeur_prenom
    ? `${panne.demandeur_prenom} ${panne.demandeur_nom}`
    : 'Un employé';
  const message = `${demandeur} a signalé une panne (${panne.priorite}) sur ${panne.equipement_nom}.`;
  return notifyRoles(['admin', 'technicien'], titre, message, 'nouvelle_panne');
}

async function notifyAssigned(panne, technicienId) {
  const tech = await User.findById(technicienId);
  const techName = tech ? `${tech.prenom} ${tech.nom}` : 'Un technicien';

  const tasks = [];
  if (panne.user_id) {
    tasks.push(
      notifyUser(
        panne.user_id,
        'Intervention prise en charge',
        `${techName} a été assigné à la panne sur ${panne.equipement_nom}.`,
        'intervention_assignee'
      )
    );
  }
  if (technicienId) {
    tasks.push(
      notifyUser(
        technicienId,
        'Nouvelle intervention assignée',
        `Intervention assignée sur ${panne.equipement_nom} (${panne.priorite}).`,
        'intervention_assignee'
      )
    );
  }
  return Promise.all(tasks);
}

async function notifyCompleted(panne, statut) {
  const titre =
    statut === 'réparée' ? 'Réparation terminée' : 'Équipement classé non réparable';
  const message = `La panne sur ${panne.equipement_nom} a été mise à jour : « ${statut} ».`;

  const tasks = [];
  if (panne.demandeur_id || panne.user_id) {
    tasks.push(
      notifyUser(
        panne.demandeur_id || panne.user_id,
        titre,
        message,
        'reparation_terminee'
      )
    );
  }
  tasks.push(notifyRoles(['admin'], titre, message, 'reparation_terminee'));
  return Promise.all(tasks);
}

module.exports = {
  notifyUser,
  notifyRoles,
  notifyNewPanne,
  notifyAssigned,
  notifyCompleted
};
