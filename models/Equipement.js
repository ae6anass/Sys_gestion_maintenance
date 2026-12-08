const { store, nextId } = require('../config/db');

class Equipement {
  static async findAll(filters = {}) {
    let list = [...store.equipements];
    if (filters.type) {
      list = list.filter((e) => e.type === filters.type);
    }
    if (filters.etat) {
      list = list.filter((e) => e.etat === filters.etat);
    }
    if (filters.q) {
      const q = filters.q.toLowerCase();
      list = list.filter(
        (e) =>
          e.nom.toLowerCase().includes(q) ||
          e.numero_equipement.toLowerCase().includes(q) ||
          (e.marque || '').toLowerCase().includes(q)
      );
    }
    return list.sort((a, b) => a.nom.localeCompare(b.nom));
  }

  static async findById(id) {
    return store.equipements.find((e) => e.id === Number(id)) || null;
  }

  static async create({ numero_equipement, nom, type, marque = '', date_achat = '', etat = 'fonctionnel' }) {
    const exists = store.equipements.find(
      (e) => e.numero_equipement.toLowerCase() === String(numero_equipement).trim().toLowerCase()
    );
    if (exists) {
      const err = new Error('Ce numéro d’équipement existe déjà.');
      err.code = 'DUPLICATE_NUMERO';
      throw err;
    }

    const eq = {
      id: nextId('equipements'),
      numero_equipement: String(numero_equipement).trim(),
      nom: String(nom).trim(),
      type: String(type).trim(),
      marque: String(marque).trim(),
      date_achat: date_achat || '',
      etat
    };
    store.equipements.push(eq);
    return eq;
  }

  static async update(id, { numero_equipement, nom, type, marque, date_achat, etat }) {
    const eq = store.equipements.find((e) => e.id === Number(id));
    if (!eq) return null;

    if (numero_equipement) {
      const dup = store.equipements.find(
        (e) =>
          e.id !== eq.id &&
          e.numero_equipement.toLowerCase() === String(numero_equipement).trim().toLowerCase()
      );
      if (dup) {
        const err = new Error('Ce numéro d’équipement existe déjà.');
        err.code = 'DUPLICATE_NUMERO';
        throw err;
      }
      eq.numero_equipement = String(numero_equipement).trim();
    }

    if (nom !== undefined) eq.nom = String(nom).trim();
    if (type !== undefined) eq.type = String(type).trim();
    if (marque !== undefined) eq.marque = String(marque).trim();
    if (date_achat !== undefined) eq.date_achat = date_achat;
    if (etat !== undefined) eq.etat = etat;
    return eq;
  }

  static async updateEtat(id, etat) {
    const eq = store.equipements.find((e) => e.id === Number(id));
    if (!eq) return null;
    eq.etat = etat;
    return eq;
  }

  static async delete(id) {
    const idx = store.equipements.findIndex((e) => e.id === Number(id));
    if (idx === -1) return false;
    store.equipements.splice(idx, 1);
    return true;
  }
}

module.exports = Equipement;
