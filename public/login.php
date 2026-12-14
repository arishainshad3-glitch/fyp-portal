<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = current_user();
if ($user !== null) {
    redirect(dashboard_path($user['role']));
}

$portals = [
    'student'    => ['heading' => 'Student Portal Sign In',          'link' => 'Student Login'],
    'supervisor' => ['heading' => 'Supervisor Portal Sign In',       'link' => 'Supervisor Login'],
    'committee'  => ['heading' => 'FYP Committee Portal Sign In',    'link' => 'FYP Committee Login'],
    'examiner'   => ['heading' => 'External Examiner Portal Sign In', 'link' => 'External Examiner Login'],
    'admin'      => ['heading' => 'Admin Portal Sign In',            'link' => 'Admin Login'],
];

$portal = (string) ($_GET['portal'] ?? 'student');
if (!isset($portals[$portal])) {
    $portal = 'student';
}

$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif ($email === '' || $password === '') {
        $errors[] = 'Enter your email and password.';
    } else {
        $result = attempt_login($email, $password, $portal);

        if ($result === 'ok') {
            $signedIn = current_user();
            redirect(dashboard_path($signedIn['role']));
        } elseif ($result === 'wrong_portal') {
            $errors[] = 'This account cannot sign in here. Please use the correct portal from the links below.';
        } else {
            $errors[] = 'Incorrect email or password.';
        }
    }
}

auth_page_start('Sign in', $portals[$portal]['heading'], 'Enter your email and password to continue.');
?>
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

      <form method="post" action="/login.php?portal=<?= e($portal) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="email">Email</label>
          <input class="form-control" type="email" id="email" name="email"
                 value="<?= e($email) ?>" autocomplete="username">
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <input class="form-control" type="password" id="password" name="password"
                 autocomplete="current-password">
        </div>
        <div class="login-actions">
          <button class="btn btn-primary" type="submit">Sign in</button>
          <a href="/forgot_password.php">Forgot password?</a>
        </div>
      </form>

      <nav class="login-links" aria-label="Other portals">
        <div class="label">Other portals</div>
        <ul>
          <?php foreach ($portals as $key => $info): ?>
            <?php if ($key !== $portal): ?>
              <li><a href="/login.php?portal=<?= e($key) ?>"><?= e($info['link']) ?></a></li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>
      </nav>
<?php auth_page_end(); ?>