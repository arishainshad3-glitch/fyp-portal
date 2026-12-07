<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$admin = require_role('admin');
$roles = ['student', 'supervisor', 'committee', 'admin', 'examiner'];

$stmt = db()->prepare('SELECT id, name FROM campuses ORDER BY name');
$stmt->execute();
$campuses = array_column($stmt->fetchAll(), 'name', 'id');

$stmt = db()->prepare('SELECT id, name FROM batches ORDER BY starts_on DESC');
$stmt->execute();
$batches = array_column($stmt->fetchAll(), 'name', 'id');

// Enable or disable an account.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $targetId = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    $active = ($_POST['active'] ?? '') === '1' ? 1 : 0;

    if (!csrf_valid() || $targetId === false || $targetId < 1) {
        flash('danger', 'Invalid request.');
    } elseif ($targetId === (int) $admin['id'] && $active === 0) {
        flash('danger', 'You cannot disable your own account.');
    } else {
        $stmt = db()->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $stmt->execute([$active, $targetId]);
        flash('success', $active === 1 ? 'Account enabled.' : 'Account disabled.');
    }
    redirect('/admin/users.php');
}

// Load the account being edited, if any.
$editId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$editing = $editId !== false && $editId > 0;
$form = [
    'name' => '', 'email' => '', 'role' => 'student',
    'campus_id' => '', 'batch_id' => '', 'max_groups' => '',
];

if ($editing) {
    $stmt = db()->prepare(
        'SELECT id, name, email, role, campus_id, batch_id, max_groups FROM users WHERE id = ?'
    );
    $stmt->execute([$editId]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('danger', 'Account not found.');
        redirect('/admin/users.php');
    }
    $form = [
        'name'       => (string) $row['name'],
        'email'      => (string) $row['email'],
        'role'       => (string) $row['role'],
        'campus_id'  => (string) ($row['campus_id'] ?? ''),
        'batch_id'   => (string) ($row['batch_id'] ?? ''),
        'max_groups' => (string) ($row['max_groups'] ?? ''),
    ];
}

$errors = [];

// Create or update an account.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    foreach (['name', 'email', 'campus_id', 'batch_id', 'max_groups'] as $field) {
        $form[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $form['email'] = strtolower($form['email']);
    $form['role'] = (string) ($_POST['role'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    $campusId = null;
    $batchId = null;
    $maxGroups = null;

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }

    if ($form['name'] === '') {
        $errors[] = 'Name is required.';
    } elseif (mb_strlen($form['name']) > 120) {
        $errors[] = 'Name must be 120 characters or fewer.';
    }

    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 190) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!in_array($form['role'], $roles, true)) {
        $errors[] = 'Choose a valid role.';
    } elseif ($editing && $editId === (int) $admin['id'] && $form['role'] !== 'admin') {
        $errors[] = 'You cannot change your own role.';
    }

    if ($form['campus_id'] !== '') {
        $value = filter_var($form['campus_id'], FILTER_VALIDATE_INT);
        if ($value === false || !isset($campuses[$value])) {
            $errors[] = 'Choose a valid campus.';
        } else {
            $campusId = $value;
        }
    }

    if ($form['role'] === 'student') {
        $value = filter_var($form['batch_id'], FILTER_VALIDATE_INT);
        if ($value === false || !isset($batches[$value])) {
            $errors[] = 'Choose a batch for the student.';
        } else {
            $batchId = $value;
        }
    }

    if ($form['role'] === 'supervisor') {
        $value = filter_var($form['max_groups'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 10],
        ]);
        if ($value === false) {
            $errors[] = 'Max groups must be a whole number from 1 to 10.';
        } else {
            $maxGroups = $value;
        }
    }

    if (!$editing && $password === '') {
        $errors[] = 'A password is required for a new account.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $errors[] = 'The password must be at least 8 characters.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$form['email'], $editing ? $editId : 0]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'Another account already uses this email.';
        }
    }

    if (!$errors) {
        if ($editing) {
            if ($password !== '') {
                $stmt = db()->prepare(
                    'UPDATE users SET name = ?, email = ?, password_hash = ?, role = ?,
                            campus_id = ?, batch_id = ?, max_groups = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $form['name'], $form['email'], password_hash($password, PASSWORD_DEFAULT),
                    $form['role'], $campusId, $batchId, $maxGroups, $editId,
                ]);
            } else {
                $stmt = db()->prepare(
                    'UPDATE users SET name = ?, email = ?, role = ?,
                            campus_id = ?, batch_id = ?, max_groups = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $form['name'], $form['email'], $form['role'],
                    $campusId, $batchId, $maxGroups, $editId,
                ]);
            }
            flash('success', 'Account updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO users (name, email, password_hash, role, campus_id, batch_id, max_groups)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $form['name'], $form['email'], password_hash($password, PASSWORD_DEFAULT),
                $form['role'], $campusId, $batchId, $maxGroups,
            ]);
            flash('success', 'Account created.');
        }
        redirect('/admin/users.php');
    }
}

