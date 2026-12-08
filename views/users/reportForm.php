<?php $pageTitle = 'Signaler une panne'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="h4 fw-bold mb-0">Déclarer une nouvelle panne</h2>
      <a href="<?= e(url('/users/pannes')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Mes demandes
      </a>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('/users/pannes')) ?>">
          <div class="row g-3">
            <div class="col-md-8">
              <label for="equipement_id" class="form-label fw-bold">Équipement concerné</label>
              <select id="equipement_id" name="equipement_id" class="form-select" required>
                <option value="">-- Sélectionner un équipement --</option>
                <?php foreach ($equipements as $eq): ?>
                  <option value="<?= (int)$eq['id'] ?>">
                    <?= e($eq['nom']) ?> (<?= e($eq['numero_equipement']) ?>) — <?= e($eq['etat']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label for="priorite" class="form-label fw-bold">Priorité</label>
              <select id="priorite" name="priorite" class="form-select">
                <option value="faible">Faible</option>
                <option value="moyenne" selected>Moyenne</option>
                <option value="urgente">Urgente</option>
              </select>
            </div>
            <div class="col-12">
              <label for="description" class="form-label fw-bold">Description du problème</label>
              <textarea id="description" name="description" rows="4" class="form-control" placeholder="Décrivez les symptômes observés, messages d'erreur, localisation..." required></textarea>
            </div>
          </div>

          <div class="mt-4 d-flex justify-content-end gap-2">
            <a href="<?= e(url('/users/dashboard')) ?>" class="btn btn-outline-secondary">Annuler</a>
            <button type="submit" class="btn btn-danger px-4">
              <i class="bi bi-send me-1"></i>Envoyer le signalement
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
