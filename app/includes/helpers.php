<?php
// Climb Logger -- small helpers every page uses. Owner: Alex.

declare(strict_types=1);

// ---------------------------------------------------------------------------
// URLs. The app may live at /climb/ (Apache), / (php -S) or behind an ngrok
// link, so links are built from BASE_URL instead of being hard-coded.
// ---------------------------------------------------------------------------

function detect_base_url(): string
{
    $appDir = realpath(dirname(__DIR__));
    $script = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    if ($appDir === false || $script === false || strpos($script, $appDir) !== 0) {
        return '';
    }
    // e.g. script "/…/app/accounts/login.php" -> rel "/accounts/login.php"
    $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($script, strlen($appDir)));
    if ($rel !== '' && substr($scriptName, -strlen($rel)) === $rel) {
        return rtrim(substr($scriptName, 0, -strlen($rel)), '/');
    }
    return '';
}

define('BASE_URL', detect_base_url());

/** Link to a page inside the app: url('sessions/detail.php?id=3') */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// ---------------------------------------------------------------------------
// Output and input
// ---------------------------------------------------------------------------

/** Escape EVERYTHING you print that came from a user or the database. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** A trimmed POST field, '' when missing. */
function post(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/** Optional fields go to the database as NULL, never as ''. */
function null_if_blank(string $value): ?string
{
    return $value === '' ? null : $value;
}

/** True for a real calendar date in YYYY-MM-DD form. */
function is_valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// ---------------------------------------------------------------------------
// Flash messages: set one before a redirect, it shows on the next page.
// ---------------------------------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---------------------------------------------------------------------------
// CSRF protection. Every <form method="post"> prints csrf_field(), and every
// page that handles a POST calls csrf_check() first. Stops another site from
// submitting forms as a logged-in climber.
// ---------------------------------------------------------------------------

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

function csrf_check(): void
{
    $sent = (string) ($_POST['csrf'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('This form expired. Go back, reload the page and try again.');
    }
}

// ---------------------------------------------------------------------------
// Turn a database refusal into a message for the form.
//
//     try { $st->execute([...]); }
//     catch (PDOException $e) { $error = db_error_message($e); }
//
// SQLSTATE 45000 is one of our triggers (SIGNAL ... SET MESSAGE_TEXT), so its
// own message is shown as-is. The rest are keys and CHECK constraints.
// ---------------------------------------------------------------------------

function db_error_message(PDOException $e): string
{
    $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
    $driverCode = (int) ($e->errorInfo[1] ?? 0);
    $text = (string) ($e->errorInfo[2] ?? $e->getMessage());

    if ($sqlState === '45000') {
        return $text;
    }
    switch ($driverCode) {
        case 1062:
            return 'That is already taken.';
        case 4025: // MariaDB: CHECK constraint failed
        case 3819: // MySQL 8: CHECK constraint failed
            if (preg_match('/constraint [`\']?([A-Za-z0-9_]+)/i', $text, $m)) {
                return 'That value is not allowed (' . $m[1] . ').';
            }
            return 'That value is not allowed.';
        case 1451:
            return 'This is still used somewhere else, so it cannot be deleted.';
        case 1452:
            return 'That refers to something that does not exist.';
        case 1048:
            return 'A required field is missing.';
    }
    return APP_DEBUG ? $text : 'The database refused that change.';
}
