<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('student');

$stmt = db()->prepare(
    'SELECT g.id, g.name
     FROM group_members m
     JOIN project_groups g ON g.id = m.group_id
     WHERE m.student_id = ?'
);
$stmt->execute([$user['id']]);
$group = $stmt->fetch();

$topic = false;
if ($group) {
    $stmt = db()->prepare('SELECT title, status FROM topics WHERE group_id = ?');
    $stmt->execute([$group['id']]);
    $topic = $stmt->fetch();
}

page_top('Student dashboard');
?>
<h1 class="h3 mb-4">Welcome, <?= e($user['name']) ?></h1>
<div class="row g-3">
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h5">My group</h2>
      <?php if ($group): ?>
        <p class="mb-0"><?= e($group['name']) ?></p>
      <?php else: ?>
        <p class="text-muted mb-0">You are not in a group yet.</p>
      <?php endif; ?>
    </div></div>
  </div>
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h5">My topic</h2>
      <?php if ($topic): ?>
        <p class="mb-1"><?= e($topic['title']) ?></p>
        <span class="badge text-bg-secondary"><?= e(ucfirst(str_replace('_', ' ', $topic['status']))) ?></span>
      <?php else: ?>
        <p class="text-muted mb-0">No topic submitted yet.</p>
      <?php endif; ?>
    </div></div>
  </div>
</div>
<?php page_bottom(); ?>