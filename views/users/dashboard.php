<?php $pageTitle = 'Espace Employé — Tableau de bord'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="h4 mb-0 fw-bold">Tableau de bord Employé</h2>
    <small class="text-muted">Suivez vos demandes de maintenance et signalez rapidement un incident.</small>
  </div>
  <a href="<?= e(url('/users/pannes/new')) ?>" class="btn btn-danger btn-sm">
    <i class="bi bi-plus-circle me-1"></i>Signaler une panne
  </a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><i class="bi bi-collection me-1"></i>Total déclarées</div>
        <h3 class="mb-0 fw-bold"><?= (int)$stats['total'] ?></h3>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card kpi-card border-start border-warning border-4 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><i class="bi bi-hourglass-split me-1"></i>En attente</div>
        <h3 class="mb-0 fw-bold text-warning"><?= (int)$stats['enAttente'] ?></h3>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card kpi-card border-start border-primary border-4 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><i class="bi bi-tools me-1"></i>En réparation</div>
        <h3 class="mb-0 fw-bold text-primary"><?= (int)$stats['enCours'] ?></h3>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card kpi-card border-start border-success border-4 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><i class="bi bi-check-circle-fill me-1"></i>Clôturées</div>
        <h3 class="mb-0 fw-bold text-success"><?= (int)$stats['terminees'] ?></h3>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
    <span class="fw-bold"><i class="bi bi-activity text-danger me-2"></i>Mes demandes actives</span>
    <a href="<?= e(url('/users/pannes')) ?>" class="btn btn-sm btn-outline-secondary">Voir tout</a>
  </div>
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
          <th class="text-end">Détail</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($activePannes)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4">Aucune demande active en cours.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($activePannes as $p): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($p['equipement_nom']) ?></div>
              <small class="text-muted"><?= e($p['numero_equipement']) ?></small>
            </td>
            <td><?= e($p['description']) ?></td>
            <td>
              <span class="badge <?= e(priorityBadgeClass($p['priorite'])) ?>"><?= e($p['priorite']) ?></span>
            </td>
            <td><span class="badge bg-info text-dark"><?= e($p['statut']) ?></span></td>
            <td><?= !empty($p['tech_prenom']) ? e($p['tech_prenom'] . ' ' . $p['tech_nom']) : 'En attente' ?></td>
            <td><?= e(formatDate($p['date_signalement'] ?? null)) ?></td>
            <td class="text-end">
              <a href="<?= e(url('/users/pannes/' . (int)$p['id'])) ?>" class="btn btn-sm btn-outline-primary">Voir</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
