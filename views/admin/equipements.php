<?php $pageTitle = 'Administration — Équipements'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h4 fw-bold mb-0">Parc des Équipements</h2>
  <a href="<?= e(url('/admin/dashboard')) ?>" class="btn btn-outline-secondary btn-sm">Tableau de bord</a>
</div>

<div class="row g-4">
  <!-- Add / Edit Form -->
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3 fw-bold">
        <i class="bi bi-<?= $editEquipement ? 'pencil-square' : 'plus-circle' ?> me-2 text-primary"></i>
        <?= $editEquipement ? 'Modifier un équipement' : 'Ajouter un équipement' ?>
      </div>
      <div class="card-body">
        <form method="POST" action="<?= e(url($editEquipement ? '/admin/equipements/' . (int)$editEquipement['id'] : '/admin/equipements')) ?>">
          <div class="mb-3">
            <label class="form-label small fw-bold">N° Équipement</label>
            <input name="numero_equipement" class="form-control" placeholder="EQ-2026-099" value="<?= e($editEquipement['numero_equipement'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Nom</label>
            <input name="nom" class="form-control" placeholder="Imprimante Canon" value="<?= e($editEquipement['nom'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Type</label>
            <select name="type" class="form-select" required>
              <?php $eqTypes = ['ordinateur', 'imprimante', 'climatisation', 'machine industrielle', 'véhicule']; ?>
              <?php foreach ($eqTypes as $t): ?>
                <option value="<?= e($t) ?>" <?= ($editEquipement && $editEquipement['type'] === $t) ? 'selected' : '' ?>><?= e($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Marque</label>
            <input name="marque" class="form-control" placeholder="HP, Dell, Daikin..." value="<?= e($editEquipement['marque'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Date d'achat</label>
            <input name="date_achat" type="date" class="form-control" value="<?= e($editEquipement['date_achat'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">État</label>
            <select name="etat" class="form-select">
              <?php foreach (['fonctionnel', 'en panne', 'en maintenance', 'hors service'] as $st): ?>
                <option value="<?= e($st) ?>" <?= ($editEquipement && $editEquipement['etat'] === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary">
              <?= $editEquipement ? 'Mettre à jour' : 'Ajouter l’équipement' ?>
            </button>
            <?php if ($editEquipement): ?>
              <a href="<?= e(url('/admin/equipements')) ?>" class="btn btn-outline-secondary btn-sm">Annuler la modification</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Search + List -->
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <form method="GET" action="<?= e(url('/admin/equipements')) ?>" class="row g-2 align-items-end">
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted">Recherche</label>
            <input name="q" class="form-control" placeholder="Nom, numéro, marque..." value="<?= e($filters['q']) ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted">Type</label>
            <select name="type" class="form-select">
              <option value="">Tous</option>
              <?php foreach ($types as $t): ?>
                <option value="<?= e($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted">État</label>
            <select name="etat" class="form-select">
              <option value="">Tous</option>
              <?php foreach (['fonctionnel', 'en panne', 'en maintenance', 'hors service'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $filters['etat'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-dark"><i class="bi bi-search"></i></button>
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
              <th>Type / Marque</th>
              <th>État</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($equipements)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Aucun équipement trouvé.</td></tr>
            <?php endif; ?>
            <?php foreach ($equipements as $eq): ?>
              <tr>
                <td>
                  <div class="fw-semibold"><?= e($eq['nom']) ?></div>
                  <small class="text-muted"><?= e($eq['numero_equipement']) ?></small>
                </td>
                <td>
                  <span class="text-capitalize"><?= e($eq['type']) ?></span>
                  <div class="small text-muted"><?= e($eq['marque'] ?: '—') ?></div>
                </td>
                <td>
                  <span class="badge <?= e(etatBadgeClass($eq['etat'])) ?>"><?= e($eq['etat']) ?></span>
                </td>
                <td class="text-end">
                  <div class="d-inline-flex gap-1">
                    <a href="<?= e(url('/technicians/equipements/' . (int)$eq['id'] . '/historique')) ?>" class="btn btn-sm btn-outline-secondary" title="Historique">
                      <i class="bi bi-clock-history"></i>
                    </a>
                    <a href="<?= e(url('/admin/equipements?edit=' . (int)$eq['id'])) ?>" class="btn btn-sm btn-outline-primary" title="Modifier">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <form method="POST" action="<?= e(url('/admin/equipements/' . (int)$eq['id'] . '/delete')) ?>" class="d-inline" data-confirm="Supprimer cet équipement ainsi que son historique associé ?">
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                        <i class="bi bi-trash"></i>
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
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
