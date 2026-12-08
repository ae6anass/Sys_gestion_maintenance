<?php $pageTitle = 'File des Pannes — Technicien'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h4 fw-bold mb-0">Liste Complète des Pannes</h2>
  <a href="<?= e(url('/technicians/dashboard')) ?>" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Retour
  </a>
</div>

<!-- Filtres -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" action="<?= e(url('/technicians/pannes')) ?>" class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-bold text-muted">Priorité</label>
        <select name="priorite" class="form-select">
          <option value="">Toutes les priorités</option>
          <option value="urgente" <?= $filters['priorite'] === 'urgente' ? 'selected' : '' ?>>Urgente</option>
          <option value="moyenne" <?= $filters['priorite'] === 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
          <option value="faible" <?= $filters['priorite'] === 'faible' ? 'selected' : '' ?>>Faible</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-bold text-muted">Statut</label>
        <select name="statut" class="form-select">
          <option value="">Tous les statuts</option>
          <option value="signalée" <?= $filters['statut'] === 'signalée' ? 'selected' : '' ?>>Signalée</option>
          <option value="en cours" <?= $filters['statut'] === 'en cours' ? 'selected' : '' ?>>En cours</option>
          <option value="en réparation" <?= $filters['statut'] === 'en réparation' ? 'selected' : '' ?>>En réparation</option>
          <option value="réparée" <?= $filters['statut'] === 'réparée' ? 'selected' : '' ?>>Réparée</option>
          <option value="non réparable" <?= $filters['statut'] === 'non réparable' ? 'selected' : '' ?>>Non réparable</option>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary w-100">
          <i class="bi bi-search me-1"></i>Filtrer
        </button>
        <a href="<?= e(url('/technicians/pannes')) ?>" class="btn btn-outline-secondary">Réinitialiser</a>
      </div>
    </form>
  </div>
</div>

<!-- Tableau -->
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Équipement</th>
          <th>Description</th>
          <th>Priorité</th>
          <th>Statut</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($unassignedPannes) && empty($myInterventions)): ?>
          <tr>
            <td colspan="5" class="text-center text-muted py-4">Aucune panne trouvée avec ces filtres.</td>
          </tr>
        <?php endif; ?>

        <?php foreach ($unassignedPannes as $p): ?>
          <tr>
            <td class="fw-semibold"><?= e($p['equipement_nom'] ?: 'Équipement #' . $p['equipement_id']) ?></td>
            <td><?= e($p['description']) ?></td>
            <td>
              <span class="badge <?= e(priorityBadgeClass($p['priorite'])) ?>"><?= e($p['priorite']) ?></span>
            </td>
            <td><span class="badge bg-secondary"><?= e($p['statut']) ?></span></td>
            <td class="text-end">
              <div class="d-inline-flex gap-2">
                <?php if (!empty($p['equipement_id'])): ?>
                  <a href="<?= e(url('/technicians/equipements/' . (int)$p['equipement_id'] . '/historique')) ?>" class="btn btn-sm btn-outline-secondary" title="Historique">
                    <i class="bi bi-clock-history"></i>
                  </a>
                <?php endif; ?>
                <form action="<?= e(url('/technicians/pannes/' . (int)$p['id'] . '/accept')) ?>" method="POST" class="d-inline">
                  <button class="btn btn-sm btn-success">
                    <i class="bi bi-check-lg me-1"></i>Accepter
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>

        <?php foreach ($myInterventions as $i): ?>
          <tr>
            <td class="fw-semibold"><?= e($i['equipement_nom'] ?: 'Équipement #' . $i['equipement_id']) ?></td>
            <td><?= e($i['panne_description']) ?></td>
            <td>
              <span class="badge <?= e(priorityBadgeClass($i['priorite'])) ?>"><?= e($i['priorite']) ?></span>
            </td>
            <td>
              <span class="badge <?= e(statusBadgeClass($i['statut'])) ?>"><?= e($i['statut']) ?></span>
            </td>
            <td class="text-end">
              <div class="d-inline-flex gap-2">
                <?php if (!empty($i['equipement_id'])): ?>
                  <a href="<?= e(url('/technicians/equipements/' . (int)$i['equipement_id'] . '/historique')) ?>" class="btn btn-sm btn-outline-secondary" title="Historique">
                    <i class="bi bi-clock-history"></i>
                  </a>
                <?php endif; ?>
                <a href="<?= e(url('/technicians/interventions/' . (int)$i['id'])) ?>" class="btn btn-sm btn-primary">
                  <i class="bi bi-file-earmark-text me-1"></i>Fiche intervention
                </a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
