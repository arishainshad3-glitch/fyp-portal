<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = require_role('supervisor', 'committee', 'examiner');
$pdo = db();

// A supervisor marks the groups they supervise. Committee members and examiners mark
// the evaluations they are on the panel of.
if ($user['role'] === 'supervisor') {
    $stmt = $pdo->prepare(
        'SELECT ev.id, ev.stage, ev.scheduled_at, ev.venue, g.id AS group_id, g.name AS group_name
         FROM evaluations ev
         JOIN project_groups g ON g.id = ev.group_id
         WHERE g.supervisor_id = ?
         ORDER BY ev.scheduled_at'
    );
} else {
    $stmt = $pdo->prepare(
        'SELECT ev.id, ev.stage, ev.scheduled_at, ev.venue, g.id AS group_id, g.name AS group_name
         FROM evaluation_panel p
         JOIN evaluations ev ON ev.id = p.evaluation_id
         JOIN project_groups g ON g.id = ev.group_id
         WHERE p.evaluator_id = ?
         ORDER BY ev.scheduled_at'
    );
}
$stmt->execute([$user['id']]);
// Supervisors and external examiners mark the final evaluation only.
$finalOnly = in_array($user['role'], ['supervisor', 'examiner'], true);

$evaluations = [];
foreach ($stmt->fetchAll() as $row) {
    if ($finalOnly && $row['stage'] !== 'final') {
        continue;
    }
    $evaluations[(int) $row['id']] = $row;
}

$stmt = $pdo->prepare('SELECT group_id FROM results WHERE published_at IS NOT NULL');
$stmt->execute();
$locked = array_flip(array_map('intval', array_column($stmt->fetchAll(), 'group_id')));

$stmt = $pdo->prepare('SELECT evaluation_id, score, remarks FROM marks WHERE evaluator_id = ?');
$stmt->execute([$user['id']]);
$existing = [];
foreach ($stmt->fetchAll() as $row) {
    $existing[(int) $row['evaluation_id']] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $evaluationId = filter_var($_POST['evaluation_id'] ?? '', FILTER_VALIDATE_INT);
    $remarks = trim((string) ($_POST['remarks'] ?? ''));

    if (!csrf_valid() || $evaluationId === false) {
        flash('danger', 'Invalid request.');
        redirect('/marks.php');
    }
    if (!isset($evaluations[$evaluationId])) {
        abort(404, 'Evaluation not found.');
    }

    $score = filter_var($_POST['score'] ?? '', FILTER_VALIDATE_FLOAT);

    if (isset($locked[(int) $evaluations[$evaluationId]['group_id']])) {
        flash('danger', 'Results are already published, so marks can no longer be changed.');
    } elseif ($score === false) {
        flash('danger', 'Enter the mark as a number.');
    } elseif ($score < 0 || $score > 100) {
        flash('danger', 'A mark must be between 0 and 100.');
    } elseif (mb_strlen($remarks) > 2000) {
        flash('danger', 'Remarks must be 2000 characters or fewer.');
    } else {
        // One mark per evaluator per evaluation: entering it again replaces it.
        $stmt = $pdo->prepare(
            'INSERT INTO marks (evaluation_id, evaluator_id, evaluator_role, score, remarks)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE score = VALUES(score), remarks = VALUES(remarks), entered_at = NOW()'
        );
        $stmt->execute([
            $evaluationId, $user['id'], $user['role'],
            number_format(round($score, 2), 2, '.', ''),
            $remarks === '' ? null : $remarks,
        ]);
        flash('success', 'Mark saved.');
    }

    redirect('/marks.php');
}

page_top('Marks');
?>
<h1 class="h3">Marks</h1>

<?php foreach ($evaluations as $id => $row): ?>
  <?php
    $mine = $existing[$id] ?? null;
    $isLocked = isset($locked[(int) $row['group_id']]);
  ?>
  <div class="card mb-3"><div class="card-body">
    <h2 class="h5 mb-1"><?= e($row['group_name']) ?> &middot; <?= e(ucfirst($row['stage'])) ?> evaluation</h2>
    <p class="text-muted small"><?= e((string) $row['scheduled_at']) ?> &middot; <?= e($row['venue']) ?></p>

    <?php if ($isLocked): ?>
      <p class="mb-0">Results are published.
        <?php if ($mine): ?>Your mark: <strong><?= e(number_format((float) $mine['score'], 2)) ?></strong><?php endif; ?>
      </p>
    <?php else: ?>
      <form method="post" class="row g-3 align-items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="evaluation_id" value="<?= $id ?>">
        <div class="col-md-3">
          <label class="form-label" for="score-<?= $id ?>">Mark (0 to 100)</label>
          <input class="form-control" type="number" min="0" max="100" step="0.01"
                 id="score-<?= $id ?>" name="score"
                 value="<?= $mine ? e(number_format((float) $mine['score'], 2, '.', '')) : '' ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="remarks-<?= $id ?>">Remarks (optional)</label>
          <input class="form-control" id="remarks-<?= $id ?>" name="remarks" maxlength="2000"
                 value="<?= $mine ? e((string) ($mine['remarks'] ?? '')) : '' ?>">
        </div>
        <div class="col-md-3">
          <button class="btn btn-primary w-100" type="submit"><?= $mine ? 'Update mark' : 'Save mark' ?></button>
        </div>
      </form>
    <?php endif; ?>
  </div></div>
<?php endforeach; ?>
<?php if (!$evaluations): ?>
    <p class="text-muted">
    <?= $finalOnly ? 'You have no final evaluations to mark yet.' : 'You have no evaluations to mark yet.' ?>
  </p>
<?php endif; ?>
<?php page_bottom(); ?>