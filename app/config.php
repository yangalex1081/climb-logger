<?php
// Climb Logger -- app settings, read from ../.env (the repo root).
// Owner: Alex. Nothing else in the app reads credentials, and nothing is
// hard-coded here: copy .env.example to .env and fill it in.
//
// .env sits OUTSIDE app/, so Apache never serves it. That is why app/ is
// linked into htdocs on its own instead of copying the whole repo there.

declare(strict_types=1);

function load_env(string $file): array
{
    $values = [];
    if (!is_readable($file)) {
        return $values;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        $quoted = strlen($value) >= 2
            && ($value[0] === '"' || $value[0] === "'")
            && substr($value, -1) === $value[0];
        if ($quoted) {
            $value = substr($value, 1, -1);
        }
        $values[$key] = $value;
    }
    return $values;
}

$env = load_env(dirname(__DIR__) . '/.env');

define('DB_HOST', $env['DB_HOST'] ?? 'localhost');
define('DB_PORT', $env['DB_PORT'] ?? '3306');
define('DB_NAME', $env['DB_NAME'] ?? 'climb_logger');
// The app's own account (the host's climb_app, from db/security/grants.sql).
// Blank = fall back to DB_USER / DB_PASSWORD, which reset.sh also uses.
$appUser = $env['APP_DB_USER'] ?? '';
define('DB_USER', $appUser !== '' ? $appUser : ($env['DB_USER'] ?? 'root'));
define('DB_PASSWORD', $appUser !== '' ? ($env['APP_DB_PASSWORD'] ?? '') : ($env['DB_PASSWORD'] ?? ''));
unset($appUser);

// 1 = show full PHP/SQL errors (your laptop). The host sets 0 before sharing
// the ngrok link, so strangers never see table names or SQL.
define('APP_DEBUG', ($env['APP_DEBUG'] ?? '1') === '1');

unset($env);
