<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('examiner');
$pdo = db();
$uid = (int) $user['id'];

$stmt = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM evaluation_panel p JOIN evaluations ev ON ev.id = p.evaluation_id
          WHERE p.evaluator_id = ? AND ev.stage = ?) AS total,
        (SELECT COUNT(*) FROM evaluation_panel p JOIN evaluations ev ON ev.id = p.evaluation_id
          WHERE p.evaluator_id = ? AND ev.scheduled_at >= NOW()) AS upcoming,
        (SELECT COUNT(*) FROM marks m JOIN evaluations ev ON ev.id = m.evaluation_id
          WHERE m.evaluator_id = ? AND ev.stage = ?) AS marked'
);
$stmt->execute([$uid, 'final', $uid, $uid, 'final']);
$stats = $stmt->fetch();
$pendingMarks = max(0, (int) $stats['total'] - (int) $stats['marked']);

$stmt = $pdo->prepare(
    'SELECT g.name AS group_name, ev.stage, ev.scheduled_at, ev.venue,
            (SELECT COUNT(*) FROM marks m WHERE m.evaluation_id = ev.id AND m.evaluator_id = ?) AS marked
     FROM evaluation_panel p
     JOIN evaluations ev ON ev.id = p.evaluation_id
     JOIN project_groups g ON g.id = ev.group_id
     WHERE p.evaluator_id = ?
     ORDER BY ev.scheduled_at'
);
$stmt->execute([$uid, $uid]);
$evaluations = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT DATE(ev.scheduled_at) AS d
     FROM evaluation_panel p
     JOIN evaluations ev ON ev.id = p.evaluation_id
     WHERE p.evaluator_id = ? AND DATE_FORMAT(ev.scheduled_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')"
);
$stmt->execute([$uid]);
$marked = array_column($stmt->fetchAll(), 'd');

page_top('Dashboard');
?>
<div class="banner">
  <div>
    <h2>Welcome, <?= e(first_name($user['name'])) ?>!</h2>
    <p>
      <?php if ($pendingMarks > 0): ?>
        You still have <?= $pendingMarks ?> mark(s) to enter.
      <?php else: ?>
        You have entered all of your marks.
      <?php endif; ?>
    </p>
    <a class="btn btn-primary" href="/marks.php">Enter marks</a>
  </div>
  <i class="bi bi-pencil-square banner-icon"></i>
</div>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-4"><?php stat_card('bi-clipboard-check', 'Final evaluations on my panel', (string) $stats['total'], 'sky'); ?></div>
  <div class="col-sm-6 col-xl-4"><?php stat_card('bi-calendar-event', 'Upcoming', (string) $stats['upcoming'], 'sand'); ?></div>
  <div class="col-sm-6 col-xl-4"><?php stat_card('bi-pencil-square', 'Marks still to enter', (string) $pendingMarks, 'gold', '/marks.php'); ?></div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <section class="widget">
      <header class="widget-head"><h2><i class="bi bi-clipboard-check"></i> My evaluations</h2></header>
      <div class="widget-body flush">
        <table class="table align-middle">
          <thead><tr><th>Group</th><th>Stage</th><th>When</th><th>Venue</th><th>Mark</th></tr></thead>
          <tbody>
          <?php foreach ($evaluations as $row): ?>
            <tr>
              <td><?= e($row['group_name']) ?></td>
              <td><?= e(ucfirst($row['stage'])) ?></td>
              <td><?= e(short_date($row['scheduled_at'])) ?></td>
              <td><?= e($row['venue']) ?></td>
                            <td>
                <?php if ($row['stage'] !== 'final'): ?>
                  <span class="badge text-bg-secondary">Not required</span>
                <?php elseif ((int) $row['marked'] > 0): ?>
                  <span class="badge text-bg-success">Entered</span>
                <?php else: ?>
                  <span class="badge text-bg-warning">Pending</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$evaluations): ?>
            <tr><td colspan="5" class="text-muted">You are not on any evaluation panel yet.</td></tr>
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
  </div>
</div>
<?php page_bottom(); ?>