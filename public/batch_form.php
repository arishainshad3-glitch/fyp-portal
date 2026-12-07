<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_role('admin');

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$editing = $id !== false && $id > 0;

$batch = [
    'name' => '', 'starts_on' => '', 'max_group_size' => '3',
    'weight_supervisor' => '40', 'weight_committee' => '30',
    'weight_examiner' => '30', 'is_active' => 1,
];

if ($editing) {
    $stmt = db()->prepare(
        'SELECT id, name, starts_on, max_group_size, weight_supervisor,
                weight_committee, weight_examiner, is_active
         FROM batches WHERE id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('danger', 'Batch not found.');
        header('Location: batches.php');
        exit;
    }
    $batch = $row;
}

$numberFields = [
    'max_group_size'    => ['Max group size', 1, 10],
    'weight_supervisor' => ['Supervisor weight (%)', 0, 100],
    'weight_committee'  => ['Committee weight (%)', 0, 100],
    'weight_examiner'   => ['Examiner weight (%)', 0, 100],
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $batch['name'] = trim((string) ($_POST['name'] ?? ''));
    $batch['starts_on'] = trim((string) ($_POST['starts_on'] ?? ''));
    foreach ($numberFields as $field => $rule) {
        $batch[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $batch['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }

    if ($batch['name'] === '') {
        $errors[] = 'Name is required.';
    } elseif (mb_strlen($batch['name']) > 40) {
        $errors[] = 'Name must be 40 characters or fewer.';
    }

    $date = DateTime::createFromFormat('Y-m-d', $batch['starts_on']);
    if (!$date || $date->format('Y-m-d') !== $batch['starts_on']) {
        $errors[] = 'Start date must be a valid date.';
    }

    $values = [];
    foreach ($numberFields as $field => [$label, $min, $max]) {
        $value = filter_var($batch[$field], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);
        if ($value === false) {
            $errors[] = $label . ' must be a whole number from ' . $min . ' to ' . $max . '.';
        } else {
            $values[$field] = $value;
        }
    }

    if (count($values) === count($numberFields)) {
        $total = $values['weight_supervisor'] + $values['weight_committee'] + $values['weight_examiner'];
        if ($total !== 100) {
            $errors[] = 'The three weights must add up to 100 (they add up to ' . $total . ').';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM batches WHERE name = ? AND id <> ?');
        $stmt->execute([$batch['name'], $editing ? $id : 0]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'A batch with this name already exists.';
        }
    }

    if (!$errors) {
        $params = [
            $batch['name'], $batch['starts_on'], $values['max_group_size'],
            $values['weight_supervisor'], $values['weight_committee'],
            $values['weight_examiner'], $batch['is_active'],
        ];

        if ($editing) {
            $stmt = db()->prepare(
                'UPDATE batches SET name = ?, starts_on = ?, max_group_size = ?,
                        weight_supervisor = ?, weight_committee = ?,
                        weight_examiner = ?, is_active = ?
                 WHERE id = ?'
            );
            $params[] = $id;
            $stmt->execute($params);
            flash('success', 'Batch updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO batches (name, starts_on, max_group_size, weight_supervisor,
                        weight_committee, weight_examiner, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute($params);
            flash('success', 'Batch created.');
        }
        header('Location: batches.php');
        exit;
    }
}

page_top($editing ? 'Edit batch' : 'Add batch');
?>
<h1 class="h3 mb-3"><?= $editing ? 'Edit batch' : 'Add batch' ?></h1>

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
    <label class="form-label" for="name">Name (for example 2022-2026)</label>
    <input class="form-control" id="name" name="name" maxlength="40"
           value="<?= htmlspecialchars((string) $batch['name'], ENT_QUOTES, 'UTF-8') ?>">
  </div>
  <div class="mb-3">
    <label class="form-label" for="starts_on">Starts on</label>
    <input class="form-control" type="date" id="starts_on" name="starts_on"
           value="<?= htmlspecialchars((string) $batch['starts_on'], ENT_QUOTES, 'UTF-8') ?>">
  </div>
  <?php foreach ($numberFields as $field => [$label, $min, $max]): ?>
    <div class="mb-3">
      <label class="form-label" for="<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
      </label>
      <input class="form-control" type="number" min="<?= $min ?>" max="<?= $max ?>"
             id="<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>"
             name="<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>"
             value="<?= htmlspecialchars((string) $batch[$field], ENT_QUOTES, 'UTF-8') ?>">
    </div>
  <?php endforeach; ?>
  <div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
           <?= (int) $batch['is_active'] === 1 ? 'checked' : '' ?>>
    <label class="form-check-label" for="is_active">Active</label>
  </div>
  <button class="btn btn-primary" type="submit">Save</button>
  <a class="btn btn-link" href="batches.php">Cancel</a>
</form>
<?php page_bottom(); ?>