<?php
/**
 * @file includes/auth.php
 * @author Ismail Walid
 * @part Session handling, require_login() and the login and logout functions.
 *
 * includes/auth.php
 * ---------------------------------------------------------------------------
 * Session handling and the admin login check.
 *
 * Sessions are how PHP remembers that somebody signed in: on login we store
 * the admin's id and name in $_SESSION, and every protected page calls
 * require_login() which redirects to login.php when that data is missing.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

// Harden the session cookie: not readable by JavaScript, not sent on
// cross-site requests. Must be set before session_start().
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

/**
 * The signed-in admin as ['id' => int, 'full_name' => string, 'email' => string],
 * or null when nobody is signed in.
 */
function current_admin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function is_logged_in(): bool
{
    return current_admin() !== null;
}

/** Every page except login.php starts with this line. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Please sign in to open the admin area.');
        redirect('login.php');
    }
}

/**
 * Check an email + password against the admins table.
 *
 * password_verify() compares the typed password with the hash stored by
 * password_hash(); the real password is never stored in the database.
 */
function attempt_login(string $email, string $password): bool
{
    $stmt = db()->prepare(
        'SELECT id, full_name, email, password_hash FROM admins WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return false;
    }

    // New session id on login: stops session fixation attacks.
    session_regenerate_id(true);

    $_SESSION['admin'] = [
        'id'        => (int) $admin['id'],
        'full_name' => $admin['full_name'],
        'email'     => $admin['email'],
    ];

    return true;
}

/** Forget the admin and destroy the session (logout.php). */
function logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}
