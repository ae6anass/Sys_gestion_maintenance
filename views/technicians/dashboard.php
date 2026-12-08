<?php $pageTitle = 'Espace Technicien — Tableau de bord'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="h4 mb-0 fw-bold">Tableau de bord Technicien</h2>
    <small class="text-muted">Consultez les pannes en attente et vos interventions assignées.</small>
  </div>
  <a href="<?= e(url('/technicians/pannes')) ?>" class="btn btn-primary btn-sm">
    <i class="bi bi-funnel me-1"></i>Filtrer les pannes
  </a>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><i class="bi bi-inbox me-1"></i>En attente</div>
        <h3 class="mb-0 fw-bold"><?= (int)$stats['disponibles'] ?></h3>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card kpi-card border-start border-danger border-4 h-100">
      <div class="card-body">
        <div class="text-danger small fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Urgentes</div>
        <h3 class="mb-0 fw-bold text-danger"><?= (int)$stats['urgentes'] ?></h3>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card kpi-card border-start border-warning border-4 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><i class="bi bi-gear-wide-connected me-1"></i>En cours</div>
        <h3 class="mb-0 fw-bold text-warning"><?= (int)$stats['enCours'] ?></h3>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card kpi-card border-start border-success border-4 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><i class="bi bi-check-circle-fill me-1"></i>Réparées</div>
        <h3 class="mb-0 fw-bold text-success"><?= (int)$stats['terminees'] ?></h3>
      </div>
    </div>
  </div>
</div>

<!-- Pannes à accepter -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
    <span class="fw-bold"><i class="bi bi-bell-fill text-warning me-2"></i>Pannes signalées à prendre en charge</span>
    <span class="badge bg-secondary rounded-pill"><?= count($unassignedPannes) ?></span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Équipement</th>
          <th>Description</th>
          <th>Demandeur</th>
          <th>Priorité</th>
          <th>Date</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($unassignedPannes)): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">
              <i class="bi bi-check2-all fs-4 d-block mb-1"></i>Aucune nouvelle panne en attente.
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($unassignedPannes as $p): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($p['equipement_nom'] ?: 'Équipement #' . $p['equipement_id']) ?></div>
              <small class="text-muted"><?= e($p['numero_equipement'] ?? '') ?></small>
            </td>
            <td><?= e($p['description']) ?></td>
            <td>
              <small><?= !empty($p['demandeur_prenom']) ? e($p['demandeur_prenom'] . ' ' . $p['demandeur_nom']) : 'Employé' ?></small><br>
              <span class="badge bg-light text-dark border"><?= e($p['service'] ?: '—') ?></span>
            </td>
            <td>
              <span class="badge <?= e(priorityBadgeClass($p['priorite'])) ?>">
                <?= e(mb_strtoupper($p['priorite'])) ?>
              </span>
            </td>
            <td><?= e(formatDate($p['date_signalement'] ?? null)) ?></td>
            <td class="text-end">
              <div class="d-inline-flex gap-2">
                <?php if (!empty($p['equipement_id'])): ?>
                  <a href="<?= e(url('/technicians/equipements/' . (int)$p['equipement_id'] . '/historique')) ?>" class="btn btn-sm btn-outline-secondary" title="Historique équipement">
                    <i class="bi bi-clock-history"></i>
                  </a>
                <?php endif; ?>
                <form action="<?= e(url('/technicians/pannes/' . (int)$p['id'] . '/accept')) ?>" method="POST">
                  <button type="submit" class="btn btn-sm btn-success">
                    <i class="bi bi-check-lg me-1"></i>Accepter
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Mes interventions -->
<div class="card border-0 shadow-sm">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
    <span class="fw-bold"><i class="bi bi-tools text-primary me-2"></i>Mes interventions assignées</span>
    <span class="badge bg-primary rounded-pill"><?= count($myInterventions) ?></span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Équipement</th>
          <th>Problème</th>
          <th>Priorité</th>
          <th>Statut</th>
          <th>Durée</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($myInterventions)): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">Aucune intervention assignée pour le moment.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($myInterventions as $i): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($i['equipement_nom'] ?: 'Équipement #' . $i['equipement_id']) ?></div>
              <small class="text-muted"><?= e($i['numero_equipement'] ?? '') ?></small>
            </td>
            <td><?= e($i['panne_description']) ?></td>
            <td>
              <span class="badge <?= e(priorityBadgeClass($i['priorite'])) ?>"><?= e($i['priorite']) ?></span>
            </td>
            <td>
              <span class="badge <?= e(statusBadgeClass($i['statut'])) ?>"><?= e($i['statut']) ?></span>
            </td>
            <td><?= e($i['duree_reparation'] ?: '—') ?></td>
            <td class="text-end">
              <div class="d-inline-flex gap-2">
                <?php if (!empty($i['equipement_id'])): ?>
                  <a href="<?= e(url('/technicians/equipements/' . (int)$i['equipement_id'] . '/historique')) ?>" class="btn btn-sm btn-outline-secondary" title="Historique équipement">
                    <i class="bi bi-clock-history"></i>
                  </a>
                <?php endif; ?>
                <a href="<?= e(url('/technicians/interventions/' . (int)$i['id'])) ?>" class="btn btn-sm btn-primary">
                  <i class="bi bi-pencil-square me-1"></i>Rapport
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
