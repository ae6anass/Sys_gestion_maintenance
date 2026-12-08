<?php $pageTitle = 'Administration — Supervision Pannes'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h2 class="h4 fw-bold mb-0">Supervision &amp; Affectation des Pannes</h2>
    <small class="text-muted">Consultez toutes les pannes et assignez un technicien.</small>
  </div>
  <a href="<?= e(url('/admin/historique')) ?>" class="btn btn-outline-secondary btn-sm">Historique complet</a>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" action="<?= e(url('/admin/pannes')) ?>" class="row g-3 align-items-end">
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
        <button type="submit" class="btn btn-primary w-100">Filtrer</button>
        <a href="<?= e(url('/admin/pannes')) ?>" class="btn btn-outline-secondary">Reset</a>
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
          <th>Panne &amp; Demandeur</th>
          <th>Priorité</th>
          <th>Statut</th>
          <th>Affectation Technicien</th>
          <th class="text-end">Liens</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pannes as $p): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($p['equipement_nom']) ?></div>
              <small class="text-muted"><?= e($p['numero_equipement']) ?></small>
            </td>
            <td>
              <div><?= e($p['description']) ?></div>
              <small class="text-muted">
                <?= e($p['demandeur_prenom'] . ' ' . $p['demandeur_nom']) ?> • <?= e(formatDate($p['date_signalement'] ?? null)) ?>
              </small>
            </td>
            <td>
              <span class="badge <?= e(priorityBadgeClass($p['priorite'])) ?>"><?= e($p['priorite']) ?></span>
            </td>
            <td>
              <span class="badge <?= e(statusBadgeClass($p['statut'])) ?>"><?= e($p['statut']) ?></span>
            </td>
            <td>
              <?php if (!in_array($p['statut'], ['réparée', 'non réparable'], true)): ?>
                <form method="POST" action="<?= e(url('/admin/pannes/' . (int)$p['id'] . '/assign')) ?>" class="d-flex gap-2">
                  <select name="technicien_id" class="form-select form-select-sm" style="min-width: 150px;" required>
                    <option value="">-- Choisir --</option>
                    <?php foreach ($techniciens as $t): ?>
                      <option value="<?= (int)$t['id'] ?>" <?= ((int)($p['technicien_id'] ?? 0) === (int)$t['id']) ? 'selected' : '' ?>>
                        <?= e($t['prenom'] . ' ' . $t['nom']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-sm btn-dark">Assigner</button>
                </form>
              <?php else: ?>
                <span class="text-muted small"><?= !empty($p['tech_prenom']) ? e($p['tech_prenom'] . ' ' . $p['tech_nom']) : '—' ?></span>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                <a href="<?= e(url('/technicians/equipements/' . (int)$p['equipement_id'] . '/historique')) ?>" class="btn btn-sm btn-outline-secondary" title="Historique">
                  <i class="bi bi-clock-history"></i>
                </a>
                <?php if (!empty($p['intervention_id'])): ?>
                  <a href="<?= e(url('/technicians/interventions/' . (int)$p['intervention_id'])) ?>" class="btn btn-sm btn-outline-primary" title="Rapport intervention">
                    <i class="bi bi-file-earmark-text"></i>
                  </a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
