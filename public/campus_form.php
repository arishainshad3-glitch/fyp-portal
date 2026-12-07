<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_role('admin');

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$editing = $id !== false && $id > 0;
$campus = ['name' => ''];

if ($editing) {
    $stmt = db()->prepare('SELECT id, name FROM campuses WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('danger', 'Campus not found.');
        header('Location: campuses.php');
        exit;
    }
    $campus = $row;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $campus['name'] = trim((string) ($_POST['name'] ?? ''));

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if ($campus['name'] === '') {
        $errors[] = 'Name is required.';
    } elseif (mb_strlen($campus['name']) > 80) {
        $errors[] = 'Name must be 80 characters or fewer.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM campuses WHERE name = ? AND id <> ?');
        $stmt->execute([$campus['name'], $editing ? $id : 0]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'A campus with this name already exists.';
        }
    }

    if (!$errors) {
        if ($editing) {
            $stmt = db()->prepare('UPDATE campuses SET name = ? WHERE id = ?');
            $stmt->execute([$campus['name'], $id]);
            flash('success', 'Campus updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO campuses (name) VALUES (?)');
            $stmt->execute([$campus['name']]);
            flash('success', 'Campus created.');
        }
        header('Location: campuses.php');
        exit;
    }
}

page_top($editing ? 'Edit campus' : 'Add campus');
?>
<h1 class="h3 mb-3"><?= $editing ? 'Edit campus' : 'Add campus' ?></h1>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $error): ?>
        <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" novalidate style="max-width: 480px;">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label class="form-label" for="name">Name</label>
    <input class="form-control" id="name" name="name" maxlength="80"
           value="<?= htmlspecialchars($campus['name'], ENT_QUOTES, 'UTF-8') ?>">
  </div>
  <button class="btn btn-primary" type="submit">Save</button>
  <a class="btn btn-link" href="campuses.php">Cancel</a>
</form>
<?php page_bottom(); ?>