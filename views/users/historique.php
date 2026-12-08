<?php $pageTitle = 'Mon historique de réparations'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h2 class="h4 fw-bold mb-0">Historique personnel</h2>
    <small class="text-muted">Demandes clôturées (réparées ou classées non réparables).</small>
  </div>
  <a href="<?= e(url('/users/pannes')) ?>" class="btn btn-outline-secondary btn-sm">Toutes mes demandes</a>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Équipement</th>
          <th>Problème signalé</th>
          <th>Compte-rendu réparation</th>
          <th>Technicien</th>
          <th>Durée</th>
          <th>Statut</th>
          <th class="text-end">Détail</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pannes)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4">Aucune demande clôturée pour le moment.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($pannes as $p): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($p['equipement_nom']) ?></div>
              <small class="text-muted"><?= e($p['numero_equipement']) ?></small>
            </td>
            <td><?= e($p['description']) ?></td>
            <td><?= e($p['description_reparation'] ?: '—') ?></td>
            <td><?= !empty($p['tech_prenom']) ? e($p['tech_prenom'] . ' ' . $p['tech_nom']) : '—' ?></td>
            <td><?= e($p['duree_reparation'] ?: '—') ?></td>
            <td>
              <span class="badge <?= e($p['statut'] === 'réparée' ? 'bg-success' : 'bg-dark') ?>"><?= e($p['statut']) ?></span>
            </td>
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
