<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('supervisor');
$pdo = db();
$uid = (int) $user['id'];

$stmt = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM project_groups WHERE supervisor_id = ?) AS groups_total,
        (SELECT COUNT(*) FROM progress_logs l JOIN project_groups g ON g.id = l.group_id
          WHERE g.supervisor_id = ? AND l.status = ?) AS logs_waiting,
        (SELECT COUNT(*) FROM topics t JOIN project_groups g ON g.id = t.group_id
          WHERE g.supervisor_id = ? AND t.status = ?) AS topics_pending,
        (SELECT COUNT(*) FROM evaluations ev JOIN project_groups g ON g.id = ev.group_id
          WHERE g.supervisor_id = ? AND ev.scheduled_at >= NOW()) AS evals_upcoming'
);
$stmt->execute([$uid, $uid, 'submitted', $uid, 'pending', $uid]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT g.name AS group_name, t.title, t.status,
            (SELECT COUNT(*) FROM progress_logs l WHERE l.group_id = g.id) AS logs
     FROM project_groups g
     LEFT JOIN topics t ON t.group_id = g.id
     WHERE g.supervisor_id = ?
     ORDER BY g.name'
);
$stmt->execute([$uid]);
$groups = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT g.name AS group_name, l.week_no, l.submitted_at
     FROM progress_logs l
     JOIN project_groups g ON g.id = l.group_id
     WHERE g.supervisor_id = ? AND l.status = ?
     ORDER BY l.submitted_at LIMIT 5'
);
$stmt->execute([$uid, 'submitted']);
$waiting = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT g.name AS group_name, ev.stage, ev.scheduled_at, ev.venue
     FROM evaluations ev
     JOIN project_groups g ON g.id = ev.group_id
     WHERE g.supervisor_id = ? AND ev.scheduled_at >= NOW()
     ORDER BY ev.scheduled_at LIMIT 5'
);
$stmt->execute([$uid]);
$evaluations = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT DATE(ev.scheduled_at) AS d
     FROM evaluations ev
     JOIN project_groups g ON g.id = ev.group_id
     WHERE g.supervisor_id = ? AND DATE_FORMAT(ev.scheduled_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')"
);
$stmt->execute([$uid]);
$marked = array_column($stmt->fetchAll(), 'd');

page_top('Dashboard');
?>
<div class="banner">
  <div>
    <h2>Welcome, <?= e(first_name($user['name'])) ?>!</h2>
    <p>
      <?php if ((int) $stats['logs_waiting'] > 0): ?>
        <?= (int) $stats['logs_waiting'] ?> progress log(s) are waiting for your review.
      <?php else: ?>
        You are all caught up. No logs are waiting for review.
      <?php endif; ?>
    </p>
    <a class="btn btn-primary" href="/supervisor/logs.php">Review logs</a>
  </div>
  <i class="bi bi-journal-check banner-icon"></i>
</div>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-people', 'My groups', (string) $stats['groups_total'], 'sky'); ?></div>
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-journal-check', 'Logs to review', (string) $stats['logs_waiting'], 'gold', '/supervisor/logs.php'); ?></div>
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-lightbulb', 'Topics pending', (string) $stats['topics_pending'], 'sand'); ?></div>
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-clipboard-check', 'Upcoming evaluations', (string) $stats['evals_upcoming'], 'green', '/marks.php'); ?></div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <section class="widget">
      <header class="widget-head"><h2><i class="bi bi-people"></i> My groups</h2></header>
      <div class="widget-body flush">
        <table class="table align-middle">
          <thead><tr><th>Group</th><th>Topic</th><th>Status</th><th>Logs</th></tr></thead>
          <tbody>
          <?php foreach ($groups as $row): ?>
            <tr>
              <td><?= e($row['group_name']) ?></td>
              <td><?= e($row['title'] ?? 'No topic yet') ?></td>
              <td><?= e(status_label($row['status'])) ?></td>
              <td><?= (int) $row['logs'] ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$groups): ?>
            <tr><td colspan="4" class="text-muted">No groups are assigned to you yet.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="widget">
      <header class="widget-head">
        <h2><i class="bi bi-hourglass-split"></i> Logs waiting for review</h2>
        <a href="/supervisor/logs.php">Open <i class="bi bi-chevron-right"></i></a>
      </header>
      <div class="widget-body">
        <?php if ($waiting): ?>
          <ul class="item-list">
            <?php foreach ($waiting as $row): ?>
              <li>
                <span><?= e($row['group_name']) ?>, week <?= (int) $row['week_no'] ?></span>
                <span class="sub"><?= e(short_date($row['submitted_at'])) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="widget-empty">Nothing is waiting.</p>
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
      <header class="widget-head"><h2><i class="bi bi-clipboard-check"></i> Upcoming evaluations</h2></header>
      <div class="widget-body">
        <?php if ($evaluations): ?>
          <ul class="item-list">
            <?php foreach ($evaluations as $row): ?>
              <li>
                <span><?= e($row['group_name']) ?>, <?= e($row['stage']) ?>
                  <span class="sub"><?= e(short_date($row['scheduled_at'])) ?>, <?= e($row['venue']) ?></span>
                </span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="widget-empty">No evaluations scheduled.</p>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
<?php page_bottom(); ?>