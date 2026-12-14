<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('admin');
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM users) AS users_total,
        (SELECT COUNT(*) FROM users WHERE is_active = 1) AS users_active,
        (SELECT COUNT(*) FROM campuses) AS campuses,
        (SELECT COUNT(*) FROM batches) AS batches,
        (SELECT COUNT(*) FROM email_outbox WHERE status = ?) AS failed_emails'
);
$stmt->execute(['failed']);
$stats = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT role, COUNT(*) AS total, SUM(is_active) AS active
     FROM users GROUP BY role ORDER BY role'
);
$stmt->execute();
$counts = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM email_outbox GROUP BY status ORDER BY status');
$stmt->execute();
$outbox = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT to_email, attempts, last_error, created_at
     FROM email_outbox WHERE status = ? ORDER BY id DESC LIMIT 5'
);
$stmt->execute(['failed']);
$failed = $stmt->fetchAll();

page_top('Dashboard');
?>
<div class="banner">
  <div>
    <h2>Welcome, <?= e(first_name($user['name'])) ?>!</h2>
    <p>Manage accounts, campuses and batches, and download reports.</p>
    <a class="btn btn-primary" href="/admin/users.php">Manage accounts</a>
  </div>
  <i class="bi bi-person-gear banner-icon"></i>
</div>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-people', 'Accounts', (string) $stats['users_total'], 'sky', '/admin/users.php'); ?></div>
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-person-check', 'Active accounts', (string) $stats['users_active'], 'green'); ?></div>
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-building', 'Campuses', (string) $stats['campuses'], 'sand', '/campuses.php'); ?></div>
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-envelope-exclamation', 'Failed emails', (string) $stats['failed_emails'], 'gold'); ?></div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <section class="widget">
      <header class="widget-head">
        <h2><i class="bi bi-people"></i> Accounts by role</h2>
        <a href="/admin/users.php">Manage <i class="bi bi-chevron-right"></i></a>
      </header>
      <div class="widget-body flush">
        <table class="table align-middle">
          <thead><tr><th>Role</th><th>Total</th><th>Active</th></tr></thead>
          <tbody>
          <?php foreach ($counts as $row): ?>
            <tr>
              <td><?= e(ucfirst($row['role'])) ?></td>
              <td><?= (int) $row['total'] ?></td>
              <td><?= (int) $row['active'] ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="widget">
      <header class="widget-head"><h2><i class="bi bi-envelope-exclamation"></i> Failed emails</h2></header>
      <div class="widget-body">
        <?php if ($failed): ?>
          <ul class="item-list">
            <?php foreach ($failed as $row): ?>
              <li>
                <span><?= e($row['to_email']) ?>
                  <span class="sub"><?= e($row['last_error'] ?? 'No error recorded') ?></span>
                </span>
                <span class="sub"><?= (int) $row['attempts'] ?> attempt(s)</span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="widget-empty">No failed emails.</p>
        <?php endif; ?>
      </div>
    </section>
  </div>

  <div class="col-lg-5">
    <section class="widget">
      <header class="widget-head"><h2><i class="bi bi-envelope"></i> Email outbox</h2></header>
      <div class="widget-body">
        <?php if ($outbox): ?>
          <ul class="item-list">
            <?php foreach ($outbox as $row): ?>
              <li><span><?= e(ucfirst($row['status'])) ?></span><strong><?= (int) $row['total'] ?></strong></li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="widget-empty">No emails yet.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="widget">
      <header class="widget-head"><h2><i class="bi bi-lightning"></i> Quick links</h2></header>
      <div class="widget-body d-grid gap-2">
        <a class="btn btn-outline-primary" href="/batches.php">Batches (<?= (int) $stats['batches'] ?>)</a>
        <a class="btn btn-outline-primary" href="/campuses.php">Campuses</a>
        <a class="btn btn-outline-primary" href="/reports/index.php">PDF reports</a>
      </div>
    </section>
  </div>
</div>
<?php page_bottom(); ?>