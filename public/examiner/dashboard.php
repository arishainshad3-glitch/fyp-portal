<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('examiner');

$stmt = db()->prepare(
    'SELECT g.name AS group_name, e.stage, e.scheduled_at, e.venue
     FROM evaluation_panel p
     JOIN evaluations e ON e.id = p.evaluation_id
     JOIN project_groups g ON g.id = e.group_id
     WHERE p.evaluator_id = ?
     ORDER BY e.scheduled_at'
);
$stmt->execute([$user['id']]);
$evaluations = $stmt->fetchAll();

page_top('Examiner dashboard');
?>
<h1 class="h3 mb-4">Welcome, <?= e($user['name']) ?></h1>
<h2 class="h5">My evaluations</h2>
<table class="table table-striped align-middle">
  <thead><tr><th>Group</th><th>Stage</th><th>When</th><th>Venue</th></tr></thead>
  <tbody>
  <?php foreach ($evaluations as $row): ?>
    <tr>
      <td><?= e($row['group_name']) ?></td>
      <td><?= e(ucfirst($row['stage'])) ?></td>
      <td><?= e((string) $row['scheduled_at']) ?></td>
      <td><?= e($row['venue']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$evaluations): ?>
    <tr><td colspan="4" class="text-muted">You are not on any evaluation panel yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
<?php page_bottom(); ?>