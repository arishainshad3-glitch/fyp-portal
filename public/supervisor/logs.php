<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('supervisor');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $logId = filter_var($_POST['log_id'] ?? '', FILTER_VALIDATE_INT);
    $decision = (string) ($_POST['decision'] ?? '');
    $feedback = trim((string) ($_POST['feedback'] ?? ''));

    if (!csrf_valid() || $logId === false || $logId < 1) {
        flash('danger', 'Invalid request.');
        redirect('/supervisor/logs.php');
    }

    // The log must belong to one of this supervisor's groups.
    $stmt = $pdo->prepare(
        'SELECT l.id, l.group_id, l.week_no
         FROM progress_logs l
         JOIN project_groups g ON g.id = l.group_id
         WHERE l.id = ? AND g.supervisor_id = ?'
    );
    $stmt->execute([$logId, $user['id']]);
    $log = $stmt->fetch();
    if (!$log) {
        abort(404, 'Log not found.');
    }

    if (!in_array($decision, ['approved', 'needs_work'], true)) {
        flash('danger', 'Choose approve or return.');
    } elseif ($decision === 'needs_work' && $feedback === '') {
        flash('danger', 'Feedback is required when you return a log.');
    } elseif (mb_strlen($feedback) > 2000) {
        flash('danger', 'Feedback must be 2000 characters or fewer.');
    } else {
        $stmt = $pdo->prepare(
            'UPDATE progress_logs
             SET status = ?, feedback = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND status = ?'
        );
        $stmt->execute([
            $decision, $feedback === '' ? null : $feedback, $user['id'], $logId, 'submitted',
        ]);

        if ($stmt->rowCount() === 1) {
            notify_group(
                (int) $log['group_id'],
                'Your week ' . (int) $log['week_no'] . ' log was '
                    . ($decision === 'approved' ? 'approved.' : 'returned with feedback.'),
                '/student/logs.php'
            );
            flash('success', 'Review saved.');
        } else {
            flash('danger', 'This log has already been reviewed.');
        }
    }

    redirect('/supervisor/logs.php');
}

$stmt = $pdo->prepare(
    'SELECT l.id, l.week_no, l.summary, l.next_steps, l.status, l.feedback,
            l.submitted_at, g.name AS group_name
     FROM progress_logs l
     JOIN project_groups g ON g.id = l.group_id
     WHERE g.supervisor_id = ?
     ORDER BY l.submitted_at DESC'
);
$stmt->execute([$user['id']]);
$all = $stmt->fetchAll();

$pending = array_filter($all, static fn (array $row): bool => $row['status'] === 'submitted');
$reviewed = array_filter($all, static fn (array $row): bool => $row['status'] !== 'submitted');

page_top('Progress logs');
?>
<h1 class="h3">Progress logs</h1>

<h2 class="h5">Waiting for review</h2>
<?php foreach ($pending as $row): ?>
  <div class="card mb-3"><div class="card-body">
    <h3 class="h6 mb-1"><?= e($row['group_name']) ?> &middot; Week <?= (int) $row['week_no'] ?></h3>
    <p class="mb-1" style="white-space: pre-wrap;"><?= e($row['summary']) ?></p>
    <p class="text-muted small" style="white-space: pre-wrap;">Next: <?= e($row['next_steps']) ?></p>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="log_id" value="<?= (int) $row['id'] ?>">
      <div class="mb-3">
        <label class="form-label" for="fb-<?= (int) $row['id'] ?>">Feedback (required to return a log)</label>
        <textarea class="form-control" id="fb-<?= (int) $row['id'] ?>" name="feedback" rows="2"></textarea>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit" name="decision" value="approved">Approve</button>
        <button class="btn btn-outline-secondary" type="submit" name="decision" value="needs_work">Return with feedback</button>
      </div>
    </form>
  </div></div>
<?php endforeach; ?>
<?php if (!$pending): ?>
  <p class="text-muted">Nothing is waiting for review.</p>
<?php endif; ?>

<h2 class="h5 mt-4">Reviewed</h2>
<div class="table-responsive">
<table class="table align-middle">
  <thead><tr><th>Group</th><th>Week</th><th>Status</th><th>Feedback</th></tr></thead>
  <tbody>
  <?php foreach ($reviewed as $row): ?>
    <tr>
      <td><?= e($row['group_name']) ?></td>
      <td><?= (int) $row['week_no'] ?></td>
      <td><?= e(ucfirst(str_replace('_', ' ', $row['status']))) ?></td>
      <td><?= e($row['feedback'] ?? '-') ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$reviewed): ?>
    <tr><td colspan="4" class="text-muted">No reviewed logs yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php page_bottom(); ?>