<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('committee');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $topicId = filter_var($_POST['topic_id'] ?? '', FILTER_VALIDATE_INT);
    $decision = (string) ($_POST['decision'] ?? '');
    $reason = trim((string) ($_POST['reason'] ?? ''));

    if (!csrf_valid() || $topicId === false || $topicId < 1) {
        flash('danger', 'Invalid request.');
    } elseif (!in_array($decision, ['approved', 'rejected', 'changes_requested'], true)) {
        flash('danger', 'Choose a decision.');
    } elseif ($decision !== 'approved' && $reason === '') {
        flash('danger', 'A written reason is required to reject a topic or request changes.');
    } elseif (mb_strlen($reason) > 2000) {
        flash('danger', 'The reason must be 2000 characters or fewer.');
    } else {
        // The decision applies only while the topic is still pending.
        $stmt = $pdo->prepare(
            'UPDATE topics
             SET status = ?, decided_by = ?, decided_at = NOW(), decision_reason = ?
             WHERE id = ? AND status = ?'
        );
        $stmt->execute([
            $decision, $user['id'], $reason === '' ? null : $reason, $topicId, 'pending',
        ]);

        if ($stmt->rowCount() === 1) {
            $info = $pdo->prepare('SELECT group_id, title FROM topics WHERE id = ?');
            $info->execute([$topicId]);
            $topicRow = $info->fetch();
            if ($topicRow) {
                $labels = [
                    'approved'          => 'approved',
                    'rejected'          => 'rejected',
                    'changes_requested' => 'returned for changes',
                ];
                notify_group(
                    (int) $topicRow['group_id'],
                    'Your topic "' . $topicRow['title'] . '" was ' . $labels[$decision] . '.',
                    '/student/topic.php'
                );
            }
            flash('success', 'Decision saved.');
        } else {
            flash('danger', 'This topic is no longer pending, so it was not changed.');
        }
    }

    redirect('/committee/topics.php');
}

$stmt = $pdo->prepare(
    'SELECT t.id, t.title, t.abstract, t.submitted_at, g.name AS group_name, s.name AS supervisor
     FROM topics t
     JOIN project_groups g ON g.id = t.group_id
     LEFT JOIN users s ON s.id = g.supervisor_id
     WHERE t.status = ?
     ORDER BY t.submitted_at'
);
$stmt->execute(['pending']);
$pending = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT t.title, t.status, t.decided_at, t.decision_reason,
            g.name AS group_name, d.name AS decided_by_name
     FROM topics t
     JOIN project_groups g ON g.id = t.group_id
     LEFT JOIN users d ON d.id = t.decided_by
     WHERE t.status <> ? AND t.status <> ?
     ORDER BY t.decided_at DESC
     LIMIT 20'
);
$stmt->execute(['pending', 'draft']);
$decided = $stmt->fetchAll();

page_top('Topic decisions');
?>
<h1 class="h3">Topic decisions</h1>

<h2 class="h5">Waiting for a decision</h2>
<?php foreach ($pending as $row): ?>
  <div class="card mb-3"><div class="card-body">
    <h3 class="h5 mb-1"><?= e($row['title']) ?></h3>
    <p class="text-muted small mb-2">
      <?= e($row['group_name']) ?> &middot;
      Supervisor: <?= e($row['supervisor'] ?? 'not allocated') ?> &middot;
      Submitted <?= e((string) $row['submitted_at']) ?>
    </p>
    <p style="white-space: pre-wrap;"><?= e($row['abstract']) ?></p>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="topic_id" value="<?= (int) $row['id'] ?>">
      <div class="mb-3">
        <label class="form-label" for="reason-<?= (int) $row['id'] ?>">
          Reason (required to reject or request changes)
        </label>
        <textarea class="form-control" id="reason-<?= (int) $row['id'] ?>" name="reason" rows="2"></textarea>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" type="submit" name="decision" value="approved">Approve</button>
        <button class="btn btn-outline-secondary" type="submit" name="decision" value="changes_requested">Request changes</button>
        <button class="btn btn-outline-danger" type="submit" name="decision" value="rejected">Reject</button>
      </div>
    </form>
  </div></div>
<?php endforeach; ?>
<?php if (!$pending): ?>
  <p class="text-muted">No topics are waiting for a decision.</p>
<?php endif; ?>

<h2 class="h5 mt-4">Recent decisions</h2>
<div class="table-responsive">
<table class="table align-middle">
  <thead><tr><th>Group</th><th>Topic</th><th>Decision</th><th>Decided by</th><th>When</th><th>Reason</th></tr></thead>
  <tbody>
  <?php foreach ($decided as $row): ?>
    <tr>
      <td><?= e($row['group_name']) ?></td>
      <td><?= e($row['title']) ?></td>
      <td><?= e(ucfirst(str_replace('_', ' ', $row['status']))) ?></td>
      <td><?= e($row['decided_by_name'] ?? '-') ?></td>
      <td><?= e((string) ($row['decided_at'] ?? '-')) ?></td>
      <td><?= e($row['decision_reason'] ?? '-') ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$decided): ?>
    <tr><td colspan="6" class="text-muted">No decisions yet.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php page_bottom(); ?>