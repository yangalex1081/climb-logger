<?php
// PLACEHOLDER from the app skeleton -- Owner: Chenyue. Replace this page
// with Session History (sort by date + Download CSV), then add new.php,
// detail.php, attempt_add.php and attempt_delete.php.
//
// Before building New Session: SessionID and AttemptID in
// db/schema/04_sessions_attempts.sql need AUTO_INCREMENT, or the app has to
// invent IDs (which collides when two climbers save at the same moment).
//
// Pattern: bootstrap, require_login(), queries limited to $userId, e().
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();

// Example query: this climber's sessions, newest first, with attempt counts.
$st = db()->prepare(
    'SELECT s.SessionID, s.SessionDate, s.Feeling, l.Name AS LocationName,
            COUNT(a.AttemptID) AS Attempts
     FROM `SESSION` AS s
     JOIN LOCATION AS l ON l.LocationID = s.LocationID
     LEFT JOIN ATTEMPT AS a ON a.SessionID = s.SessionID
     WHERE s.UserID = ?
     GROUP BY s.SessionID, s.SessionDate, s.Feeling, l.Name
     ORDER BY s.SessionDate DESC, s.SessionID DESC'
);
$st->execute([$userId]);
$sessions = $st->fetchAll();

page_start('Sessions', 'sessions');
?>
<p class="muted">Placeholder — Chenyue's Session History goes here.</p>
<ul class="list">
<?php foreach ($sessions as $s): ?>
    <li><span class="item"><?= e($s['SessionDate']) ?> · <?= e($s['LocationName']) ?> · <?= e($s['Attempts']) ?> attempts</span></li>
<?php endforeach; ?>
<?php if (!$sessions): ?>
    <li><span class="item muted">No sessions yet.</span></li>
<?php endif; ?>
</ul>
<?php page_end(); ?>
