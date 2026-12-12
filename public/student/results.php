<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

$user = require_role('student');
$pdo = db();

// Only published results are ever returned to a student.
$stmt = $pdo->prepare(
    'SELECT g.name, r.total, r.grade, r.published_at
     FROM results r
     JOIN project_groups g ON g.id = r.group_id
     JOIN group_members m ON m.group_id = g.id
     WHERE m.student_id = ? AND r.published_at IS NOT NULL'
);
$stmt->execute([$user['id']]);
$result = $stmt->fetch();

page_top('My results');
?>
<h1 class="h3">My results</h1>

<?php if ($result): ?>
  <div class="card" style="max-width: 420px;"><div class="card-body">
    <h2 class="h5"><?= e($result['name']) ?></h2>
    <div class="display-6"><?= e(number_format((float) $result['total'], 2)) ?></div>
    <p class="mb-1">Grade: <strong><?= e($result['grade']) ?></strong></p>
    <p class="text-muted small mb-0">Published <?= e((string) $result['published_at']) ?></p>
  </div></div>
<?php else: ?>
  <div class="alert alert-info">Your results have not been published yet.</div>
<?php endif; ?>
<?php page_bottom(); ?>