<?php $pageTitle = 'Administration — Utilisateurs & Rôles'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h2 class="h4 fw-bold mb-0">Gestion des Utilisateurs</h2>
    <small class="text-muted">Promouvoir un compte en Technicien ou Administrateur, ou filtrer par rôle.</small>
  </div>
  <span class="badge bg-dark rounded-pill"><?= count($users) ?> compte(s)</span>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" action="<?= e(url('/admin/users')) ?>" class="row g-3 align-items-end">
      <div class="col-md-5">
        <label class="form-label small fw-bold text-muted">Recherche</label>
        <input name="q" class="form-control" placeholder="Nom, email, service..." value="<?= e($filters['q']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-bold text-muted">Rôle</label>
        <select name="role" class="form-select">
          <option value="">Tous les rôles</option>
          <option value="employe" <?= $filters['role'] === 'employe' ? 'selected' : '' ?>>Employé</option>
          <option value="technicien" <?= $filters['role'] === 'technicien' ? 'selected' : '' ?>>Technicien</option>
          <option value="admin" <?= $filters['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary w-100">Filtrer</button>
        <a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline-secondary">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Utilisateur</th>
          <th>Service &amp; Contact</th>
          <th>Rôle actuel</th>
          <th>Modifier rôle</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($u['prenom'] . ' ' . $u['nom']) ?></div>
              <small class="text-muted"><?= e($u['email']) ?></small>
            </td>
            <td>
              <div><?= e($u['service'] ?: '—') ?></div>
              <small class="text-muted"><?= e($u['telephone'] ?? '') ?></small>
            </td>
            <td>
              <span class="badge <?= e(roleBadgeClass($u['role'])) ?>"><?= e($u['role']) ?></span>
            </td>
            <td>
              <form method="POST" action="<?= e(url('/admin/users/' . (int)$u['id'] . '/role')) ?>" class="d-flex gap-2">
                <select name="role" class="form-select form-select-sm" style="max-width: 150px;">
                  <option value="employe" <?= $u['role'] === 'employe' ? 'selected' : '' ?>>Employé</option>
                  <option value="technicien" <?= $u['role'] === 'technicien' ? 'selected' : '' ?>>Technicien</option>
                  <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary">Appliquer</button>
              </form>
            </td>
            <td class="text-end">
              <?php if ($currentUser && (int)$currentUser['id'] !== (int)$u['id']): ?>
                <form method="POST" action="<?= e(url('/admin/users/' . (int)$u['id'] . '/delete')) ?>" class="d-inline" data-confirm="Supprimer ce compte utilisateur ?">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              <?php else: ?>
                <span class="badge bg-light text-muted border">Session active</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
