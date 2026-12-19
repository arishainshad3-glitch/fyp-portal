<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('committee');
$pdo = db();

$stages = [
    'proposal' => 'Proposal Defence',
    'mid' => 'Mid evaluation',
    'final' => 'Final evaluation'
];
$stmt = $pdo->prepare('SELECT id, name, supervisor_id FROM project_groups ORDER BY name');
$stmt->execute();
$groups = [];
foreach ($stmt->fetchAll() as $row) {
    $groups[(int) $row['id']] = $row;
}

$stmt = $pdo->prepare('SELECT id, name, role FROM users WHERE role IN (?, ?) AND is_active = 1 ORDER BY role, name');
$stmt->execute(['committee', 'examiner']);
$candidates = [];
foreach ($stmt->fetchAll() as $row) {
    $candidates[(int) $row['id']] = $row;
}

$form = ['group_id' => '', 'stage' => 'mid', 'scheduled_at' => '', 'venue' => ''];
$selectedPanel = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $field) {
        $form[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $selectedPanel = array_values(array_unique(array_map('intval', (array) ($_POST['panel'] ?? []))));

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }

    $groupId = filter_var($form['group_id'], FILTER_VALIDATE_INT);
    if ($groupId === false || !isset($groups[$groupId])) {
        $errors[] = 'Choose a group.';
    }
    if (!isset($stages[$form['stage']])) {
        $errors[] = 'Choose a stage.';
    }

    $when = DateTime::createFromFormat('Y-m-d\TH:i', $form['scheduled_at']);
    if (!$when || $when->format('Y-m-d\TH:i') !== $form['scheduled_at']) {
        $errors[] = 'Choose a valid date and time.';
    }

    if ($form['venue'] === '') {
        $errors[] = 'Venue is required.';
    } elseif (mb_strlen($form['venue']) > 120) {
        $errors[] = 'Venue must be 120 characters or fewer.';
    }

    $hasCommittee = false;
    $hasExaminer = false;
    foreach ($selectedPanel as $panelId) {
        if (!isset($candidates[$panelId])) {
            $errors[] = 'The panel contains someone who cannot be on it.';
            break;
        }
        if ($candidates[$panelId]['role'] === 'committee') {
            $hasCommittee = true;
        } else {
            $hasExaminer = true;
        }
    }
    if (!$hasCommittee || !$hasExaminer) {
        $errors[] = 'The panel needs at least one committee member and one external examiner.';
    }
        // Two evaluations cannot use the same venue at the same time.
    if (!$errors) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM evaluations
             WHERE venue = ? AND scheduled_at = ? AND NOT (group_id = ? AND stage = ?)'
        );
        $stmt->execute([$form['venue'], $when->format('Y-m-d H:i:00'), $groupId, $form['stage']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'That venue is already booked at that time.';
        }
    }

    if (!$errors) {
        $rescheduled = false;

        try {
            $pdo->beginTransaction();

            // One evaluation per group per stage: scheduling again reschedules it.
            $stmt = $pdo->prepare('SELECT id FROM evaluations WHERE group_id = ? AND stage = ? FOR UPDATE');
            $stmt->execute([$groupId, $form['stage']]);
            $existingId = $stmt->fetchColumn();

            if ($existingId !== false) {
                $evaluationId = (int) $existingId;
                $stmt = $pdo->prepare('UPDATE evaluations SET scheduled_at = ?, venue = ? WHERE id = ?');
                $stmt->execute([$when->format('Y-m-d H:i:00'), $form['venue'], $evaluationId]);

                $stmt = $pdo->prepare('DELETE FROM evaluation_panel WHERE evaluation_id = ?');
                $stmt->execute([$evaluationId]);
                $rescheduled = true;
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO evaluations (group_id, stage, scheduled_at, venue, created_by)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$groupId, $form['stage'], $when->format('Y-m-d H:i:00'), $form['venue'], $user['id']]);
                $evaluationId = (int) $pdo->lastInsertId();
            }

            $stmt = $pdo->prepare('INSERT INTO evaluation_panel (evaluation_id, evaluator_id) VALUES (?, ?)');
            foreach ($selectedPanel as $panelId) {
                $stmt->execute([$evaluationId, $panelId]);
            }

            $pdo->commit();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }

        $text = $stages[$form['stage']] . ' ' . ($rescheduled ? 'rescheduled' : 'scheduled')
            . ' for ' . $groups[$groupId]['name'] . ': ' . $when->format('d M Y, H:i')
            . ', ' . $form['venue'] . '.';

        notify_group($groupId, $text, '/student/dashboard.php');
        if ($groups[$groupId]['supervisor_id'] !== null) {
            notify((int) $groups[$groupId]['supervisor_id'], $text, '/marks.php');
        }
        foreach ($selectedPanel as $panelId) {
            notify($panelId, $text, '/marks.php');
        }

        flash('success', $rescheduled ? 'Evaluation rescheduled.' : 'Evaluation scheduled.');
        redirect('/committee/evaluations.php');
    }
}

