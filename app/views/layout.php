<?php
/** @var string $title */
/** @var string $content */
/** @var bool $bare */
/** @var array|null $flash */
/** @var array|null $user */
/** @var int $unread */

// Sidebar sections: label => [[text, link, icon], ...]
$nav = [];
$initials = '';

if ($user) {
    $role = $user['role'];
    $nav['Overview'] = [['Dashboard', dashboard_path($role), 'bi-grid-1x2']];

    if ($role === 'student') {
        $nav['My project'] = [
            ['My group', '/student/group.php', 'bi-people'],
            ['My topic', '/student/topic.php', 'bi-lightbulb'],
            ['Logs', '/student/logs.php', 'bi-journal-text'],
            ['Documents', '/student/documents.php', 'bi-folder2-open'],
            ['Results', '/student/results.php', 'bi-award'],
        ];
    }
    if ($role === 'supervisor') {
        $nav['Supervision'] = [
            ['Logs', '/supervisor/logs.php', 'bi-journal-check'],
            ['Documents', '/documents.php', 'bi-folder2-open'],
            ['Marks', '/marks.php', 'bi-pencil-square'],
        ];
    }
    if ($role === 'committee') {
        $nav['Projects'] = [
            ['Topics', '/committee/topics.php', 'bi-lightbulb'],
            ['Allocation', '/committee/allocate.php', 'bi-diagram-3'],
            ['Documents', '/documents.php', 'bi-folder2-open'],
        ];
        $nav['Schedule'] = [
            ['Deadlines', '/committee/deadlines.php', 'bi-calendar-event'],
            ['Evaluations', '/committee/evaluations.php', 'bi-clipboard-check'],
            ['Marks', '/marks.php', 'bi-pencil-square'],
            ['Results', '/committee/results.php', 'bi-award'],
        ];
        $nav['Reports'] = [['Reports', '/reports/index.php', 'bi-file-earmark-pdf']];
    }
    if ($role === 'examiner') {
        $nav['Evaluation'] = [
            ['Marks', '/marks.php', 'bi-pencil-square'],
            ['Documents', '/documents.php', 'bi-folder2-open'],
        ];
    }
    if ($role === 'admin') {
        $nav['Administration'] = [
            ['Users', '/admin/users.php', 'bi-person-gear'],
            ['Campuses', '/campuses.php', 'bi-building'],
            ['Batches', '/batches.php', 'bi-collection'],
            ['Reports', '/reports/index.php', 'bi-file-earmark-pdf'],
        ];
    }
    $nav['Communication'] = [
        ['Announcements', '/announcements.php', 'bi-megaphone'],
        ['Notifications', '/notifications.php', 'bi-bell'],
    ];

    $parts = preg_split('/\s+/', trim($user['name'])) ?: [];
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/css/app.css" rel="stylesheet">
</head>
<body class="<?= $bare ? 'bare' : 'app' ?>">
<?php if ($bare): ?>
<?= $content ?>
<?php else: ?>
<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <a class="sidebar-brand" href="<?= $user ? e(dashboard_path($user['role'])) : '/' ?>">
      <img src="/images/logo.png" alt="" height="38" onerror="this.style.display='none'">
      FYP Portal
    </a>

    <?php foreach ($nav as $label => $items): ?>
      <div class="sidebar-section">
        <div class="sidebar-label"><?= e($label) ?></div>
        <?php foreach ($items as [$text, $href, $icon]): ?>
          <a class="sidebar-link<?= $currentPath === $href ? ' active' : '' ?>" href="<?= e($href) ?>">
            <i class="bi <?= e($icon) ?>"></i>
            <span><?= e($text) ?></span>
            <?php if ($href === '/notifications.php' && $unread > 0): ?>
              <span class="badge rounded-pill"><?= (int) $unread ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <?php if ($user): ?>
      <div class="sidebar-foot">
        <form method="post" action="/logout.php">
          <?= csrf_field() ?>
          <button class="btn btn-outline-primary w-100" type="submit">
            <i class="bi bi-box-arrow-right me-1"></i> Sign out
          </button>
        </form>
      </div>
    <?php endif; ?>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <div class="app-main">
    <header class="topbar">
      <button class="icon-btn sidebar-toggle" type="button" id="sidebarToggle" aria-label="Open menu">
        <i class="bi bi-list"></i>
      </button>
      <div class="topbar-title"><?= e($title) ?></div>
      <?php if ($user): ?>
        <div class="topbar-right">
          <a class="icon-btn" href="/notifications.php" aria-label="Notifications">
            <i class="bi bi-bell"></i>
            <?php if ($unread > 0): ?><span class="dot"><?= (int) $unread ?></span><?php endif; ?>
          </a>
          <div class="d-flex align-items-center gap-2">
            <span class="avatar"><?= e($initials) ?></span>
            <span class="who d-none d-sm-block">
              <?= e($user['name']) ?><br><small><?= e(ucfirst($user['role'])) ?></small>
            </span>
          </div>
        </div>
      <?php endif; ?>
    </header>

    <main class="app-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>
      <?= $content ?>
    </main>

    <footer class="site-footer">
      <div class="container">FYP Portal &middot; Final Year Project Management</div>
    </footer>
  </div>
</div>
<script>
  const toggle = document.getElementById('sidebarToggle');
  const backdrop = document.getElementById('sidebarBackdrop');
  if (toggle) toggle.addEventListener('click', () => document.body.classList.toggle('sidebar-open'));
  if (backdrop) backdrop.addEventListener('click', () => document.body.classList.remove('sidebar-open'));
</script>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>