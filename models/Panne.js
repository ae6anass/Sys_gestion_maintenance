const { store, nextId } = require('../config/db');

const PRIORITY_ORDER = { urgente: 0, moyenne: 1, faible: 2 };
const CLOSED_STATUSES = ['réparée', 'non réparable'];

function enrichPanne(panne) {
  const equipement = store.equipements.find((e) => e.id === panne.equipement_id) || {};
  const demandeur = store.users.find((u) => u.id === panne.user_id) || {};
  const intervention = store.interventions.find((i) => i.panne_id === panne.id) || null;
  const technicien = intervention && intervention.technicien_id
    ? store.users.find((u) => u.id === intervention.technicien_id) || null
    : null;

  return {
    ...panne,
    equipement_nom: equipement.nom || `Équipement #${panne.equipement_id}`,
    numero_equipement: equipement.numero_equipement || '',
    equipement_type: equipement.type || '',
    equipement_marque: equipement.marque || '',
    equipement_etat: equipement.etat || '',
    demandeur_nom: demandeur.nom || '',
    demandeur_prenom: demandeur.prenom || '',
    demandeur_email: demandeur.email || '',
    service: demandeur.service || '',
    intervention_id: intervention ? intervention.id : null,
    technicien_id: intervention ? intervention.technicien_id : null,
    tech_nom: technicien ? technicien.nom : null,
    tech_prenom: technicien ? technicien.prenom : null,
    date_intervention: intervention ? intervention.date_intervention : null,
    description_reparation: intervention ? intervention.description_reparation : null,
    duree_reparation: intervention ? intervention.duree_reparation : null,
    pieces_remplacees: intervention ? intervention.pieces_remplacees : null
  };
}

function sortPannes(list) {
  return list.sort((a, b) => {
    const aClosed = CLOSED_STATUSES.includes(a.statut) ? 1 : 0;
    const bClosed = CLOSED_STATUSES.includes(b.statut) ? 1 : 0;
    if (aClosed !== bClosed) return aClosed - bClosed;

    const pDiff = (PRIORITY_ORDER[a.priorite] ?? 9) - (PRIORITY_ORDER[b.priorite] ?? 9);
    if (pDiff !== 0) return pDiff;

    return new Date(b.date_signalement) - new Date(a.date_signalement);
  });
}

class Panne {
  static async findAll(filters = {}) {
    let list = store.pannes.map(enrichPanne);
    if (filters.user_id) {
      list = list.filter((p) => p.user_id === Number(filters.user_id));
    }
    if (filters.priorite) {
      list = list.filter((p) => p.priorite === filters.priorite);
    }
    if (filters.statut) {
      list = list.filter((p) => p.statut === filters.statut);
    }
    if (filters.onlyClosed) {
      list = list.filter((p) => CLOSED_STATUSES.includes(p.statut));
    }
    if (filters.onlyOpen) {
      list = list.filter((p) => !CLOSED_STATUSES.includes(p.statut));
    }
    if (filters.q) {
      const q = filters.q.toLowerCase();
      list = list.filter(
        (p) =>
          p.description.toLowerCase().includes(q) ||
          p.equipement_nom.toLowerCase().includes(q) ||
          p.numero_equipement.toLowerCase().includes(q)
      );
    }
    return sortPannes(list);
  }

  static async findById(id) {
    const panne = store.pannes.find((p) => p.id === Number(id));
    return panne ? enrichPanne(panne) : null;
  }

  static async create({ equipement_id, user_id, description, priorite = 'moyenne' }) {
    const panne = {
      id: nextId('pannes'),
      equipement_id: Number(equipement_id),
      user_id: Number(user_id),
      description: String(description).trim(),
      date_signalement: new Date(),
      priorite,
      statut: 'signalée'
    };
    store.pannes.push(panne);

    const eq = store.equipements.find((e) => e.id === Number(equipement_id));
    if (eq) {
      eq.etat = 'en panne';
    }

    return enrichPanne(panne);
  }

  static async updateStatut(id, statut) {
    const panne = store.pannes.find((p) => p.id === Number(id));
    if (!panne) return null;
    panne.statut = statut;

    const eq = store.equipements.find((e) => e.id === panne.equipement_id);
    if (eq) {
      if (statut === 'réparée') eq.etat = 'fonctionnel';
      else if (statut === 'non réparable') eq.etat = 'hors service';
      else if (statut === 'signalée') eq.etat = 'en panne';
      else eq.etat = 'en maintenance';
    }
    return enrichPanne(panne);
  }
}

module.exports = Panne;
