<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = current_user();
if ($user !== null) {
    redirect(dashboard_path($user['role']));
}

$pdo = db();
$email = '';
$errors = [];
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND is_active = 1');
        $stmt->execute([$email]);
        $userId = $stmt->fetchColumn();

        if ($userId !== false) {
            // At most three requests per account every 15 minutes.
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM password_resets
                 WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
            );
            $stmt->execute([(int) $userId]);

            if ((int) $stmt->fetchColumn() < 3) {
                // Only a hash of the token is stored. The real token goes in the email.
                $token = bin2hex(random_bytes(32));

                $stmt = $pdo->prepare(
                    'INSERT INTO password_resets (user_id, token_hash, expires_at)
                     VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
                );
                $stmt->execute([(int) $userId, hash('sha256', $token)]);

                queue_email_for_user(
                    (int) $userId,
                    'Reset your FYP Portal password',
                    "We received a request to reset your password.\n\n"
                    . 'Open this link within one hour: '
                    . (string) env('APP_URL', 'http://localhost:8000')
                    . '/reset_password.php?token=' . $token
                    . "\n\nIf you did not ask for this, you can ignore this email."
                );
            }
        }

        // The same answer whether or not the email is registered.
        $sent = true;
    }
}

auth_page_start('Forgot password', 'Reset your password', 'Enter your registered email and we will send you a reset link.');
?>
      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($sent): ?>
        <div class="alert alert-success">
          If that email is registered, a reset link is on its way. It works once and expires in one hour.
        </div>
      <?php else: ?>
        <form method="post" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email"
                   value="<?= e($email) ?>" autocomplete="username">
          </div>
          <div class="login-actions">
            <button class="btn btn-primary" type="submit">Send reset link</button>
          </div>
        </form>
      <?php endif; ?>

      <nav class="login-links">
        <ul><li><a href="/login.php">Back to sign in</a></li></ul>
      </nav>
<?php auth_page_end(); ?>