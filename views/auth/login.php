<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion — MaintenanceApp</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('/css/app.css')) ?>" rel="stylesheet">
</head>
<body class="auth-page-bg d-flex align-items-center justify-content-center p-3">

<div class="card border-0 shadow-lg rounded-4 overflow-hidden" style="max-width: 460px; width: 100%; background: rgba(20, 24, 34, 0.94); border: 1px solid rgba(255,255,255,0.12) !important;">
  <div class="card-body p-4 p-sm-5 text-white">
    <div class="text-center mb-4">
      <i class="bi bi-wrench-adjustable-circle-fill text-danger fs-1 mb-2 d-inline-block"></i>
      <h1 class="h3 fw-bold mb-1">Gestion de <span class="text-danger">maintenance</span></h1>
      <p class="text-secondary small mb-0">Suivez les pannes, les interventions et les équipements au même endroit.</p>
    </div>

    <?php if (!empty($flash) && !empty($flash['message'])): ?>
      <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> py-2 small"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
      <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('/login')) ?>">
      <div class="mb-3">
        <label for="email" class="form-label small fw-semibold text-light">Email</label>
        <input id="email" name="email" type="email" class="form-control bg-dark text-white border-secondary" placeholder="exemple@maintenance.local" value="<?= e($email ?? '') ?>" required>
      </div>
      <div class="mb-4">
        <label for="password" class="form-label small fw-semibold text-light">Mot de passe</label>
        <div class="input-group">
          <input id="password" name="password" type="password" class="form-control bg-dark text-white border-secondary" placeholder="••••••••" required>
          <button type="button" class="btn btn-outline-secondary" data-toggle-password="password" aria-label="Afficher le mot de passe">
            <i class="bi bi-eye"></i>
          </button>
        </div>
      </div>
      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-danger fw-semibold py-2">Se connecter</button>
        <a href="<?= e(url('/register')) ?>" class="btn btn-outline-light py-2">Créer un compte</a>
      </div>
    </form>

    <hr class="border-secondary my-4">

    <div>
      <div class="text-secondary small text-center mb-2">Accès rapide démo (mot de passe : <code>password123</code>)</div>
      <form action="<?= e(url('/demo/switch-role')) ?>" method="POST" class="d-flex gap-2">
        <button type="submit" name="role" value="admin" class="btn btn-sm btn-outline-danger flex-fill">Admin</button>
        <button type="submit" name="role" value="technicien" class="btn btn-sm btn-outline-primary flex-fill">Technicien</button>
        <button type="submit" name="role" value="employe" class="btn btn-sm btn-outline-success flex-fill">Employé</button>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('/js/app.js')) ?>"></script>
</body>
</html>
