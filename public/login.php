<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = current_user();
if ($user !== null) {
    redirect(dashboard_path($user['role']));
}

// Read the one-time message here, because this page draws its own layout.
$flash = take_flash();

$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif ($email === '' || $password === '') {
        $errors[] = 'Enter your email and password.';
    } elseif (!attempt_login($email, $password)) {
        $errors[] = 'Incorrect email or password.';
    } else {
        $signedIn = current_user();
        redirect(dashboard_path($signedIn['role']));
    }
}

page_top('Sign in', true);
?>
<div class="login-split">
  <section class="login-brand">
    <img class="login-logo" src="/images/logo.png" alt="University of Poonch Rawalakot logo">
    <h2>University of Poonch Rawalakot</h2>
    <p>Final Year Project Portal for the Department of Computer Science.</p>
  </section>

  <section class="login-panel">
    <div class="login-form">
      <h1>Welcome back</h1>
      <p class="tagline">Sign in to continue to your dashboard.</p>

      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <?php if (isset($_GET['signed_out'])): ?>
        <div class="alert alert-success">You have been signed out.</div>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="email">Email</label>
          <input class="form-control" type="email" id="email" name="email"
                 value="<?= e($email) ?>" autocomplete="username">
        </div>
        <div class="mb-4">
          <label class="form-label" for="password">Password</label>
          <input class="form-control" type="password" id="password" name="password"
                 autocomplete="current-password">
        </div>
        <button class="btn btn-primary w-100 py-2" type="submit">Sign in</button>
      </form>
    </div>
  </section>
</div>
<?php page_bottom(); ?>