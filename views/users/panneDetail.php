<?php $pageTitle = 'Détail de la panne #' . (int)$panne['id']; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h4 fw-bold mb-0">Demande #<?= (int)$panne['id'] ?> — <?= e($panne['equipement_nom']) ?></h2>
  <a href="<?= e(url('/users/pannes')) ?>" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Retour
  </a>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white fw-bold py-3">Informations sur la panne</div>
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-sm-4 text-muted">Équipement</dt>
          <dd class="col-sm-8 fw-semibold"><?= e($panne['equipement_nom']) ?> (<?= e($panne['numero_equipement']) ?>)</dd>

          <dt class="col-sm-4 text-muted">Type / Marque</dt>
          <dd class="col-sm-8"><?= e($panne['equipement_type']) ?> — <?= e($panne['equipement_marque'] ?: '—') ?></dd>

          <dt class="col-sm-4 text-muted">Priorité</dt>
          <dd class="col-sm-8">
            <span class="badge <?= e(priorityBadgeClass($panne['priorite'])) ?>"><?= e($panne['priorite']) ?></span>
          </dd>

          <dt class="col-sm-4 text-muted">Statut actuel</dt>
          <dd class="col-sm-8">
            <span class="badge <?= e(statusBadgeClass($panne['statut'])) ?>"><?= e($panne['statut']) ?></span>
          </dd>

          <dt class="col-sm-4 text-muted">Signalée le</dt>
          <dd class="col-sm-8"><?= e(formatDate($panne['date_signalement'] ?? null, true)) ?></dd>

          <dt class="col-sm-4 text-muted">Description</dt>
          <dd class="col-sm-8"><?= e($panne['description']) ?></dd>
        </dl>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white fw-bold py-3">Suivi technique &amp; Intervention</div>
      <div class="card-body">
        <?php if (empty($panne['intervention_id'])): ?>
          <div class="text-center text-muted py-4">
            <i class="bi bi-hourglass-split fs-2 d-block mb-2"></i>
            En attente de prise en charge par un technicien.
          </div>
        <?php else: ?>
          <dl class="row mb-0">
            <dt class="col-sm-4 text-muted">Technicien</dt>
            <dd class="col-sm-8 fw-semibold"><?= !empty($panne['tech_prenom']) ? e($panne['tech_prenom'] . ' ' . $panne['tech_nom']) : 'Assigné' ?></dd>

            <dt class="col-sm-4 text-muted">Date intervention</dt>
            <dd class="col-sm-8"><?= e(formatDate($panne['date_intervention'] ?? null, true)) ?></dd>

            <dt class="col-sm-4 text-muted">Durée</dt>
            <dd class="col-sm-8"><?= e($panne['duree_reparation'] ?: '—') ?></dd>

            <dt class="col-sm-4 text-muted">Pièces remplacées</dt>
            <dd class="col-sm-8"><?= e($panne['pieces_remplacees'] ?: 'Aucune') ?></dd>

            <dt class="col-sm-4 text-muted">Compte-rendu</dt>
            <dd class="col-sm-8"><?= e($panne['description_reparation'] ?: 'Diagnostic en cours...') ?></dd>
          </dl>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
