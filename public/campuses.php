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
            $stmt = db()->prepare('DELETE FROM campuses WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', 'Campus deleted.');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                flash('danger', 'This campus is in use and cannot be deleted.');
            } else {
                throw $ex;
            }
        }
    }

    header('Location: campuses.php');
    exit;
}

$stmt = db()->prepare('SELECT id, name FROM campuses ORDER BY name');
$stmt->execute();
$campuses = $stmt->fetchAll();

page_top('Campuses');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Campuses</h1>
  <a class="btn btn-primary" href="campus_form.php">Add campus</a>
</div>

<table class="table table-striped align-middle">
  <thead>
    <tr><th>Name</th><th class="text-end">Actions</th></tr>
  </thead>
  <tbody>
  <?php foreach ($campuses as $campus): ?>
    <tr>
      <td><?= htmlspecialchars($campus['name'], ENT_QUOTES, 'UTF-8') ?></td>
      <td class="text-end">
        <a class="btn btn-sm btn-outline-secondary"
           href="campus_form.php?id=<?= (int) $campus['id'] ?>">Edit</a>
        <form method="post" class="d-inline"
              onsubmit="return confirm('Delete this campus?');">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $campus['id'] ?>">
          <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$campuses): ?>
    <tr><td colspan="2" class="text-muted">No campuses yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
<?php page_bottom(); ?>