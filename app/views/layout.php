<?php
/** @var string $title */
/** @var string $content */
/** @var array|null $flash */
/** @var array|null $user */

$links = [];
if ($user) {
    $links[] = ['Dashboard', dashboard_path($user['role'])];
    if ($user['role'] === 'admin') {
        $links[] = ['Users', '/admin/users.php'];
        $links[] = ['Campuses', '/campuses.php'];
        $links[] = ['Batches', '/batches.php'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> - FYP Portal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-md navbar-dark bg-dark mb-4">
  <div class="container">
    <span class="navbar-brand">FYP Portal</span>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
            data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false"
            aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto">
        <?php foreach ($links as [$label, $href]): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e($href) ?>"><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($user): ?>
        <form method="post" action="/logout.php" class="d-flex align-items-center gap-2 mb-0">
          <?= csrf_field() ?>
          <span class="navbar-text"><?= e($user['name']) ?> (<?= e($user['role']) ?>)</span>
          <button class="btn btn-sm btn-outline-light" type="submit">Sign out</button>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>