<?php
// PLACEHOLDER from the app skeleton -- Owner: Kushaal. Replace this page
// with the Home dashboard (docs/ui.md: last 4 weeks, boulder grades separate
// from route grades, flash + send both count as success).
//
// The pattern every page follows:
//   1. load bootstrap   2. $userId = require_login()
//   3. prepared statement limited to $userId
//   4. page_start(), e() around every value you print, page_end()
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();
$user = current_user();

// Example query: this climber's attempts and sends in the last 4 weeks.
$st = db()->prepare(
    "SELECT COUNT(*) AS Attempts,
            COALESCE(SUM(a.Outcome IN ('flash', 'send')), 0) AS Sends
     FROM ATTEMPT AS a
     JOIN `SESSION` AS s ON s.SessionID = a.SessionID
     WHERE s.UserID = ? AND s.SessionDate >= CURDATE() - INTERVAL 28 DAY"
);
$st->execute([$userId]);
$stats = $st->fetch();

page_start('Home', 'home');
?>
<section class="card">
    <h2>Hi, <?= e($user['FirstName']) ?></h2>
    <p>Last 4 weeks: <?= e($stats['Attempts']) ?> attempts, <?= e($stats['Sends']) ?> sends.</p>
    <p class="muted">Placeholder — Kushaal's dashboard goes here.</p>
</section>
<?php page_end(); ?>
