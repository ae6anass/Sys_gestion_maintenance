<?php $pageTitle = 'Historique Technique'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h4 fw-bold mb-0">
    <i class="bi bi-clock-history me-2"></i>Historique Technique : <?= $equipement ? e($equipement['nom']) : 'Équipement' ?>
  </h2>
  <a href="javascript:history.back()" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Retour
  </a>
</div>

<?php if ($equipement): ?>
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-wrap gap-4">
      <div><span class="text-muted small">N° Équipement :</span> <strong><?= e($equipement['numero_equipement']) ?></strong></div>
      <div><span class="text-muted small">Type :</span> <strong><?= e($equipement['type']) ?></strong></div>
      <div><span class="text-muted small">Marque :</span> <strong><?= e($equipement['marque']) ?></strong></div>
      <div>
        <span class="text-muted small">État actuel :</span>
        <span class="badge <?= e(etatBadgeClass($equipement['etat'])) ?>"><?= e($equipement['etat']) ?></span>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Date</th>
          <th>Panne signalée</th>
          <th>Diagnostic / Réparation</th>
          <th>Pièces remplacées</th>
          <th>Durée</th>
          <th>Technicien</th>
          <th>Statut</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($history)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4">Aucune intervention antérieure sur cet équipement.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($history as $h): ?>
          <tr>
            <td><?= e(formatDate($h['date_intervention'] ?? null)) ?></td>
            <td><?= e($h['panne_description']) ?></td>
            <td><?= e($h['description_reparation'] ?: '—') ?></td>
            <td><?= e($h['pieces_remplacees'] ?: 'Aucune') ?></td>
            <td><?= e($h['duree_reparation'] ?: '—') ?></td>
            <td><?= !empty($h['tech_prenom']) ? e($h['tech_prenom'] . ' ' . $h['tech_nom']) : '—' ?></td>
            <td>
              <span class="badge <?= e(statusBadgeClass($h['statut'])) ?>"><?= e($h['statut']) ?></span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
