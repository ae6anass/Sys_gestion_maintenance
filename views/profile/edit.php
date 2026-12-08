<?php $pageTitle = 'Mon Profil'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-person-gear me-2 text-primary"></i>Informations personnelles</span>
        <span class="badge bg-secondary text-uppercase"><?= e($user['role']) ?></span>
      </div>
      <div class="card-body p-4">
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('/profile')) ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="nom" class="form-label fw-semibold">Nom</label>
              <input id="nom" name="nom" class="form-control" value="<?= e($user['nom']) ?>" required>
            </div>
            <div class="col-md-6">
              <label for="prenom" class="form-label fw-semibold">Prénom</label>
              <input id="prenom" name="prenom" class="form-control" value="<?= e($user['prenom']) ?>" required>
            </div>
            <div class="col-md-6">
              <label for="telephone" class="form-label fw-semibold">Téléphone</label>
              <input id="telephone" name="telephone" class="form-control" value="<?= e($user['telephone'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label for="service" class="form-label fw-semibold">Service</label>
              <input id="service" name="service" class="form-control" value="<?= e($user['service'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label for="email" class="form-label fw-semibold">Email</label>
              <input id="email" name="email" type="email" class="form-control" value="<?= e($user['email']) ?>" required>
            </div>
            <div class="col-md-6">
              <label for="password" class="form-label fw-semibold">Nouveau mot de passe <span class="text-muted fw-normal">(facultatif)</span></label>
              <div class="input-group">
                <input id="password" name="password" type="password" class="form-control" placeholder="Laisser vide pour conserver">
                <button type="button" class="btn btn-outline-secondary" data-toggle-password="password" aria-label="Afficher le mot de passe">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>
          </div>

          <div class="mt-4 d-flex justify-content-end">
            <button type="submit" class="btn btn-primary px-4">
              <i class="bi bi-check-lg me-1"></i>Enregistrer les modifications
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
