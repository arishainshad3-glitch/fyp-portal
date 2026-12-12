<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('committee');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $groupId = filter_var($_POST['group_id'] ?? '', FILTER_VALIDATE_INT);

    if (!csrf_valid() || $groupId === false || $groupId < 1) {
        flash('danger', 'Invalid request.');
        redirect('/committee/results.php');
    }

    // Publishing is refused while any mark is missing.
    $summary = result_summary($pdo, $groupId);

    if (!$summary['ready']) {
        flash('danger', 'Cannot publish yet. ' . implode(' ', $summary['missing']));
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO results (group_id, total, grade, published_at, published_by)
             VALUES (?, ?, ?, NOW(), ?)
             ON DUPLICATE KEY UPDATE total = VALUES(total), grade = VALUES(grade),
                                     published_at = NOW(), published_by = VALUES(published_by)'
        );
        $stmt->execute([
            $groupId, number_format($summary['total'], 2, '.', ''), $summary['grade'], $user['id'],
        ]);

        notify_group($groupId, 'Your final results have been published.', '/student/results.php');
        flash('success', 'Results published.');
    }

    redirect('/committee/results.php');
}

$stmt = $pdo->prepare(
    'SELECT g.id, g.name, r.published_at
     FROM evaluations ev
     JOIN project_groups g ON g.id = ev.group_id
     LEFT JOIN results r ON r.group_id = g.id
     WHERE ev.stage = ?
     ORDER BY g.name'
);
$stmt->execute(['final']);
$groups = $stmt->fetchAll();

page_top('Results');
?>
<h1 class="h3">Results</h1>
<p class="text-muted">Totals use the batch weights for supervisor, committee and external examiner.</p>

<div class="table-responsive">
<table class="table align-middle">
  <thead><tr><th>Group</th><th>Total</th><th>Grade</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($groups as $row): ?>
    <?php $summary = result_summary($pdo, (int) $row['id']); ?>
    <tr>
      <td><?= e($row['name']) ?></td>
      <?php if ($summary['ready']): ?>
        <td><?= e(number_format($summary['total'], 2)) ?></td>
        <td><?= e($summary['grade']) ?></td>
        <td>
          <?php if ($row['published_at'] !== null): ?>
            <span class="badge text-bg-success">Published</span>
          <?php else: ?>
            <span class="badge text-bg-secondary">Ready to publish</span>
          <?php endif; ?>
        </td>
        <td class="text-end">
          <form method="post" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="group_id" value="<?= (int) $row['id'] ?>">
            <button class="btn btn-sm btn-primary" type="submit">
              <?= $row['published_at'] !== null ? 'Publish again' : 'Publish' ?>
            </button>
          </form>
        </td>
      <?php else: ?>
        <td>-</td>
        <td>-</td>
        <td colspan="2">
          <span class="badge text-bg-warning">Not ready</span>
          <span class="small text-muted"><?= e(implode(' ', $summary['missing'])) ?></span>
        </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  <?php if (!$groups): ?>
    <tr><td colspan="5" class="text-muted">No final evaluations are scheduled yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php page_bottom(); ?>