$stmt = db()->prepare(
    'SELECT u.id, u.name, u.email, u.role, u.is_active, c.name AS campus
     FROM users u
     LEFT JOIN campuses c ON c.id = u.campus_id
     ORDER BY u.role, u.name'
);
$stmt->execute();
$users = $stmt->fetchAll();

page_top('Accounts');
?>
<h1 class="h3 mb-3">Accounts</h1>

<div class="card mb-4"><div class="card-body">
  <h2 class="h5 mb-3"><?= $editing ? 'Edit account' : 'Add account' ?></h2>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <ul class="mb-0">
        <?php foreach ($errors as $error): ?>
          <li><?= e($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="name">Name</label>
        <input class="form-control" id="name" name="name" maxlength="120" value="<?= e($form['name']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" id="email" name="email" maxlength="190" value="<?= e($form['email']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="role">Role</label>
        <select class="form-select" id="role" name="role">
          <?php foreach ($roles as $role): ?>
            <option value="<?= e($role) ?>" <?= $form['role'] === $role ? 'selected' : '' ?>><?= e(ucfirst($role)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="campus_id">Campus</label>
        <select class="form-select" id="campus_id" name="campus_id">
          <option value="">None</option>
          <?php foreach ($campuses as $id => $name): ?>
            <option value="<?= (int) $id ?>" <?= $form['campus_id'] === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4" id="batch-field">
        <label class="form-label" for="batch_id">Batch (students)</label>
        <select class="form-select" id="batch_id" name="batch_id">
          <option value="">Choose a batch</option>
          <?php foreach ($batches as $id => $name): ?>
            <option value="<?= (int) $id ?>" <?= $form['batch_id'] === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4" id="groups-field">
        <label class="form-label" for="max_groups">Max groups (supervisors)</label>
        <input class="form-control" type="number" min="1" max="10" id="max_groups" name="max_groups" value="<?= e($form['max_groups']) ?>">
      </div>
      <div class="col-md-8">
        <label class="form-label" for="password">
          Password<?= $editing ? ' (leave blank to keep the current one)' : '' ?>
        </label>
        <input class="form-control" type="password" id="password" name="password" autocomplete="new-password">
      </div>
    </div>
    <div class="mt-3">
      <button class="btn btn-primary" type="submit">Save</button>
      <?php if ($editing): ?>
        <a class="btn btn-link" href="/admin/users.php">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</div></div>

<div class="table-responsive">
<table class="table table-striped align-middle">
  <thead>
    <tr><th>Name</th><th>Email</th><th>Role</th><th>Campus</th><th>Status</th><th class="text-end">Actions</th></tr>
  </thead>
  <tbody>
  <?php foreach ($users as $row): ?>
    <tr>
      <td><?= e($row['name']) ?></td>
      <td><?= e($row['email']) ?></td>
      <td><?= e(ucfirst($row['role'])) ?></td>
      <td><?= e($row['campus'] ?? '-') ?></td>
      <td>
        <?php if ((int) $row['is_active'] === 1): ?>
          <span class="badge text-bg-success">Active</span>
        <?php else: ?>
          <span class="badge text-bg-secondary">Disabled</span>
        <?php endif; ?>
      </td>
      <td class="text-end">
        <a class="btn btn-sm btn-outline-secondary" href="/admin/users.php?id=<?= (int) $row['id'] ?>">Edit</a>
        <?php if ((int) $row['id'] !== (int) $admin['id']): ?>
          <form method="post" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <input type="hidden" name="active" value="<?= (int) $row['is_active'] === 1 ? '0' : '1' ?>">
            <button class="btn btn-sm <?= (int) $row['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit">
              <?= (int) $row['is_active'] === 1 ? 'Disable' : 'Enable' ?>
            </button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<script>
  const roleSelect = document.getElementById('role');
  function syncFields() {
    document.getElementById('batch-field').hidden = roleSelect.value !== 'student';
    document.getElementById('groups-field').hidden = roleSelect.value !== 'supervisor';
  }
  roleSelect.addEventListener('change', syncFields);
  syncFields();
</script>
<?php page_bottom(); ?>