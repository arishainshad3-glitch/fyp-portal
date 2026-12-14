<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('student');
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT g.id, g.name
     FROM group_members m
     JOIN project_groups g ON g.id = m.group_id
     WHERE m.student_id = ?'
);
$stmt->execute([$user['id']]);
$group = $stmt->fetch();

$topic = null;
$logCount = 0;
$docCount = 0;
$nextEvaluation = null;
$resultPublished = false;

if ($group) {
    $stmt = $pdo->prepare('SELECT title, status FROM topics WHERE group_id = ?');
    $stmt->execute([$group['id']]);
    $topic = $stmt->fetch() ?: null;

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM progress_logs WHERE group_id = ?');
    $stmt->execute([$group['id']]);
    $logCount = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM documents WHERE group_id = ?');
    $stmt->execute([$group['id']]);
    $docCount = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT stage, scheduled_at, venue FROM evaluations
         WHERE group_id = ? AND scheduled_at >= NOW() ORDER BY scheduled_at LIMIT 1'
    );
    $stmt->execute([$group['id']]);
    $nextEvaluation = $stmt->fetch() ?: null;

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM results WHERE group_id = ? AND published_at IS NOT NULL');
    $stmt->execute([$group['id']]);
    $resultPublished = (int) $stmt->fetchColumn() > 0;
}

$batchId = (int) ($user['batch_id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT title, due_at FROM deadlines WHERE batch_id = ? AND due_at >= NOW() ORDER BY due_at LIMIT 5'
);
$stmt->execute([$batchId]);
$deadlines = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT DATE(due_at) AS d FROM deadlines
     WHERE batch_id = ? AND DATE_FORMAT(due_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')"
);
$stmt->execute([$batchId]);
$marked = array_column($stmt->fetchAll(), 'd');

$stmt = $pdo->prepare(
    'SELECT message, link, read_at, created_at FROM notifications
     WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5'
);
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT title, created_at FROM announcements
     WHERE batch_id IS NULL OR batch_id = ? ORDER BY created_at DESC LIMIT 3'
);
$stmt->execute([$batchId]);
$announcements = $stmt->fetchAll();

// The most useful next step for this student.
if (!$group) {
    $nextText = 'Start by creating a group or joining an open one.';
    $nextLabel = 'Create or join a group';
    $nextLink = '/student/group.php';
} elseif (!$topic) {
    $nextText = 'Your group has no topic yet. Submit one for approval.';
    $nextLabel = 'Submit a topic';
    $nextLink = '/student/topic.php';
} elseif ($deadlines) {
    $nextText = 'Next deadline: ' . $deadlines[0]['title'] . ', ' . short_date($deadlines[0]['due_at']) . '.';
    $nextLabel = 'Upload a document';
    $nextLink = '/student/documents.php';
} else {
    $nextText = 'Keep your weekly progress log up to date.';
    $nextLabel = 'Write a progress log';
    $nextLink = '/student/logs.php';
}

page_top('Dashboard');
?>
<div class="banner">
  <div>
    <h2>Welcome, <?= e(first_name($user['name'])) ?>!</h2>
    <p><?= e($nextText) ?></p>
    <a class="btn btn-primary" href="<?= e($nextLink) ?>"><?= e($nextLabel) ?></a>
  </div>
  <i class="bi bi-mortarboard banner-icon"></i>
</div>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3">
    <?php stat_card('bi-people', 'My group', $group ? $group['name'] : 'Not in a group', 'sky', '/student/group.php'); ?>
  </div>
  <div class="col-sm-6 col-xl-3">
    <?php stat_card('bi-lightbulb', 'Topic status', $topic ? status_label($topic['status']) : 'Not submitted', 'gold', '/student/topic.php'); ?>
  </div>
  <div class="col-sm-6 col-xl-3">
    <?php stat_card('bi-journal-text', 'Progress logs', (string) $logCount, 'green', '/student/logs.php'); ?>
  </div>
  <div class="col-sm-6 col-xl-3">
    <?php stat_card('bi-folder2-open', 'Documents uploaded', (string) $docCount, 'sand', '/student/documents.php'); ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <section class="widget">
      <header class="widget-head">
        <h2><i class="bi bi-alarm"></i> Upcoming deadlines</h2>
        <a href="/student/documents.php">Documents <i class="bi bi-chevron-right"></i></a>
      </header>
      <div class="widget-body flush">
        <table class="table align-middle">
          <thead><tr><th>What</th><th>Due</th></tr></thead>
          <tbody>
          <?php foreach ($deadlines as $row): ?>
            <tr><td><?= e($row['title']) ?></td><td><?= e(short_date($row['due_at'])) ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$deadlines): ?>
            <tr><td colspan="2" class="text-muted">No upcoming deadlines.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="widget">
      <header class="widget-head">
        <h2><i class="bi bi-bell"></i> Recent notifications</h2>
        <a href="/notifications.php">View all <i class="bi bi-chevron-right"></i></a>
      </header>
      <div class="widget-body">
        <?php if ($notifications): ?>
          <ul class="item-list">
            <?php foreach ($notifications as $row): ?>
              <li>
                <a class="<?= $row['read_at'] === null ? 'unread' : '' ?>" href="<?= e($row['link']) ?>"><?= e($row['message']) ?></a>
                <span class="sub"><?= e(short_date($row['created_at'])) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="widget-empty">You have no notifications yet.</p>
        <?php endif; ?>
      </div>
    </section>
  </div>

  <div class="col-lg-4">
    <section class="widget">
      <header class="widget-head"><h2><i class="bi bi-calendar3"></i> Calendar</h2></header>
      <div class="widget-body"><?php calendar_widget($marked); ?></div>
    </section>

    <section class="widget">
      <header class="widget-head"><h2><i class="bi bi-clipboard-check"></i> Evaluation and results</h2></header>
      <div class="widget-body">
        <?php if ($nextEvaluation): ?>
          <p class="mb-1"><strong><?= e(ucfirst($nextEvaluation['stage'])) ?> evaluation</strong></p>
          <p class="text-muted mb-2"><?= e(short_date($nextEvaluation['scheduled_at'])) ?>, <?= e($nextEvaluation['venue']) ?></p>
        <?php else: ?>
          <p class="text-muted mb-2">No evaluation scheduled yet.</p>
        <?php endif; ?>
        <a href="/student/results.php"><?= $resultPublished ? 'Your results are published' : 'Results are not published yet' ?></a>
      </div>
    </section>

    <section class="widget">
      <header class="widget-head">
        <h2><i class="bi bi-megaphone"></i> Announcements</h2>
        <a href="/announcements.php">View all <i class="bi bi-chevron-right"></i></a>
      </header>
      <div class="widget-body">
        <?php if ($announcements): ?>
          <ul class="item-list">
            <?php foreach ($announcements as $row): ?>
              <li><span><?= e($row['title']) ?><span class="sub"><?= e(short_date($row['created_at'])) ?></span></span></li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="widget-empty">No announcements.</p>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
<?php page_bottom(); ?>