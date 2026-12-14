<?php
declare(strict_types=1);

// Escape text for HTML output.
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

// One-time message shown after a redirect.
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// CSRF protection for every POST form.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

// Page output goes through one shared layout (app/views/layout.php).
// Pass $bare = true for pages that draw their own full-screen design (the sign-in page).
function page_top(string $title, bool $bare = false): void
{
    $GLOBALS['page_title'] = $title;
    $GLOBALS['page_bare'] = $bare;
    ob_start();
}

function page_bottom(): void
{
    $content = (string) ob_get_clean();
    $title = (string) ($GLOBALS['page_title'] ?? 'FYP Portal');
    $bare = (bool) ($GLOBALS['page_bare'] ?? false);
    $flash = take_flash();
    $user = current_user();
    $unread = $user !== null ? unread_count((int) $user['id']) : 0;
    require __DIR__ . '/views/layout.php';
}

// Stop with an error page (403 not allowed, 404 not found).
function abort(int $code, string $message): never
{
    http_response_code($code);
    page_top($code === 403 ? 'Access denied' : 'Not found');
    echo '<div class="alert alert-danger">' . e($message) . '</div>';
    page_bottom();
    exit;
}
// Opens the split sign-in layout: logo and university name on the left, form on the right.
function auth_page_start(string $title, string $heading, string $tagline = ''): void
{
    page_top($title, true);
    $flash = take_flash();
    ?>
<div class="login-split">
  <section class="login-brand">
    <img class="login-logo" src="/images/logo.png" alt="University of Poonch Rawalakot logo">
    <h2>University of Poonch Rawalakot</h2>
  </section>

  <section class="login-panel">
    <div class="login-form">
      <h1><?= e($heading) ?></h1>
      <?php if ($tagline !== ''): ?>
        <p class="tagline"><?= e($tagline) ?></p>
      <?php endif; ?>

      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>
<?php
}

function auth_page_end(): void
{
    ?>
    </div>
  </section>
</div>
<?php
    page_bottom();
}