const { store, nextId, hashPassword, verifyPassword } = require('../config/db');

class User {
  static sanitize(user) {
    if (!user) return null;
    const { mot_de_passe, ...safe } = user;
    return safe;
  }

  static async findAll(filters = {}) {
    let list = store.users.map(User.sanitize);
    if (filters.role) {
      list = list.filter((u) => u.role === filters.role);
    }
    if (filters.q) {
      const q = filters.q.toLowerCase();
      list = list.filter(
        (u) =>
          u.nom.toLowerCase().includes(q) ||
          u.prenom.toLowerCase().includes(q) ||
          u.email.toLowerCase().includes(q) ||
          (u.service || '').toLowerCase().includes(q)
      );
    }
    return list;
  }

  static async findById(id) {
    const user = store.users.find((u) => u.id === Number(id));
    return User.sanitize(user);
  }

  static async findByEmail(email) {
    const normalized = String(email || '').trim().toLowerCase();
    return store.users.find((u) => u.email.toLowerCase() === normalized) || null;
  }

  static async findByRole(roles) {
    const allowed = Array.isArray(roles) ? roles : [roles];
    return store.users.filter((u) => allowed.includes(u.role)).map(User.sanitize);
  }

  static async create({ nom, prenom, email, telephone = '', service = '', role, password }) {
    const normalizedEmail = String(email).trim().toLowerCase();
    if (await User.findByEmail(normalizedEmail)) {
      const err = new Error('Cet email est déjà utilisé.');
      err.code = 'DUPLICATE_EMAIL';
      throw err;
    }

    const resolvedRole = role || (store.users.length === 0 ? 'admin' : 'employe');
    const newUser = {
      id: nextId('users'),
      nom: String(nom).trim(),
      prenom: String(prenom).trim(),
      email: normalizedEmail,
      telephone: String(telephone).trim(),
      service: String(service).trim(),
      role: resolvedRole,
      mot_de_passe: hashPassword(password),
      created_at: new Date()
    };
    store.users.push(newUser);
    return User.sanitize(newUser);
  }

  static async updateProfile(id, { nom, prenom, email, telephone, service, password }) {
    const user = store.users.find((u) => u.id === Number(id));
    if (!user) return null;

    const normalizedEmail = String(email).trim().toLowerCase();
    const conflict = store.users.find(
      (u) => u.id !== user.id && u.email.toLowerCase() === normalizedEmail
    );
    if (conflict) {
      const err = new Error('Cet email est déjà utilisé par un autre compte.');
      err.code = 'DUPLICATE_EMAIL';
      throw err;
    }

    user.nom = String(nom).trim();
    user.prenom = String(prenom).trim();
    user.email = normalizedEmail;
    user.telephone = String(telephone || '').trim();
    user.service = String(service || '').trim();

    if (password && String(password).trim()) {
      user.mot_de_passe = hashPassword(password);
    }

    return User.sanitize(user);
  }

  static async updateRole(id, role) {
    const validRoles = ['employe', 'technicien', 'admin'];
    if (!validRoles.includes(role)) return null;
    const user = store.users.find((u) => u.id === Number(id));
    if (!user) return null;
    user.role = role;
    return User.sanitize(user);
  }

  static async delete(id) {
    const idx = store.users.findIndex((u) => u.id === Number(id));
    if (idx === -1) return false;
    store.users.splice(idx, 1);
    return true;
  }

  static verifyPassword(password, storedHash) {
    return verifyPassword(password, storedHash);
  }
}

module.exports = User;
