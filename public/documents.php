<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = require_role('supervisor', 'committee', 'examiner');
$pdo = db();

if ($user['role'] === 'supervisor') {
    $stmt = $pdo->prepare(
        'SELECT d.id, d.kind, d.version, d.original_name, d.is_late, d.uploaded_at, g.name AS group_name
         FROM documents d
         JOIN project_groups g ON g.id = d.group_id
         WHERE g.supervisor_id = ?
         ORDER BY g.name, d.kind, d.version DESC'
    );
    $stmt->execute([$user['id']]);
} elseif ($user['role'] === 'examiner') {
    $stmt = $pdo->prepare(
        'SELECT d.id, d.kind, d.version, d.original_name, d.is_late, d.uploaded_at, g.name AS group_name
         FROM documents d
         JOIN project_groups g ON g.id = d.group_id
         WHERE EXISTS (
             SELECT 1 FROM evaluations ev
             JOIN evaluation_panel p ON p.evaluation_id = ev.id
             WHERE ev.group_id = g.id AND p.evaluator_id = ?
         )
         ORDER BY g.name, d.kind, d.version DESC'
    );
    $stmt->execute([$user['id']]);
} else {
    $stmt = $pdo->prepare(
        'SELECT d.id, d.kind, d.version, d.original_name, d.is_late, d.uploaded_at, g.name AS group_name
         FROM documents d
         JOIN project_groups g ON g.id = d.group_id
         ORDER BY g.name, d.kind, d.version DESC'
    );
    $stmt->execute();
}
$documents = $stmt->fetchAll();

page_top('Documents');
?>
<h1 class="h3">Documents</h1>
<div class="table-responsive">
<table class="table align-middle">
  <thead><tr><th>Group</th><th>Type</th><th>Version</th><th>File</th><th>Uploaded</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($documents as $row): ?>
    <tr>
      <td><?= e($row['group_name']) ?></td>
      <td><?= e(ucfirst(str_replace('_', ' ', $row['kind']))) ?></td>
      <td>v<?= (int) $row['version'] ?>
        <?php if ((int) $row['is_late'] === 1): ?><span class="badge text-bg-warning">Late</span><?php endif; ?>
      </td>
      <td><?= e($row['original_name']) ?></td>
      <td><?= e((string) $row['uploaded_at']) ?></td>
      <td class="text-end">
        <a class="btn btn-sm btn-primary" href="/view_document.php?id=<?= (int) $row['id'] ?>">View</a>
        <a class="btn btn-sm btn-outline-primary" href="/download.php?id=<?= (int) $row['id'] ?>">Download</a>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$documents): ?>
    <tr><td colspan="6" class="text-muted">No documents yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php page_bottom(); ?>