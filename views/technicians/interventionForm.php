<?php $pageTitle = "Rapport d'Intervention #" . (int)$intervention['id']; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h4 fw-bold mb-0">Rapport d'Intervention #<?= (int)$intervention['id'] ?></h2>
  <div class="d-flex gap-2">
    <?php if (!empty($intervention['equipement_id'])): ?>
      <a href="<?= e(url('/technicians/equipements/' . (int)$intervention['equipement_id'] . '/historique')) ?>" class="btn btn-outline-info btn-sm">
        <i class="bi bi-clock-history me-1"></i>Historique équipement
      </a>
    <?php endif; ?>
    <a href="<?= e(url('/technicians/dashboard')) ?>" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
  </div>
</div>

<!-- Détails de la panne -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <h5 class="card-title fw-bold"><?= e($intervention['equipement_nom'] ?: 'Équipement #' . $intervention['equipement_id']) ?></h5>
    <p class="mb-1"><strong>Problème signalé :</strong> <?= e($intervention['panne_description']) ?></p>
    <p class="mb-0 text-muted small">
      Priorité : <strong class="text-uppercase"><?= e($intervention['priorite']) ?></strong> |
      Signalé le : <?= e(formatDate($intervention['date_signalement'] ?? null, true)) ?>
    </p>
  </div>
</div>

<!-- Formulaire technique -->
<form action="<?= e(url('/technicians/interventions/' . (int)$intervention['id'])) ?>" method="POST" class="card border-0 shadow-sm p-4">
  <input type="hidden" name="panne_id" value="<?= (int)$intervention['panne_id'] ?>">
  <input type="hidden" name="equipement_id" value="<?= e($intervention['equipement_id'] ?? '') ?>">

  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label fw-bold">Date d'intervention</label>
      <input type="datetime-local" name="date_intervention" class="form-control" required
             value="<?= e(formatDatetimeLocal($intervention['date_intervention'] ?? null)) ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label fw-bold">Statut de la réparation</label>
      <select name="statut" class="form-select" required>
        <option value="en cours" <?= $intervention['statut'] === 'en cours' ? 'selected' : '' ?>>En cours</option>
        <option value="en réparation" <?= $intervention['statut'] === 'en réparation' ? 'selected' : '' ?>>En réparation</option>
        <option value="réparée" <?= $intervention['statut'] === 'réparée' ? 'selected' : '' ?>>Réparée</option>
        <option value="non réparable" <?= $intervention['statut'] === 'non réparable' ? 'selected' : '' ?>>Non réparable</option>
      </select>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-bold">Durée de réparation</label>
      <input type="text" name="duree_reparation" class="form-control" placeholder="ex: 2h30"
             value="<?= e($intervention['duree_reparation'] ?? '') ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label fw-bold">Pièces remplacées</label>
      <input type="text" name="pieces_remplacees" class="form-control" placeholder="ex: Alimentation ATX, Ventilateur"
             value="<?= e($intervention['pieces_remplacees'] ?? '') ?>">
    </div>

    <div class="col-12">
      <label class="form-label fw-bold">Description de la réparation effectuée</label>
      <textarea name="description_reparation" rows="4" class="form-control" required
                placeholder="Détails du diagnostic et des opérations réalisées..."><?= e($intervention['description_reparation'] ?? '') ?></textarea>
    </div>
  </div>

  <div class="mt-4 text-end">
    <button type="submit" class="btn btn-primary px-4">
      <i class="bi bi-save me-1"></i>Enregistrer l'intervention
    </button>
  </div>
</form>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
