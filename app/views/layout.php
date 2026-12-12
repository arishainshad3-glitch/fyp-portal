<?php
/** @var string $title */
/** @var string $content */
/** @var bool $bare */
/** @var array|null $flash */
/** @var array|null $user */
/** @var int $unread */

$links = [];
if ($user) {
    $links[] = ['Dashboard', dashboard_path($user['role'])];
    if ($user['role'] === 'student') {
        $links[] = ['My group', '/student/group.php'];
        $links[] = ['My topic', '/student/topic.php'];
        $links[] = ['Logs', '/student/logs.php'];
        $links[] = ['Documents', '/student/documents.php'];
        $links[] = ['Results', '/student/results.php'];
    }
    if ($user['role'] === 'supervisor') {
        $links[] = ['Logs', '/supervisor/logs.php'];
        $links[] = ['Documents', '/documents.php'];
        $links[] = ['Marks', '/marks.php'];
    }
    if ($user['role'] === 'committee') {
        $links[] = ['Topics', '/committee/topics.php'];
        $links[] = ['Allocation', '/committee/allocate.php'];
        $links[] = ['Deadlines', '/committee/deadlines.php'];
        $links[] = ['Evaluations', '/committee/evaluations.php'];
        $links[] = ['Marks', '/marks.php'];
        $links[] = ['Results', '/committee/results.php'];
        $links[] = ['Documents', '/documents.php'];
        $links[] = ['Reports', '/reports/index.php'];
    }
    if ($user['role'] === 'examiner') {
        $links[] = ['Marks', '/marks.php'];
    }
    if ($user['role'] === 'admin') {
        $links[] = ['Users', '/admin/users.php'];
        $links[] = ['Campuses', '/campuses.php'];
        $links[] = ['Batches', '/batches.php'];
        $links[] = ['Reports', '/reports/index.php'];
    }
    $links[] = ['Announcements', '/announcements.php'];
    $links[] = ['Notifications' . ($unread > 0 ? ' (' . $unread . ')' : ''), '/notifications.php'];
}
$currentPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> - FYP Portal</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/css/app.css" rel="stylesheet">
</head>
<body class="<?= $bare ? 'bare' : '' ?>">
<?php if ($bare): ?>
<?= $content ?>
<?php else: ?>
<nav class="navbar navbar-expand-md site-nav mb-4">
  <div class="container">
    <span class="navbar-brand d-flex align-items-center gap-2">
      <img src="/images/logo.png" alt="University logo" height="38" onerror="this.style.display='none'">
      FYP Portal
    </span>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
            data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false"
            aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto">
        <?php foreach ($links as [$label, $href]): ?>
          <li class="nav-item">
            <a class="nav-link<?= $currentPath === $href ? ' active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($user): ?>
        <form method="post" action="/logout.php" class="d-flex align-items-center gap-3 mb-0">
          <?= csrf_field() ?>
          <span class="navbar-text"><?= e($user['name']) ?> &middot; <?= e(ucfirst($user['role'])) ?></span>
          <button class="btn btn-sm btn-outline-primary" type="submit">Sign out</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</nav>
<main class="container pb-5">
<?php if ($flash): ?>
  <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?= $content ?>
</main>
<footer class="site-footer">
  <div class="container">FYP Portal &middot; Final Year Project Management</div>
</footer>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>