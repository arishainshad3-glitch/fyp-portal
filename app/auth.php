<?php
declare(strict_types=1);

// Secure session cookie, set before the session starts.
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function dashboard_path(string $role): string
{
    return '/' . $role . '/dashboard.php';
}

// The signed-in user, read fresh from the database (so a disabled account loses access at once).
function current_user(bool $refresh = false): ?array
{
    static $loaded = false;
    static $user = null;

    if ($refresh) {
        $loaded = false;
        $user = null;
    }

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, name, email, role, campus_id, batch_id, is_active FROM users WHERE id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row || (int) $row['is_active'] !== 1) {
        unset($_SESSION['user_id']);
        return null;
    }

    $user = $row;
    return $user;
}

// Returns 'ok', 'invalid' or 'wrong_portal'.
function attempt_login(string $email, string $password, ?string $portal = null): string
{
    $stmt = db()->prepare('SELECT id, password_hash, role, is_active FROM users WHERE email = ?');
    $stmt->execute([strtolower(trim($email))]);
    $row = $stmt->fetch();

    // Always run password_verify, so timing does not reveal whether the email exists.
    $hash = $row['password_hash'] ?? '$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32';
    $passwordOk = password_verify($password, $hash);

    if (!$row || !$passwordOk || (int) $row['is_active'] !== 1) {
        return 'invalid';
    }

    // The password is right, but the account belongs to a different portal.
    if ($portal !== null && $row['role'] !== $portal) {
        return 'wrong_portal';
    }

    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['user_id'] = (int) $row['id'];
    current_user(true);
    return 'ok';
}
function logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax',
        ]);
    }

    session_destroy();
}

// Guard: the visitor must be signed in.
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('warning', 'Please sign in to continue.');
        redirect('/login.php');
    }
    return $user;
}

// Guard: signed in AND one of the allowed roles (otherwise 403).
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        abort(403, 'You do not have permission to open this page.');
    }
    return $user;
}