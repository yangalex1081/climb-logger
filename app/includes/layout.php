<?php
// Climb Logger -- page frame: header, flash messages, bottom tab bar.
// Owner: Alex.
//
//     page_start('Session History', 'sessions');   // tab to highlight
//     ... your HTML ...
//     page_end();
//
// Tabs: 'home', 'sessions', 'problems', 'goals', 'more'. Pass null (log in,
// sign up) to hide the tab bar.

declare(strict_types=1);

const TABS = [
    'home' => ['Home', 'home/'],
    'sessions' => ['Sessions', 'sessions/'],
    'problems' => ['Problems', 'locations/'],
    'goals' => ['Goals', 'goals/'],
    'more' => ['More', 'accounts/more.php'],
];

$GLOBALS['current_tab'] = null;

function page_start(string $title, ?string $tab = null): void
{
    $GLOBALS['current_tab'] = $tab;
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Climb Logger</title>
    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body class="<?= $tab === null ? 'no-tabs' : 'has-tabs' ?>">
<header class="top">
    <h1><?= e($title) ?></h1>
</header>
<main>
<?php foreach (take_flashes() as $f): ?>
    <p class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></p>
<?php endforeach; ?>
<?php
}

function page_end(): void
{
    $tab = $GLOBALS['current_tab'];
    ?>
</main>
<?php if ($tab !== null && current_user_id() !== null): ?>
<nav class="tabs" aria-label="Main">
<?php foreach (TABS as $key => [$label, $path]): ?>
    <a href="<?= e(url($path)) ?>"<?= $key === $tab ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
<script src="<?= e(url('assets/app.js')) ?>"></script>
</body>
</html>
<?php
}

/** Print a form error box if there is one. */
function form_error(?string $error): void
{
    if ($error !== null && $error !== '') {
        echo '<p class="flash flash-error" role="alert">' . e($error) . '</p>';
    }
}
