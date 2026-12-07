<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

    if (!csrf_valid() || $id === false || $id < 1) {
        flash('danger', 'Invalid request.');
    } else {
        try {
            $stmt = db()->prepare('DELETE FROM batches WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', 'Batch deleted.');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                flash('danger', 'This batch is in use and cannot be deleted.');
            } else {
                throw $ex;
            }
        }
    }

    header('Location: batches.php');
    exit;
}

$stmt = db()->prepare(
    'SELECT id, name, starts_on, max_group_size, weight_supervisor,
            weight_committee, weight_examiner, is_active
     FROM batches ORDER BY starts_on DESC'
);
$stmt->execute();
$batches = $stmt->fetchAll();

page_top('Batches');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Batches</h1>
  <a class="btn btn-primary" href="batch_form.php">Add batch</a>
</div>

<table class="table table-striped align-middle">
  <thead>
    <tr>
      <th>Name</th><th>Starts on</th><th>Max group size</th>
      <th>Weights (sup / com / exam)</th><th>Active</th>
      <th class="text-end">Actions</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($batches as $batch): ?>
    <tr>
      <td><?= htmlspecialchars($batch['name'], ENT_QUOTES, 'UTF-8') ?></td>
      <td><?= htmlspecialchars((string) $batch['starts_on'], ENT_QUOTES, 'UTF-8') ?></td>
      <td><?= (int) $batch['max_group_size'] ?></td>
      <td><?= (int) $batch['weight_supervisor'] ?> / <?= (int) $batch['weight_committee'] ?> / <?= (int) $batch['weight_examiner'] ?></td>
      <td><?= (int) $batch['is_active'] === 1 ? 'Yes' : 'No' ?></td>
      <td class="text-end">
        <a class="btn btn-sm btn-outline-secondary"
           href="batch_form.php?id=<?= (int) $batch['id'] ?>">Edit</a>
        <form method="post" class="d-inline"
              onsubmit="return confirm('Delete this batch?');">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $batch['id'] ?>">
          <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$batches): ?>
    <tr><td colspan="6" class="text-muted">No batches yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
<?php page_bottom(); ?>