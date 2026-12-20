<?php
/**
 * @file logout.php
 * @author Ismail Walid
 * @part Ends the admin session (POST only, CSRF checked).
 *
 * logout.php
 * ---------------------------------------------------------------------------
 * Ends the admin session. It only accepts POST requests that carry a valid
 * CSRF token, so another website cannot sign the admin out with a link or an
 * <img> tag.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Someone opened logout.php directly in the browser: send them home.
    redirect(is_logged_in() ? 'index.php' : 'login.php');
}

require_csrf();
logout();

// The session was destroyed, so start a fresh one just to carry the message.
session_start();
flash('info', 'You have been signed out.');
redirect('login.php');
