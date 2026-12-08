<?php $pageTitle = 'Administration — Tableau de bord'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h2 class="h4 mb-0 fw-bold">Vue d'ensemble Administrateur</h2>
    <small class="text-muted">KPIs, fréquence des pannes et équipements les plus sollicités.</small>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/admin/pannes')) ?>" class="btn btn-outline-danger btn-sm"><i class="bi bi-kanban me-1"></i>Superviser pannes</a>
    <a href="<?= e(url('/admin/equipements')) ?>" class="btn btn-dark btn-sm"><i class="bi bi-plus-lg me-1"></i>Gérer équipements</a>
  </div>
</div>

<!-- KPIs -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><i class="bi bi-pc-display me-1"></i>Total équipements</div>
        <h3 class="mb-0 fw-bold"><?= (int)$stats['totalEquipements'] ?></h3>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card kpi-card border-start border-danger border-4 h-100">
      <div class="card-body">
        <div class="text-danger small fw-bold mb-1"><i class="bi bi-exclamation-octagon me-1"></i>Pannes actives</div>
        <h3 class="mb-0 fw-bold text-danger"><?= (int)$stats['pannesActives'] ?></h3>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card kpi-card border-start border-success border-4 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><i class="bi bi-check2-circle me-1"></i>Réparations terminées</div>
        <h3 class="mb-0 fw-bold text-success"><?= (int)$stats['reparationsTerminees'] ?></h3>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card kpi-card border-start border-primary border-4 h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><i class="bi bi-stopwatch me-1"></i>Temps moyen réparation</div>
        <h3 class="mb-0 fw-bold text-primary"><?= e($stats['avgDurationLabel']) ?></h3>
      </div>
    </div>
  </div>
</div>

<!-- Analytics row -->
<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white py-3 fw-bold">
        <i class="bi bi-bar-chart-line me-2 text-primary"></i>Fréquence des pannes par type d'équipement
      </div>
      <div class="card-body">
        <?php $maxType = max(1, ...(array_column($byType, 'count') ?: [1])); ?>
        <?php foreach ($byType as $item): ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between small mb-1">
              <span class="text-capitalize fw-semibold"><?= e($item['type']) ?></span>
              <span class="text-muted"><?= (int)$item['count'] ?> panne(s)</span>
            </div>
            <div class="bar-track">
              <div class="bar-fill bg-primary" style="width: <?= (int)round(($item['count'] / $maxType) * 100) ?>%"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white py-3 fw-bold">
        <i class="bi bi-calendar3 me-2 text-danger"></i>Pannes par mois
      </div>
      <div class="card-body">
        <?php $maxMonth = max(1, ...(array_column($byMonth, 'count') ?: [1])); ?>
        <?php foreach ($byMonth as $m): ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between small mb-1">
              <span class="text-capitalize fw-semibold"><?= e($m['label']) ?></span>
              <span class="text-muted"><?= (int)$m['count'] ?> panne(s)</span>
            </div>
            <div class="bar-track">
              <div class="bar-fill bg-danger" style="width: <?= (int)round(($m['count'] / $maxMonth) * 100) ?>%"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Problematic equipments & recent breakdowns -->
<div class="row g-4">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white py-3 fw-bold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-exclamation-diamond text-warning me-2"></i>Top équipements problématiques</span>
        <a href="<?= e(url('/admin/equipements')) ?>" class="btn btn-sm btn-outline-secondary">Tous</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Équipement</th>
              <th>État</th>
              <th class="text-center">Pannes</th>
              <th class="text-end">Historique</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($problematicEquipements as $eq): ?>
              <tr>
                <td>
                  <div class="fw-semibold"><?= e($eq['nom']) ?></div>
                  <small class="text-muted"><?= e($eq['numero']) ?></small>
                </td>
                <td>
                  <span class="badge <?= e(etatBadgeClass($eq['etat'])) ?>"><?= e($eq['etat']) ?></span>
                </td>
                <td class="text-center"><span class="badge bg-dark rounded-pill"><?= (int)$eq['count'] ?></span></td>
                <td class="text-end">
                  <a href="<?= e(url('/technicians/equipements/' . (int)$eq['id'] . '/historique')) ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-clock-history"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white py-3 fw-bold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-lightning-charge text-danger me-2"></i>Dernières pannes signalées</span>
        <a href="<?= e(url('/admin/pannes')) ?>" class="btn btn-sm btn-outline-secondary">Superviser</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Équipement</th>
              <th>Priorité</th>
              <th>Statut</th>
              <th>Technicien</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentPannes as $p): ?>
              <tr>
                <td>
                  <div class="fw-semibold"><?= e($p['equipement_nom']) ?></div>
                  <small class="text-muted"><?= e($p['description']) ?></small>
                </td>
                <td>
                  <span class="badge <?= e(priorityBadgeClass($p['priorite'])) ?>"><?= e($p['priorite']) ?></span>
                </td>
                <td><span class="badge bg-info text-dark"><?= e($p['statut']) ?></span></td>
                <td><?= !empty($p['tech_prenom']) ? e($p['tech_prenom'] . ' ' . $p['tech_nom']) : 'Non assigné' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
