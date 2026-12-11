<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (csrf_valid()) {
        $stmt = $pdo->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL');
        $stmt->execute([$user['id']]);
        flash('success', 'All notifications marked as read.');
    } else {
        flash('danger', 'Invalid request.');
    }
    redirect('/notifications.php');
}

$stmt = $pdo->prepare(
    'SELECT message, link, read_at, created_at
     FROM notifications WHERE user_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT 50'
);
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

page_top('Notifications');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Notifications</h1>
  <form method="post">
    <?= csrf_field() ?>
    <button class="btn btn-outline-primary" type="submit">Mark all as read</button>
  </form>
</div>

<div class="list-group">
  <?php foreach ($notifications as $row): ?>
    <a class="list-group-item list-group-item-action <?= $row['read_at'] === null ? 'fw-semibold' : '' ?>"
       href="<?= e($row['link']) ?>">
      <?= e($row['message']) ?>
      <span class="text-muted small d-block"><?= e((string) $row['created_at']) ?></span>
    </a>
  <?php endforeach; ?>
  <?php if (!$notifications): ?>
    <div class="list-group-item text-muted">You have no notifications.</div>
  <?php endif; ?>
</div>
<?php page_bottom(); ?>