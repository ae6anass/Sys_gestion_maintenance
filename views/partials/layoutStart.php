<?php
$user = $currentUser ?? null;
$path = $currentPath ?? '';
$isActive = static function (string $prefix, bool $exact = false) use ($path): string {
    if ($exact) {
        return $path === $prefix ? 'active' : '';
    }
    return ($path === $prefix || str_starts_with($path, $prefix . '/')) ? 'active' : '';
};
$roleLabel = $user ? roleDisplayLabel($user['role']) : '';
$roleBadge = $user ? roleBadgeClass($user['role']) : 'bg-secondary';
$initials = $user
    ? strtoupper(mb_substr($user['prenom'] ?? 'U', 0, 1) . mb_substr($user['nom'] ?? '', 0, 1))
    : 'MA';
$homeUrl = $user ? url(AuthMiddleware::getDefaultDashboardForRole($user['role'])) : url('/login');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($pageTitle) ? e($pageTitle) . ' — MaintenanceApp' : 'MaintenanceApp' ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('/css/app.css')) ?>" rel="stylesheet">
</head>
<body>

<div class="d-flex app-shell">
  <!-- Desktop fixed sidepage menu / Mobile offcanvas -->
  <aside id="appSidebar" class="offcanvas-lg offcanvas-start app-sidebar d-flex flex-column" tabindex="-1" aria-labelledby="appSidebarLabel">
    <div class="sidebar-brand d-flex align-items-center justify-content-between">
      <a href="<?= e($homeUrl) ?>" class="text-decoration-none d-flex align-items-center gap-2">
        <i class="bi bi-wrench-adjustable-circle-fill text-danger fs-4"></i>
        <div>
          <div id="appSidebarLabel" class="sidebar-brand-title">Maintenance<span>App</span></div>
          <div class="text-muted" style="font-size: 0.72rem;">Gestion des pannes &amp; parc</div>
        </div>
      </a>
      <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Fermer"></button>
    </div>

    <div class="p-3 pb-2">
      <?php if ($user): ?>
        <div class="sidebar-user-card p-2 d-flex align-items-center gap-2">
          <span class="sidebar-avatar"><?= e($initials) ?></span>
          <div class="overflow-hidden">
            <div class="fw-semibold text-dark text-truncate" style="font-size: 0.88rem;">
              <?= e($user['prenom'] . ' ' . $user['nom']) ?>
            </div>
            <div class="d-flex align-items-center gap-1 flex-wrap">
              <span class="badge <?= e($roleBadge) ?>" style="font-size: 0.68rem;"><?= e($roleLabel) ?></span>
              <?php if (!empty($user['service'])): ?>
                <span class="text-muted text-truncate" style="font-size: 0.72rem;"><?= e($user['service']) ?></span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <nav class="sidebar-nav px-3 pb-3 flex-grow-1 overflow-auto">
      <?php if ($user && $user['role'] === 'admin'): ?>
        <div class="sidebar-section-label">Espace Administrateur</div>
        <ul class="nav flex-column gap-1">
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/admin/dashboard', true) ?>" href="<?= e(url('/admin/dashboard')) ?>">
              <i class="bi bi-grid-1x2-fill"></i><span>Tableau de bord Admin</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/admin/pannes') ?>" href="<?= e(url('/admin/pannes')) ?>">
              <i class="bi bi-kanban"></i><span>Supervision Pannes</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/admin/equipements') ?>" href="<?= e(url('/admin/equipements')) ?>">
              <i class="bi bi-pc-display-horizontal"></i><span>Équipements</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/admin/users') ?>" href="<?= e(url('/admin/users')) ?>">
              <i class="bi bi-people"></i><span>Utilisateurs &amp; Rôles</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/admin/historique') ?>" href="<?= e(url('/admin/historique')) ?>">
              <i class="bi bi-journal-text"></i><span>Historique Global</span>
            </a>
          </li>
        </ul>
      <?php endif; ?>

      <?php if ($user && in_array($user['role'], ['technicien', 'admin'], true)): ?>
        <div class="sidebar-section-label">Espace Technicien</div>
        <ul class="nav flex-column gap-1">
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/technicians/dashboard', true) ?>" href="<?= e(url('/technicians/dashboard')) ?>">
              <i class="bi bi-speedometer2"></i><span>Tableau de bord Tech</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/technicians/pannes', true) ?>" href="<?= e(url('/technicians/pannes')) ?>">
              <i class="bi bi-list-task"></i><span>File des pannes</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/technicians/interventions') ?>" href="<?= e(url('/technicians/interventions/' . (int)$defaultInterventionId)) ?>">
              <i class="bi bi-tools"></i><span>Fiche intervention</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/technicians/equipements') ?>" href="<?= e(url('/technicians/equipements/' . (int)$defaultEquipementId . '/historique')) ?>">
              <i class="bi bi-clock-history"></i><span>Historique équipement</span>
            </a>
          </li>
        </ul>
      <?php endif; ?>

      <?php if ($user && in_array($user['role'], ['employe', 'admin'], true)): ?>
        <div class="sidebar-section-label">Espace Employé</div>
        <ul class="nav flex-column gap-1">
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/users/dashboard', true) ?>" href="<?= e(url('/users/dashboard')) ?>">
              <i class="bi bi-house-door"></i><span>Accueil Employé</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/users/pannes/new', true) ?>" href="<?= e(url('/users/pannes/new')) ?>">
              <i class="bi bi-plus-circle"></i><span>Signaler une panne</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= ($path === '/users/pannes' || (str_starts_with($path, '/users/pannes/') && $path !== '/users/pannes/new')) ? 'active' : '' ?>" href="<?= e(url('/users/pannes')) ?>">
              <i class="bi bi-card-checklist"></i><span>Mes demandes</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/users/historique', true) ?>" href="<?= e(url('/users/historique')) ?>">
              <i class="bi bi-archive"></i><span>Mon historique</span>
            </a>
          </li>
        </ul>
      <?php endif; ?>

      <div class="sidebar-section-label">Compte &amp; Alertes</div>
      <ul class="nav flex-column gap-1">
        <?php if ($user): ?>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/notifications') ?> justify-content-between" href="<?= e(url('/notifications')) ?>">
              <span class="d-flex align-items-center gap-2"><i class="bi bi-bell"></i><span>Notifications</span></span>
              <?php if ($unreadCount > 0): ?>
                <span class="badge rounded-pill bg-danger"><?= (int)$unreadCount ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/profile') ?>" href="<?= e(url('/profile')) ?>">
              <i class="bi bi-person-gear"></i><span>Mon profil</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-danger" href="<?= e(url('/logout')) ?>">
              <i class="bi bi-box-arrow-right"></i><span>Déconnexion</span>
            </a>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/login') ?>" href="<?= e(url('/login')) ?>">
              <i class="bi bi-box-arrow-in-right"></i><span>Connexion</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $isActive('/register') ?>" href="<?= e(url('/register')) ?>">
              <i class="bi bi-person-plus"></i><span>Créer un compte</span>
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </nav>

    <!-- Quick role switcher for seamless preview -->
    <div class="sidebar-footer p-3">
      <div class="text-muted fw-semibold mb-2" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em;">
        Aperçu par rôle (Démo)
      </div>
      <form action="<?= e(url('/demo/switch-role')) ?>" method="POST" class="btn-group w-100" role="group">
        <button type="submit" name="role" value="admin" class="btn btn-sm <?= ($user && $user['role'] === 'admin') ? 'btn-danger' : 'btn-outline-dark' ?>">Admin</button>
        <button type="submit" name="role" value="technicien" class="btn btn-sm <?= ($user && $user['role'] === 'technicien') ? 'btn-primary' : 'btn-outline-dark' ?>">Tech</button>
        <button type="submit" name="role" value="employe" class="btn btn-sm <?= ($user && $user['role'] === 'employe') ? 'btn-success' : 'btn-outline-dark' ?>">Employé</button>
      </form>
    </div>
  </aside>

  <!-- Right Main Content Area -->
  <div class="app-main d-flex flex-column">
    <header class="app-topbar px-3 px-lg-4 py-2 d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-2">
        <button class="btn btn-outline-dark btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar">
          <i class="bi bi-list fs-5"></i>
        </button>
        <h1 class="h6 mb-0 fw-bold text-dark">
          <?= isset($pageTitle) ? e($pageTitle) : 'MaintenanceApp' ?>
        </h1>
      </div>

      <div class="d-flex align-items-center gap-2">
        <?php if ($user): ?>
          <?php if ($user['role'] === 'technicien'): ?>
            <a href="<?= e(url('/technicians/pannes')) ?>" class="btn btn-sm btn-outline-primary d-none d-md-inline-flex align-items-center gap-1">
              <i class="bi bi-list-task"></i><span>File des pannes</span>
            </a>
          <?php else: ?>
            <a href="<?= e(url('/users/pannes/new')) ?>" class="btn btn-sm btn-outline-danger d-none d-md-inline-flex align-items-center gap-1">
              <i class="bi bi-plus-circle"></i><span>Signaler une panne</span>
            </a>
          <?php endif; ?>
          <a href="<?= e(url('/notifications')) ?>" class="btn btn-sm btn-light border position-relative" title="Notifications">
            <i class="bi bi-bell"></i>
            <?php if ($unreadCount > 0): ?>
              <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                <?= (int)$unreadCount ?>
              </span>
            <?php endif; ?>
          </a>
          <a href="<?= e(url('/profile')) ?>" class="btn btn-sm btn-light border d-none d-sm-inline-flex align-items-center gap-1">
            <i class="bi bi-person-circle"></i><span><?= e($user['prenom']) ?></span>
          </a>
        <?php endif; ?>
      </div>
    </header>

    <main class="container-fluid px-3 px-lg-4 py-4 flex-grow-1">
      <?php if (!empty($flash) && !empty($flash['message'])): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show shadow-sm" role="alert" data-auto-dismiss="true">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
      <?php endif; ?>
