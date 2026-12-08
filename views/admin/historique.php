<?php $pageTitle = 'Administration — Historique Global'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<?php
$exportQuery = http_build_query([
    'technicien_id' => $filters['technicien_id'],
    'statut'        => $filters['statut'],
    'q'             => $filters['q'],
]);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h2 class="h4 fw-bold mb-0">Historique Global des Interventions</h2>
    <small class="text-muted">Journal complet des réparations effectuées par les techniciens.</small>
  </div>
  <a href="<?= e(url('/admin/historique/export?' . $exportQuery)) ?>" class="btn btn-success btn-sm">
    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter CSV
  </a>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" action="<?= e(url('/admin/historique')) ?>" class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-bold text-muted">Recherche</label>
        <input name="q" class="form-control" placeholder="Équipement, panne, pièce..." value="<?= e($filters['q']) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-bold text-muted">Technicien</label>
        <select name="technicien_id" class="form-select">
          <option value="">Tous</option>
          <?php foreach ($techniciens as $t): ?>
            <option value="<?= (int)$t['id'] ?>" <?= (string)$filters['technicien_id'] === (string)$t['id'] ? 'selected' : '' ?>>
              <?= e($t['prenom'] . ' ' . $t['nom']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-bold text-muted">Statut</label>
        <select name="statut" class="form-select">
          <option value="">Tous</option>
          <option value="en cours" <?= $filters['statut'] === 'en cours' ? 'selected' : '' ?>>En cours</option>
          <option value="en réparation" <?= $filters['statut'] === 'en réparation' ? 'selected' : '' ?>>En réparation</option>
          <option value="réparée" <?= $filters['statut'] === 'réparée' ? 'selected' : '' ?>>Réparée</option>
          <option value="non réparable" <?= $filters['statut'] === 'non réparable' ? 'selected' : '' ?>>Non réparable</option>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary w-100">Filtrer</button>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Date</th>
          <th>Équipement</th>
          <th>Panne &amp; Diagnostic</th>
          <th>Pièces &amp; Durée</th>
          <th>Technicien</th>
          <th>Statut</th>
          <th class="text-end">Fiche</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($history)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Aucune intervention trouvée.</td></tr>
        <?php endif; ?>
        <?php foreach ($history as $h): ?>
          <tr>
            <td><?= e(formatDate($h['date_intervention'] ?? null)) ?></td>
            <td>
              <div class="fw-semibold"><?= e($h['equipement_nom']) ?></div>
              <small class="text-muted"><?= e($h['numero_equipement'] ?? '') ?></small>
            </td>
            <td>
              <div class="fw-semibold"><?= e($h['panne_description']) ?></div>
              <small class="text-muted"><?= e($h['description_reparation'] ?: 'En cours') ?></small>
            </td>
            <td>
              <div><?= e($h['pieces_remplacees'] ?: 'Aucune') ?></div>
              <small class="text-muted"><?= e($h['duree_reparation'] ?: '—') ?></small>
            </td>
            <td><?= !empty($h['tech_prenom']) ? e($h['tech_prenom'] . ' ' . $h['tech_nom']) : '—' ?></td>
            <td>
              <span class="badge <?= e(statusBadgeClass($h['statut'])) ?>"><?= e($h['statut']) ?></span>
            </td>
            <td class="text-end">
              <a href="<?= e(url('/technicians/interventions/' . (int)$h['id'])) ?>" class="btn btn-sm btn-outline-primary">Ouvrir</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
