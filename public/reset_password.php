<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$pdo = db();
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');

// The link is valid only if it is unused, not expired, and the account is active.
$reset = null;
if (preg_match('/^[a-f0-9]{64}$/', $token) === 1) {
    $stmt = $pdo->prepare(
        'SELECT r.id, r.user_id
         FROM password_resets r
         JOIN users u ON u.id = r.user_id
         WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW() AND u.is_active = 1'
    );
    $stmt->execute([hash('sha256', $token)]);
    $reset = $stmt->fetch() ?: null;
}

$errors = [];

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'The password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Lock the row so the link cannot be used twice at the same moment.
            $stmt = $pdo->prepare('SELECT id FROM password_resets WHERE id = ? AND used_at IS NULL FOR UPDATE');
            $stmt->execute([$reset['id']]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('This link has already been used.');
            }

            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);

            // Every unused link for this account stops working.
            $stmt = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL');
            $stmt->execute([$reset['user_id']]);

            $pdo->commit();

            flash('success', 'Your password has been changed. You can sign in now.');
            redirect('/login.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $ex->getMessage();
        }
    }
}

auth_page_start('Choose a new password', 'Choose a new password');
?>
      <?php if (!$reset): ?>
        <div class="alert alert-danger">This reset link is invalid or has expired.</div>
        <nav class="login-links">
          <ul>
            <li><a href="/forgot_password.php">Request a new link</a></li>
            <li><a href="/login.php">Back to sign in</a></li>
          </ul>
        </nav>
      <?php else: ?>
        <?php if ($errors): ?>
          <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
              <div><?= e($error) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="mb-3">
            <label class="form-label" for="password">New password (at least 8 characters)</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="new-password">
          </div>
          <div class="mb-3">
            <label class="form-label" for="confirm">Confirm new password</label>
            <input class="form-control" type="password" id="confirm" name="confirm" autocomplete="new-password">
          </div>
          <div class="login-actions">
            <button class="btn btn-primary" type="submit">Change password</button>
          </div>
        </form>
      <?php endif; ?>
<?php auth_page_end(); ?>