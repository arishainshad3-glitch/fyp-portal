<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('supervisor');

$stmt = db()->prepare(
    'SELECT g.name AS group_name, t.title, t.status
     FROM project_groups g
     LEFT JOIN topics t ON t.group_id = g.id
     WHERE g.supervisor_id = ?
     ORDER BY g.name'
);
$stmt->execute([$user['id']]);
$groups = $stmt->fetchAll();

page_top('Supervisor dashboard');
?>
<h1 class="h3 mb-4">Welcome, <?= e($user['name']) ?></h1>
<h2 class="h5">My groups</h2>
<table class="table table-striped align-middle">
  <thead><tr><th>Group</th><th>Topic</th><th>Topic status</th></tr></thead>
  <tbody>
  <?php foreach ($groups as $row): ?>
    <tr>
      <td><?= e($row['group_name']) ?></td>
      <td><?= e($row['title'] ?? 'No topic yet') ?></td>
      <td><?= $row['status'] !== null ? e(ucfirst(str_replace('_', ' ', $row['status']))) : '-' ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$groups): ?>
    <tr><td colspan="3" class="text-muted">No groups assigned to you yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
<?php page_bottom(); ?>