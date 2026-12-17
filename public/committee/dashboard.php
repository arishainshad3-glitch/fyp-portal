<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('committee');
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM project_groups) AS groups_total,
        (SELECT COUNT(*) FROM project_groups WHERE supervisor_id IS NULL) AS no_supervisor,
        (SELECT COUNT(*) FROM topics WHERE status = ?) AS pending_topics,
        (SELECT COUNT(*) FROM evaluations ev
          WHERE ev.stage = ? AND NOT EXISTS (
            SELECT 1 FROM results r WHERE r.group_id = ev.group_id AND r.published_at IS NOT NULL
          )) AS unpublished'
);
$stmt->execute(['pending', 'final']);
$stats = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT t.title, g.name AS group_name, t.submitted_at
     FROM topics t
     JOIN project_groups g ON g.id = t.group_id
     WHERE t.status = ?
     ORDER BY t.submitted_at LIMIT 5'
);
$stmt->execute(['pending']);
$pendingTopics = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT g.name AS group_name, ev.stage, ev.scheduled_at, ev.venue
     FROM evaluations ev
     JOIN project_groups g ON g.id = ev.group_id
     WHERE ev.scheduled_at >= NOW()
     ORDER BY ev.scheduled_at LIMIT 5'
);
$stmt->execute();
$evaluations = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT b.name AS batch, d.title, d.due_at
     FROM deadlines d
     JOIN batches b ON b.id = d.batch_id
     WHERE d.due_at >= NOW()
     ORDER BY d.due_at LIMIT 5'
);
$stmt->execute();
$deadlines = $stmt->fetchAll();

// Groups with no progress log in the last two weeks.
$stmt = $pdo->prepare(
    'SELECT g.name
     FROM project_groups g
     WHERE NOT EXISTS (
         SELECT 1 FROM progress_logs l
         WHERE l.group_id = g.id AND l.submitted_at > DATE_SUB(NOW(), INTERVAL 14 DAY)
     )
     ORDER BY g.name LIMIT 5'
);
$stmt->execute();
$attention = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT DATE(due_at) AS d FROM deadlines
     WHERE DATE_FORMAT(due_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')
     UNION
     SELECT DATE(scheduled_at) AS d FROM evaluations
     WHERE DATE_FORMAT(scheduled_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')"
);
$stmt->execute();
$marked = array_column($stmt->fetchAll(), 'd');
$stmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM topics GROUP BY status ORDER BY status');
$stmt->execute();
$topicCounts = $stmt->fetchAll();

page_top('Dashboard');
?>
<div class="banner">
  <div>
    <h2>Welcome, <?= e(first_name($user['name'])) ?>!</h2>
    <p>
      <?php if ((int) $stats['pending_topics'] > 0): ?>
        <?= (int) $stats['pending_topics'] ?> topic(s) are waiting for a decision.
      <?php else: ?>
        No topics are waiting for a decision.
      <?php endif; ?>
    </p>
    <a class="btn btn-primary" href="/committee/topics.php">Review topics</a>
  </div>
  <i class="bi bi-diagram-3 banner-icon"></i>
</div>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-people', 'Groups in the batch', (string) $stats['groups_total'], 'sky'); ?></div>
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-person-x', 'Without a supervisor', (string) $stats['no_supervisor'], 'gold', '/committee/allocate.php'); ?></div>
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-lightbulb', 'Topics to decide', (string) $stats['pending_topics'], 'sand', '/committee/topics.php'); ?></div>
  <div class="col-sm-6 col-xl-3"><?php stat_card('bi-award', 'Results to publish', (string) $stats['unpublished'], 'green', '/committee/results.php'); ?></div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <section class="widget">
      <header class="widget-head">
        <h2><i class="bi bi-lightbulb"></i> Topics waiting for a decision</h2>
        <a href="/committee/topics.php">Open <i class="bi bi-chevron-right"></i></a>
      </header>
      <div class="widget-body">
        <?php if ($pendingTopics): ?>
          <ul class="item-list">
            <?php foreach ($pendingTopics as $row): ?>
              <li>
                <span><?= e($row['title']) ?><span class="sub"><?= e($row['group_name']) ?></span></span>
                <span class="sub"><?= e(short_date($row['submitted_at'])) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="widget-empty">Nothing is waiting.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="widget">
      <header class="widget-head">
        <h2><i class="bi bi-clipboard-check"></i> Upcoming evaluations</h2>
        <a href="/committee/evaluations.php">Schedule <i class="bi bi-chevron-right"></i></a>
      </header>
      <div class="widget-body flush">
        <table class="table align-middle">
          <thead><tr><th>Group</th><th>Stage</th><th>When</th><th>Venue</th></tr></thead>
          <tbody>
          <?php foreach ($evaluations as $row): ?>
            <tr>
              <td><?= e($row['group_name']) ?></td>
              <td><?= e(ucfirst($row['stage'])) ?></td>
              <td><?= e(short_date($row['scheduled_at'])) ?></td>
              <td><?= e($row['venue']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$evaluations): ?>
            <tr><td colspan="4" class="text-muted">No evaluations scheduled.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <div class="col-lg-4">
    <section class="widget">
      <header class="widget-head"><h2><i class="bi bi-calendar3"></i> Calendar</h2></header>
      <div class="widget-body"><?php calendar_widget($marked); ?></div>
    </section>
        <section class="widget">
      <header class="widget-head"><h2><i class="bi bi-pie-chart"></i> Topics by status</h2></header>
      <div class="widget-body">
        <?php if ($topicCounts): ?>
          <canvas id="topicChart" height="170"></canvas>
          <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
          <script>
            new Chart(document.getElementById('topicChart'), {
              type: 'doughnut',
              data: {
                labels: <?= json_encode(array_map(static fn (array $r): string => status_label($r['status']), $topicCounts), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                datasets: [{
                  data: <?= json_encode(array_map(static fn (array $r): int => (int) $r['total'], $topicCounts)) ?>,
                  backgroundColor: ['#bee3f4', '#e9a23b', '#38804c', '#c9b99a', '#7fbbdd']
                }]
              },
              options: { plugins: { legend: { position: 'bottom' } } }
            });
          </script>
        <?php else: ?>
          <p class="widget-empty">No topics yet.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="widget">
      <header class="widget-head"><h2><i class="bi bi-exclamation-triangle"></i> Needs attention</h2></header>
      <div class="widget-body">
        <?php if ($attention): ?>
          <p class="text-muted small">No progress log in the last two weeks:</p>
          <ul class="item-list">
            <?php foreach ($attention as $row): ?>
              <li><?= e($row['name']) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="widget-empty">Every group has logged recently.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="widget">
      <header class="widget-head">
        <h2><i class="bi bi-alarm"></i> Upcoming deadlines</h2>
        <a href="/committee/deadlines.php">Manage <i class="bi bi-chevron-right"></i></a>
      </header>
      <div class="widget-body">
        <?php if ($deadlines): ?>
          <ul class="item-list">
            <?php foreach ($deadlines as $row): ?>
              <li>
                <span><?= e($row['title']) ?><span class="sub"><?= e($row['batch']) ?></span></span>
                <span class="sub"><?= e(short_date($row['due_at'])) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="widget-empty">No upcoming deadlines.</p>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
<?php page_bottom(); ?>