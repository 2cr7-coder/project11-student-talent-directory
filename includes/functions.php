<?php
/**
 * @file includes/functions.php
 * @author Ismail Walid
 * @part Shared helpers: escaping, redirects, flash messages, CSRF and query building.
 *
 * includes/functions.php
 * ---------------------------------------------------------------------------
 * Small helpers used by every page:
 *   e()               - escape output (htmlspecialchars wrapper)
 *   redirect()        - send the browser somewhere else and stop
 *   flash() / flashes() - one-time messages that survive a redirect
 *   csrf_token() / csrf_field() / csrf_valid() - CSRF protection helpers
 *   old()             - repopulate a form field after a failed submit
 *   build_query()     - keep search/filter values in pagination + sort links
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

/**
 * Escape a value before printing it inside HTML.
 * Every piece of database or user data must pass through this function,
 * otherwise a student called <script>...</script> becomes a real script.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect and stop the script. Relative paths are resolved from the project
 * root, so redirect('index.php') works from any page in the folder.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

// ---------------------------------------------------------------------------
// Flash messages: written before a redirect, read once on the next page.
// ---------------------------------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * @return array<int, array{type: string, message: string}>
 */
function flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

// ---------------------------------------------------------------------------
// CSRF protection.
// A hidden token is printed in every POST form and compared with the token
// stored in the session. Without it another site could post to add.php or
// delete.php using the admin's browser session.
// ---------------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Print the hidden input inside a form: <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** True when the POSTed token matches the token in the session. */
function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';

    return is_string($sent)
        && $sent !== ''
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);
}

/** Stop the request when a POST arrives without a valid token. */
function require_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        exit('<h1>Session expired</h1><p>Your form token is no longer valid. Go back, reload the page and try again.</p>');
    }
}

// ---------------------------------------------------------------------------
// Form helpers
// ---------------------------------------------------------------------------

/** Read a submitted value, trimmed. */
function post(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;

    return is_string($value) ? trim($value) : $default;
}

/**
 * Read a value from the "old input" array (used to repaint a form after a
 * validation error) or fall back to the saved database row.
 */
function old(array $old, string $key, $fallback = ''): string
{
    if (array_key_exists($key, $old)) {
        return (string) $old[$key];
    }

    return (string) $fallback;
}

/** Mark a Bootstrap form field red when the server found a problem with it. */
function field_class(array $errors, string $key, string $base = 'form-control'): string
{
    return $base . (isset($errors[$key]) ? ' is-invalid' : '');
}

/**
 * Rebuild the current query string with some values replaced.
 * Used by the sortable table headers and the pagination links so a search or
 * filter is never lost when the admin clicks "next page".
 */
function build_query(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);

    // Drop empty values so the URL stays readable.
    $params = array_filter($params, static fn ($value) => $value !== '' && $value !== null);

    return $params ? '?' . http_build_query($params) : '';
}

/** Human friendly date for the tables. */
function nice_date(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }

    return date('d M Y', strtotime($datetime));
}
