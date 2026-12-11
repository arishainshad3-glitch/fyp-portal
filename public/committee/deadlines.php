<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('committee');
$pdo = db();

$kinds = [
    'proposal' => 'Proposal', 'srs' => 'SRS', 'mid_report' => 'Mid report',
    'final_report' => 'Final report', 'slides' => 'Slides', 'code' => 'Source code',
];

$stmt = $pdo->prepare('SELECT id, name FROM batches ORDER BY starts_on DESC');
$stmt->execute();
$batches = array_column($stmt->fetchAll(), 'name', 'id');

$form = ['batch_id' => '', 'kind' => 'proposal', 'title' => '', 'due_at' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $field) {
        $form[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }

    $batchId = filter_var($form['batch_id'], FILTER_VALIDATE_INT);
    if ($batchId === false || !isset($batches[$batchId])) {
        $errors[] = 'Choose a batch.';
    }
    if (!isset($kinds[$form['kind']])) {
        $errors[] = 'Choose what is due.';
    }
    if ($form['title'] === '') {
        $errors[] = 'Title is required.';
    } elseif (mb_strlen($form['title']) > 120) {
        $errors[] = 'Title must be 120 characters or fewer.';
    }

    $due = DateTime::createFromFormat('Y-m-d\TH:i', $form['due_at']);
    if (!$due || $due->format('Y-m-d\TH:i') !== $form['due_at']) {
        $errors[] = 'Choose a valid date and time.';
    }

    if (!$errors) {
        // One deadline per batch and kind: saving again updates it.
        $stmt = $pdo->prepare(
            'INSERT INTO deadlines (batch_id, kind, title, due_at, created_by)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE title = VALUES(title), due_at = VALUES(due_at), created_by = VALUES(created_by)'
        );
        $stmt->execute([$batchId, $form['kind'], $form['title'], $due->format('Y-m-d H:i:00'), $user['id']]);
        flash('success', 'Deadline saved.');
        redirect('/committee/deadlines.php');
    }
}

$stmt = $pdo->prepare(
    'SELECT d.kind, d.title, d.due_at, b.name AS batch, u.name AS creator
     FROM deadlines d
     JOIN batches b ON b.id = d.batch_id
     JOIN users u ON u.id = d.created_by
     ORDER BY b.starts_on DESC, d.due_at'
);
$stmt->execute();
$deadlines = $stmt->fetchAll();

page_top('Deadlines');
?>
<h1 class="h3">Deadlines</h1>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card mb-4"><div class="card-body">
  <h2 class="h5 mb-3">Set a deadline</h2>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label" for="batch_id">Batch</label>
        <select class="form-select" id="batch_id" name="batch_id">
          <option value="">Choose a batch</option>
          <?php foreach ($batches as $id => $name): ?>
            <option value="<?= (int) $id ?>" <?= $form['batch_id'] === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="kind">What is due</label>
        <select class="form-select" id="kind" name="kind">
          <?php foreach ($kinds as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $form['kind'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="due_at">Due at</label>
        <input class="form-control" type="datetime-local" id="due_at" name="due_at" value="<?= e($form['due_at']) ?>">
      </div>
      <div class="col-12">
        <label class="form-label" for="title">Title</label>
        <input class="form-control" id="title" name="title" maxlength="120" value="<?= e($form['title']) ?>">
      </div>
    </div>
    <button class="btn btn-primary mt-3" type="submit">Save deadline</button>
  </form>
</div></div>

<div class="table-responsive">
<table class="table align-middle">
  <thead><tr><th>Batch</th><th>What</th><th>Title</th><th>Due</th><th>Set by</th></tr></thead>
  <tbody>
  <?php foreach ($deadlines as $row): ?>
    <tr>
      <td><?= e($row['batch']) ?></td>
      <td><?= e($kinds[$row['kind']] ?? $row['kind']) ?></td>
      <td><?= e($row['title']) ?></td>
      <td><?= e((string) $row['due_at']) ?></td>
      <td><?= e($row['creator']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$deadlines): ?>
    <tr><td colspan="5" class="text-muted">No deadlines yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php page_bottom(); ?>