$stmt = $pdo->prepare(
    'SELECT ev.id, g.name AS group_name, ev.stage, ev.scheduled_at, ev.venue,
            GROUP_CONCAT(u.name ORDER BY u.name SEPARATOR \', \') AS panel
     FROM evaluations ev
     JOIN project_groups g ON g.id = ev.group_id
     LEFT JOIN evaluation_panel p ON p.evaluation_id = ev.id
     LEFT JOIN users u ON u.id = p.evaluator_id
     GROUP BY ev.id, g.name, ev.stage, ev.scheduled_at, ev.venue
     ORDER BY ev.scheduled_at'
);
$stmt->execute();
$evaluations = $stmt->fetchAll();

page_top('Evaluations');
?>
<h1 class="h3">Evaluations</h1>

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
  <h2 class="h5 mb-3">Schedule or reschedule an evaluation</h2>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label" for="group_id">Group</label>
        <select class="form-select" id="group_id" name="group_id">
          <option value="">Choose a group</option>
          <?php foreach ($groups as $id => $row): ?>
            <option value="<?= $id ?>" <?= $form['group_id'] === (string) $id ? 'selected' : '' ?>><?= e($row['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="stage">Stage</label>
        <select class="form-select" id="stage" name="stage">
          <?php foreach ($stages as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $form['stage'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label" for="scheduled_at">Date and time</label>
        <input class="form-control" type="datetime-local" id="scheduled_at" name="scheduled_at" value="<?= e($form['scheduled_at']) ?>">
      </div>
      <div class="col-12">
        <label class="form-label" for="venue">Venue</label>
        <input class="form-control" id="venue" name="venue" maxlength="120" value="<?= e($form['venue']) ?>">
      </div>
      <div class="col-12">
        <div class="form-label">Panel (at least one committee member and one external examiner)</div>
        <?php foreach ($candidates as $id => $row): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="panel[]" id="panel-<?= $id ?>"
                   value="<?= $id ?>" <?= in_array($id, $selectedPanel, true) ? 'checked' : '' ?>>
            <label class="form-check-label" for="panel-<?= $id ?>">
              <?= e($row['name']) ?> (<?= e(ucfirst($row['role'])) ?>)
            </label>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <button class="btn btn-primary mt-3" type="submit">Save evaluation</button>
  </form>
</div></div>

<div class="table-responsive">
<table class="table align-middle">
  <thead><tr><th>Group</th><th>Stage</th><th>When</th><th>Venue</th><th>Panel</th></tr></thead>
  <tbody>
  <?php foreach ($evaluations as $row): ?>
    <tr>
      <td><?= e($row['group_name']) ?></td>
      <td><?= e($stages[$row['stage']] ?? $row['stage']) ?></td>
      <td><?= e((string) $row['scheduled_at']) ?></td>
      <td><?= e($row['venue']) ?></td>
      <td><?= e($row['panel'] ?? '-') ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$evaluations): ?>
    <tr><td colspan="5" class="text-muted">No evaluations scheduled yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php page_bottom(); ?>