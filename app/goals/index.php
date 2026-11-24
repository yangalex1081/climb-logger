<?php
// PLACEHOLDER from the app skeleton -- Owner: Kushaal. Replace this page
// with the Goals list, then add goals/add.php and goals/edit.php.
// Pattern: bootstrap, require_login(), queries limited to $userId, e().
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();

// Example query: this climber's goals with the grade label for their style.
$st = db()->prepare(
    'SELECT go.GoalID, go.TargetStyle, go.TargetDate, go.Status,
            COALESCE(g.VScale, g.YDS, g.FrenchGrade) AS Grade
     FROM GOAL AS go
     JOIN GRADE AS g ON g.GradeID = go.GradeID
     WHERE go.UserID = ?
     ORDER BY go.TargetDate'
);
$st->execute([$userId]);
$goals = $st->fetchAll();

page_start('Goals', 'goals');
?>
<p class="muted">Placeholder — Kushaal's Goals list goes here.</p>
<ul class="list">
<?php foreach ($goals as $g): ?>
    <li><span class="item"><?= e($g['Grade']) ?> <?= e($g['TargetStyle']) ?> by <?= e($g['TargetDate']) ?> · <?= e($g['Status']) ?></span></li>
<?php endforeach; ?>
<?php if (!$goals): ?>
    <li><span class="item muted">No goals yet.</span></li>
<?php endif; ?>
</ul>
<?php page_end(); ?>
