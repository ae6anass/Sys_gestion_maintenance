<?php $pageTitle = 'Mes demandes de maintenance'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h4 fw-bold mb-0">Suivi de mes pannes</h2>
  <a href="<?= e(url('/users/pannes/new')) ?>" class="btn btn-danger btn-sm">
    <i class="bi bi-plus-circle me-1"></i>Signaler une panne
  </a>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" action="<?= e(url('/users/pannes')) ?>" class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-bold text-muted">Priorité</label>
        <select name="priorite" class="form-select">
          <option value="">Toutes</option>
          <option value="urgente" <?= $filters['priorite'] === 'urgente' ? 'selected' : '' ?>>Urgente</option>
          <option value="moyenne" <?= $filters['priorite'] === 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
          <option value="faible" <?= $filters['priorite'] === 'faible' ? 'selected' : '' ?>>Faible</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-bold text-muted">Statut</label>
        <select name="statut" class="form-select">
          <option value="">Tous</option>
          <option value="signalée" <?= $filters['statut'] === 'signalée' ? 'selected' : '' ?>>Signalée</option>
          <option value="en cours" <?= $filters['statut'] === 'en cours' ? 'selected' : '' ?>>En cours</option>
          <option value="en réparation" <?= $filters['statut'] === 'en réparation' ? 'selected' : '' ?>>En réparation</option>
          <option value="réparée" <?= $filters['statut'] === 'réparée' ? 'selected' : '' ?>>Réparée</option>
          <option value="non réparable" <?= $filters['statut'] === 'non réparable' ? 'selected' : '' ?>>Non réparable</option>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filtrer</button>
        <a href="<?= e(url('/users/pannes')) ?>" class="btn btn-outline-secondary">Réinitialiser</a>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Équipement</th>
          <th>Description</th>
          <th>Priorité</th>
          <th>Statut</th>
          <th>Technicien</th>
          <th>Date</th>
          <th class="text-end">Détails</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pannes)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4">Aucune demande trouvée.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($pannes as $p): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($p['equipement_nom']) ?></div>
              <small class="text-muted"><?= e($p['numero_equipement']) ?></small>
            </td>
            <td><?= e($p['description']) ?></td>
            <td>
              <span class="badge <?= e(priorityBadgeClass($p['priorite'])) ?>"><?= e($p['priorite']) ?></span>
            </td>
            <td>
              <span class="badge <?= e(statusBadgeClass($p['statut'])) ?>"><?= e($p['statut']) ?></span>
            </td>
            <td><?= !empty($p['tech_prenom']) ? e($p['tech_prenom'] . ' ' . $p['tech_nom']) : '—' ?></td>
            <td><?= e(formatDate($p['date_signalement'] ?? null)) ?></td>
            <td class="text-end">
              <a href="<?= e(url('/users/pannes/' . (int)$p['id'])) ?>" class="btn btn-sm btn-outline-primary">Fiche</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
