<?php $pageTitle = 'Notifications'; ?>
<?php require __DIR__ . '/../partials/layoutStart.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h2 class="h4 fw-bold mb-0">Centre de Notifications</h2>
    <small class="text-muted">Alertes en temps réel sur vos pannes et interventions.</small>
  </div>
  <?php if (array_filter($notifications, static fn($n) => empty($n['lu']))): ?>
    <form method="POST" action="<?= e(url('/notifications/read-all')) ?>">
      <button type="submit" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-check2-all me-1"></i>Tout marquer comme lu
      </button>
    </form>
  <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
  <div class="list-group list-group-flush">
    <?php if (empty($notifications)): ?>
      <div class="list-group-item text-center text-muted py-5">
        <i class="bi bi-bell-slash fs-2 d-block mb-2"></i>
        Aucune notification pour le moment.
      </div>
    <?php endif; ?>

    <?php foreach ($notifications as $n): ?>
      <?php $isUnread = empty($n['lu']); ?>
      <div class="list-group-item py-3 d-flex justify-content-between align-items-start gap-3 <?= $isUnread ? 'bg-primary-subtle bg-opacity-25' : '' ?>">
        <div class="d-flex gap-3">
          <div class="mt-1">
            <?php if ($n['type'] === 'nouvelle_panne'): ?>
              <span class="badge rounded-circle p-2 bg-danger-subtle text-danger"><i class="bi bi-exclamation-triangle-fill"></i></span>
            <?php elseif ($n['type'] === 'intervention_assignee'): ?>
              <span class="badge rounded-circle p-2 bg-warning-subtle text-warning"><i class="bi bi-tools"></i></span>
            <?php else: ?>
              <span class="badge rounded-circle p-2 bg-success-subtle text-success"><i class="bi bi-check-circle-fill"></i></span>
            <?php endif; ?>
          </div>
          <div>
            <div class="d-flex align-items-center gap-2">
              <strong class="text-dark"><?= e($n['titre']) ?></strong>
              <?php if ($isUnread): ?>
                <span class="badge bg-danger" style="font-size: 0.65rem;">Nouveau</span>
              <?php endif; ?>
            </div>
            <p class="mb-1 text-secondary"><?= e($n['message']) ?></p>
            <small class="text-muted"><i class="bi bi-clock me-1"></i><?= e(formatDate($n['created_at'] ?? null, true)) ?></small>
          </div>
        </div>

        <?php if ($isUnread): ?>
          <form method="POST" action="<?= e(url('/notifications/' . (int)$n['id'] . '/read')) ?>">
            <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">Marquer lu</button>
          </form>
        <?php else: ?>
          <span class="badge bg-light text-muted border">Lu</span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/../partials/layoutEnd.php'; ?>
