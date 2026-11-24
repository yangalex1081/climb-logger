<?php
// Climb Logger -- the one file every page loads first:
//
//     require_once __DIR__ . '/../includes/bootstrap.php';
//
// It loads settings, helpers, the database connection and the login session.
// Owner: Alex. Ask before changing anything in includes/.

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');

// Anything that escapes a page (a lost DB connection, a bug) lands here.
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<div style="font-family:system-ui,sans-serif;max-width:40rem;margin:2rem auto;padding:0 1rem">';
    echo '<h1>Something went wrong</h1>';
    if (APP_DEBUG) {
        echo '<pre style="white-space:pre-wrap">' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo '<p>Please go back and try again.</p>';
    }
    echo '</div>';
});

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';

start_session();
