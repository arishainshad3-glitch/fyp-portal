<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('committee');

$stmt = db()->prepare('SELECT COUNT(*) FROM project_groups');
$stmt->execute();
$totalGroups = (int) $stmt->fetchColumn();

$stmt = db()->prepare('SELECT COUNT(*) FROM project_groups WHERE supervisor_id IS NULL');
$stmt->execute();
$unsupervised = (int) $stmt->fetchColumn();

$stmt = db()->prepare('SELECT COUNT(*) FROM topics WHERE status = ?');
$stmt->execute(['pending']);
$pendingTopics = (int) $stmt->fetchColumn();

page_top('Committee dashboard');
?>
<h1 class="h3 mb-4">Welcome, <?= e($user['name']) ?></h1>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card"><div class="card-body">
      <div class="text-muted">Groups in the batch</div>
      <div class="display-6"><?= $totalGroups ?></div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card"><div class="card-body">
      <div class="text-muted">Groups without a supervisor</div>
      <div class="display-6"><?= $unsupervised ?></div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card"><div class="card-body">
      <div class="text-muted">Topics waiting for a decision</div>
      <div class="display-6"><?= $pendingTopics ?></div>
    </div></div>
  </div>
</div>
<?php page_bottom(); ?>