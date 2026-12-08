const { store, nextId } = require('../config/db');

const PRIORITY_ORDER = { urgente: 0, moyenne: 1, faible: 2 };
const STATUS_ORDER = {
  'en cours': 0,
  'en réparation': 1,
  'réparée': 2,
  'non réparable': 3
};

function enrichIntervention(intervention) {
  const panne = store.pannes.find((p) => p.id === intervention.panne_id) || {};
  const equipement = panne.equipement_id
    ? store.equipements.find((e) => e.id === panne.equipement_id) || {}
    : {};
  const demandeur = panne.user_id
    ? store.users.find((u) => u.id === panne.user_id) || {}
    : {};
  const tech = intervention.technicien_id
    ? store.users.find((u) => u.id === intervention.technicien_id) || {}
    : {};

  return {
    ...intervention,
    panne_id: panne.id || intervention.panne_id,
    panne_description: panne.description || '',
    priorite: panne.priorite || 'moyenne',
    statut: panne.statut || 'en cours',
    date_signalement: panne.date_signalement || new Date(),
    demandeur_id: panne.user_id || null,
    demandeur_nom: demandeur.nom || '',
    demandeur_prenom: demandeur.prenom || '',
    demandeur_email: demandeur.email || '',
    equipement_id: equipement.id || panne.equipement_id || null,
    equipement_nom: equipement.nom || (panne.equipement_id ? `Équipement #${panne.equipement_id}` : 'Équipement'),
    numero_equipement: equipement.numero_equipement || '',
    equipement_type: equipement.type || '',
    tech_nom: tech.nom || '',
    tech_prenom: tech.prenom || ''
  };
}

class Intervention {
  static async getTechnicianWorkspace(technicienId) {
    const unassignedPannes = store.pannes
      .filter((p) => p.statut === 'signalée')
      .map((p) => {
        const eq = store.equipements.find((e) => e.id === p.equipement_id) || {};
        const u = store.users.find((usr) => usr.id === p.user_id) || {};
        return {
          ...p,
          equipement_nom: eq.nom || `Équipement #${p.equipement_id}`,
          numero_equipement: eq.numero_equipement || '',
          equipement_type: eq.type || '',
          demandeur_nom: u.nom || '',
          demandeur_prenom: u.prenom || '',
          service: u.service || ''
        };
      })
      .sort((a, b) => {
        const pDiff = (PRIORITY_ORDER[a.priorite] ?? 9) - (PRIORITY_ORDER[b.priorite] ?? 9);
        if (pDiff !== 0) return pDiff;
        return new Date(a.date_signalement) - new Date(b.date_signalement);
      });

    const myInterventions = store.interventions
      .filter((i) => i.technicien_id === Number(technicienId))
      .map(enrichIntervention)
      .sort((a, b) => {
        const sDiff = (STATUS_ORDER[a.statut] ?? 9) - (STATUS_ORDER[b.statut] ?? 9);
        if (sDiff !== 0) return sDiff;
        return new Date(b.date_intervention || 0) - new Date(a.date_intervention || 0);
      });

    return { unassignedPannes, myInterventions };
  }

  static async assignOrAcceptPanne(panneId, technicienId) {
    const panne = store.pannes.find((p) => p.id === Number(panneId));
    if (!panne) throw new Error('Panne introuvable');

    let intervention = store.interventions.find((i) => i.panne_id === panne.id);
    if (intervention) {
      intervention.technicien_id = Number(technicienId);
      if (!intervention.date_intervention) {
        intervention.date_intervention = new Date();
      }
    } else {
      intervention = {
        id: nextId('interventions'),
        panne_id: panne.id,
        technicien_id: Number(technicienId),
        date_intervention: new Date(),
        description_reparation: '',
        duree_reparation: '',
        pieces_remplacees: ''
      };
      store.interventions.push(intervention);
    }

    if (panne.statut === 'signalée') {
      panne.statut = 'en cours';
    }

    const eq = store.equipements.find((e) => e.id === panne.equipement_id);
    if (eq && !['réparée', 'non réparable'].includes(panne.statut)) {
      eq.etat = 'en maintenance';
    }

    return intervention.id;
  }

  static async acceptPanne(panneId, technicienId) {
    return Intervention.assignOrAcceptPanne(panneId, technicienId);
  }

  static async getById(interventionId) {
    const intervention = store.interventions.find((i) => i.id === Number(interventionId));
    return intervention ? enrichIntervention(intervention) : null;
  }

  static async updateReport(interventionId, data) {
    const intervention = store.interventions.find((i) => i.id === Number(interventionId));
    if (!intervention) throw new Error('Intervention introuvable');

    const {
      date_intervention,
      description_reparation,
      duree_reparation,
      pieces_remplacees,
      statut,
      panne_id,
      equipement_id
    } = data;

    intervention.date_intervention = date_intervention ? new Date(date_intervention) : new Date();
    intervention.description_reparation = description_reparation || '';
    intervention.duree_reparation = duree_reparation || '';
    intervention.pieces_remplacees = pieces_remplacees || '';

    const targetPanneId = Number(panne_id || intervention.panne_id);
    const panne = store.pannes.find((p) => p.id === targetPanneId);
    if (panne && statut) {
      panne.statut = statut;
    }

    const targetEquipId = Number(equipement_id || (panne ? panne.equipement_id : 0));
    const eq = store.equipements.find((e) => e.id === targetEquipId);
    if (eq) {
      if (statut === 'réparée') eq.etat = 'fonctionnel';
      else if (statut === 'non réparable') eq.etat = 'hors service';
      else eq.etat = 'en maintenance';
    }

    return enrichIntervention(intervention);
  }

  static async getEquipmentHistory(equipementId) {
    const equipement = store.equipements.find((e) => e.id === Number(equipementId)) || null;
    const panneIds = store.pannes
      .filter((p) => p.equipement_id === Number(equipementId))
      .map((p) => p.id);

    const history = store.interventions
      .filter((i) => panneIds.includes(i.panne_id))
      .map(enrichIntervention)
      .sort((a, b) => new Date(b.date_intervention || 0) - new Date(a.date_intervention || 0));

    return { equipement, history };
  }

  static async getAllHistory(filters = {}) {
    let list = store.interventions.map(enrichIntervention);
    if (filters.technicien_id) {
      list = list.filter((i) => i.technicien_id === Number(filters.technicien_id));
    }
    if (filters.statut) {
      list = list.filter((i) => i.statut === filters.statut);
    }
    if (filters.q) {
      const q = filters.q.toLowerCase();
      list = list.filter(
        (i) =>
          i.equipement_nom.toLowerCase().includes(q) ||
          i.panne_description.toLowerCase().includes(q) ||
          (i.description_reparation || '').toLowerCase().includes(q) ||
          (i.pieces_remplacees || '').toLowerCase().includes(q)
      );
    }
    return list.sort((a, b) => new Date(b.date_intervention || b.date_signalement) - new Date(a.date_intervention || a.date_signalement));
  }
}

module.exports = Intervention;
