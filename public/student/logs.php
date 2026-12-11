<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('student');
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT g.id, g.name, g.batch_id, g.supervisor_id
     FROM group_members m
     JOIN project_groups g ON g.id = m.group_id
     WHERE m.student_id = ?'
);
$stmt->execute([$user['id']]);
$group = $stmt->fetch();

if (!$group) {
    flash('warning', 'Join or create a group before writing progress logs.');
    redirect('/student/group.php');
}

// The week number is calculated on the server from the batch start date.
$stmt = $pdo->prepare('SELECT starts_on FROM batches WHERE id = ?');
$stmt->execute([$group['batch_id']]);
$startsOn = (string) $stmt->fetchColumn();
$days = (int) (new DateTimeImmutable($startsOn))->diff(new DateTimeImmutable('today'))->format('%r%a');
$currentWeek = $days >= 0 ? intdiv($days, 7) + 1 : 0;

$stmt = $pdo->prepare('SELECT id FROM progress_logs WHERE group_id = ? AND week_no = ?');
$stmt->execute([$group['id'], $currentWeek]);
$thisWeek = $stmt->fetch();

// A log the supervisor returned can be revised.
$revising = null;
$reviseId = filter_var($_GET['revise'] ?? ($_POST['log_id'] ?? ''), FILTER_VALIDATE_INT);
if ($reviseId !== false && $reviseId > 0) {
    $stmt = $pdo->prepare(
        'SELECT id, week_no, summary, next_steps, feedback
         FROM progress_logs WHERE id = ? AND group_id = ? AND status = ?'
    );
    $stmt->execute([$reviseId, $group['id'], 'needs_work']);
    $revising = $stmt->fetch() ?: null;
}

$form = [
    'summary'    => $revising['summary'] ?? '',
    'next_steps' => $revising['next_steps'] ?? '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['summary'] = trim((string) ($_POST['summary'] ?? ''));
    $form['next_steps'] = trim((string) ($_POST['next_steps'] ?? ''));

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    foreach (['summary' => 'What you did', 'next_steps' => 'Next steps'] as $field => $label) {
        $length = mb_strlen($form[$field]);
        if ($length < 10) {
            $errors[] = $label . ' must be at least 10 characters.';
        } elseif ($length > 5000) {
            $errors[] = $label . ' must be 5000 characters or fewer.';
        }
    }

    if (!$errors) {
        $week = $currentWeek;

        if ($revising) {
            $week = (int) $revising['week_no'];
            $stmt = $pdo->prepare(
                'UPDATE progress_logs
                 SET summary = ?, next_steps = ?, status = ?, submitted_by = ?, submitted_at = NOW()
                 WHERE id = ? AND group_id = ? AND status = ?'
            );
            $stmt->execute([
                $form['summary'], $form['next_steps'], 'submitted', $user['id'],
                $revising['id'], $group['id'], 'needs_work',
            ]);
            if ($stmt->rowCount() !== 1) {
                $errors[] = 'This log can no longer be revised.';
            }
        } elseif ($currentWeek < 1) {
            $errors[] = 'The batch has not started yet, so there is no week to log.';
        } elseif ($thisWeek) {
            $errors[] = 'Your group has already submitted a log for week ' . $currentWeek . '.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO progress_logs (group_id, week_no, summary, next_steps, status, submitted_by)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $group['id'], $currentWeek, $form['summary'], $form['next_steps'],
                    'submitted', $user['id'],
                ]);
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $errors[] = 'Your group has already submitted a log for week ' . $currentWeek . '.';
                } else {
                    throw $ex;
                }
            }
        }

        if (!$errors) {
            if ($group['supervisor_id'] !== null) {
                notify(
                    (int) $group['supervisor_id'],
                    'Week ' . $week . ' progress log from ' . $group['name'] . '.',
                    '/supervisor/logs.php'
                );
            }
            flash('success', 'Progress log submitted.');
            redirect('/student/logs.php');
        }
    }
}

$stmt = $pdo->prepare(
    'SELECT l.id, l.week_no, l.summary, l.next_steps, l.status, l.feedback,
            l.submitted_at, r.name AS reviewer
     FROM progress_logs l
     LEFT JOIN users r ON r.id = l.reviewed_by
     WHERE l.group_id = ?
     ORDER BY l.week_no DESC'
);
$stmt->execute([$group['id']]);
$logs = $stmt->fetchAll();

$badges = ['submitted' => 'secondary', 'approved' => 'success', 'needs_work' => 'warning'];

page_top('Progress logs');
?>
<h1 class="h3">Progress logs</h1>
<p class="text-muted">
  Group: <?= e($group['name']) ?>
  <?php if ($currentWeek > 0): ?> &middot; This is week <?= $currentWeek ?><?php endif; ?>
</p>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if ($revising || (!$thisWeek && $currentWeek > 0)): ?>
  <div class="card mb-4"><div class="card-body">
    <h2 class="h5 mb-3">
      <?= $revising ? 'Revise the week ' . (int) $revising['week_no'] . ' log' : 'Week ' . $currentWeek . ' log' ?>
    </h2>
    <?php if ($revising && $revising['feedback']): ?>
      <div class="alert alert-warning"><strong>Supervisor feedback:</strong> <?= e($revising['feedback']) ?></div>
    <?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <?php if ($revising): ?>
        <input type="hidden" name="log_id" value="<?= (int) $revising['id'] ?>">
      <?php endif; ?>
      <div class="mb-3">
        <label class="form-label" for="summary">What did the group do this week?</label>
        <textarea class="form-control" id="summary" name="summary" rows="4"><?= e($form['summary']) ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label" for="next_steps">Next steps</label>
        <textarea class="form-control" id="next_steps" name="next_steps" rows="3"><?= e($form['next_steps']) ?></textarea>
      </div>
      <button class="btn btn-primary" type="submit"><?= $revising ? 'Resubmit log' : 'Submit log' ?></button>
      <?php if ($revising): ?>
        <a class="btn btn-link" href="/student/logs.php">Cancel</a>
      <?php endif; ?>
    </form>
  </div></div>
<?php elseif ($thisWeek): ?>
  <div class="alert alert-info">Your group has already submitted its log for week <?= $currentWeek ?>.</div>
<?php endif; ?>

<h2 class="h5">Previous logs</h2>
<?php foreach ($logs as $row): ?>
  <div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between align-items-start">
      <h3 class="h6 mb-1">Week <?= (int) $row['week_no'] ?></h3>
      <span class="badge text-bg-<?= e($badges[$row['status']] ?? 'secondary') ?>">
        <?= e(ucfirst(str_replace('_', ' ', $row['status']))) ?>
      </span>
    </div>
    <p class="mb-1" style="white-space: pre-wrap;"><?= e($row['summary']) ?></p>
    <p class="text-muted small mb-2" style="white-space: pre-wrap;">Next: <?= e($row['next_steps']) ?></p>
    <?php if ($row['feedback']): ?>
      <div class="alert alert-light border mb-2">
        <strong>Feedback<?= $row['reviewer'] ? ' from ' . e($row['reviewer']) : '' ?>:</strong>
        <?= e($row['feedback']) ?>
      </div>
    <?php endif; ?>
    <?php if ($row['status'] === 'needs_work'): ?>
      <a class="btn btn-sm btn-outline-primary" href="/student/logs.php?revise=<?= (int) $row['id'] ?>">Revise</a>
    <?php endif; ?>
  </div></div>
<?php endforeach; ?>
<?php if (!$logs): ?>
  <p class="text-muted">No logs yet.</p>
<?php endif; ?>
<?php page_bottom(); ?>