<?php
// Climb Logger -- login sessions. Owner: Alex.
//
// Every page except log in and sign up starts with:
//
//     require_once __DIR__ . '/../includes/bootstrap.php';
//     $userId = require_login();
//
// and every query on a climber's own data is limited to that $userId.

declare(strict_types=1);

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // ngrok serves https and forwards plain http to Apache, telling us so.
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    session_name('climb_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL === '' ? '/' : BASE_URL . '/',
        'httponly' => true,   // JavaScript cannot read the session cookie
        'samesite' => 'Lax',  // other sites cannot send it with their forms
        'secure' => $https,   // https-only when served over https
    ]);
    session_start();
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/** The logged-in climber's USER row (without the hash), or null. */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (current_user_id() !== null) {
            $st = db()->prepare(
                'SELECT UserID, Username, FirstName, LastName, Email
                 FROM `USER` WHERE UserID = ?'
            );
            $st->execute([current_user_id()]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

/**
 * Stop here unless someone is logged in; send them to log in, then back to
 * the page they wanted. Returns the logged-in UserID.
 */
function require_login(): int
{
    $id = current_user_id();
    if ($id !== null && current_user() !== null) {
        return $id;
    }
    // Logged-in user no longer exists (e.g. after a reset.sh): start clean.
    if ($id !== null) {
        log_out();
        start_session();
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $prefix = BASE_URL . '/';
    $next = strpos($uri, $prefix) === 0 ? substr($uri, strlen($prefix)) : '';
    redirect('accounts/login.php' . ($next !== '' ? '?next=' . urlencode($next) : ''));
    exit; // redirect() already exits; this keeps static analysis happy
}

/** Log in and sign up send logged-in climbers straight to Home. */
function require_guest(): void
{
    if (current_user_id() !== null) {
        redirect('home/');
    }
}

function log_in(int $userId): void
{
    // New session ID on login, so an ID planted before login is useless.
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    unset($_SESSION['csrf']);
}

function log_out(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $params['path'],
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $params['secure'],
    ]);
    session_destroy();
}

/**
 * Only allow "next" to point at a page inside this app (folder/page.php),
 * never at another site.
 */
function safe_next(string $next): ?string
{
    return preg_match('#^[a-z_]+/([a-z_]+\.php)?(\?[A-Za-z0-9_=&%.\-]*)?$#', $next) ? $next : null;
}
