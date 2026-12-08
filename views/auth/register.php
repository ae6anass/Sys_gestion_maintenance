<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inscription — MaintenanceApp</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('/css/app.css')) ?>" rel="stylesheet">
</head>
<body class="auth-page-bg d-flex align-items-center justify-content-center p-3">

<div class="card border-0 shadow-lg rounded-4" style="max-width: 540px; width: 100%; background: rgba(20, 24, 34, 0.94); border: 1px solid rgba(255,255,255,0.12) !important;">
  <div class="card-body p-4 p-sm-5 text-white">
    <div class="text-center mb-4">
      <i class="bi bi-person-plus-fill text-danger fs-1 mb-2 d-inline-block"></i>
      <h1 class="h3 fw-bold mb-1">Créer un <span class="text-danger">compte</span></h1>
      <p class="text-secondary small mb-0">Rejoignez la plateforme de suivi de maintenance.</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('/register')) ?>">
      <div class="row g-3">
        <div class="col-sm-6">
          <label for="nom" class="form-label small fw-semibold">Nom</label>
          <input id="nom" name="nom" type="text" class="form-control bg-dark text-white border-secondary" placeholder="Bouzegar" value="<?= e($form['nom'] ?? '') ?>" required>
        </div>
        <div class="col-sm-6">
          <label for="prenom" class="form-label small fw-semibold">Prénom</label>
          <input id="prenom" name="prenom" type="text" class="form-control bg-dark text-white border-secondary" placeholder="Amine" value="<?= e($form['prenom'] ?? '') ?>" required>
        </div>
        <div class="col-sm-6">
          <label for="telephone" class="form-label small fw-semibold">Téléphone</label>
          <input id="telephone" name="telephone" type="text" class="form-control bg-dark text-white border-secondary" placeholder="06 10 10 10 10" value="<?= e($form['telephone'] ?? '') ?>">
        </div>
        <div class="col-sm-6">
          <label for="service" class="form-label small fw-semibold">Service</label>
          <input id="service" name="service" type="text" class="form-control bg-dark text-white border-secondary" placeholder="Comptabilité" value="<?= e($form['service'] ?? '') ?>" required>
        </div>
        <div class="col-12">
          <label for="email" class="form-label small fw-semibold">Email</label>
          <input id="email" name="email" type="email" class="form-control bg-dark text-white border-secondary" placeholder="exemple@maintenance.local" value="<?= e($form['email'] ?? '') ?>" required>
        </div>
        <div class="col-12">
          <label for="password" class="form-label small fw-semibold">Mot de passe</label>
          <div class="input-group">
            <input id="password" name="password" type="password" class="form-control bg-dark text-white border-secondary" required>
            <button type="button" class="btn btn-outline-secondary" data-toggle-password="password" aria-label="Afficher le mot de passe">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>
      </div>

      <div class="d-grid gap-2 mt-4">
        <button type="submit" class="btn btn-danger fw-semibold py-2">Créer mon compte</button>
        <a href="<?= e(url('/login')) ?>" class="btn btn-outline-light py-2">J'ai déjà un compte</a>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('/js/app.js')) ?>"></script>
</body>
</html>
