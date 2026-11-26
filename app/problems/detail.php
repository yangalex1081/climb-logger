<?php
require_once __DIR__ . '/../locations/_common.php';
$id = loc_id($_GET['id'] ?? null);
$problem = loc_record('SELECT p.*, l.Name AS LocationName, g.VScale, g.YDS, g.FrenchGrade
    FROM PROBLEM p JOIN LOCATION l ON p.LocationID=l.LocationID
    JOIN GRADE g ON p.GradeID=g.GradeID WHERE p.ProblemID=?', [$id]);
$tags = loc_query('SELECT t.TagName FROM TAG t JOIN PROBLEM_TAG pt ON t.TagID=pt.TagID WHERE pt.ProblemID=? ORDER BY t.TagName', [$id])->fetchAll(PDO::FETCH_COLUMN);
$attempts = loc_query('SELECT s.SessionID, s.SessionDate, a.AttemptNumber, a.Outcome, a.AttemptNotes
    FROM ATTEMPT a JOIN `SESSION` s ON a.SessionID=s.SessionID
    WHERE a.ProblemID=? AND s.UserID=? ORDER BY s.SessionDate DESC, s.SessionID DESC, a.AttemptNumber', [$id, current_user_id()])->fetchAll(PDO::FETCH_ASSOC);
loc_start($problem['Name']);
?>
<a href="../locations/detail.php?id=<?= (int) $problem['LocationID'] ?>">Back to <?= loc_h($problem['LocationName']) ?></a>
<?php if (loc_value($_GET, 'saved') === '1'): ?><p class="success">Problem saved.</p><?php endif; ?>
<dl>
<dt>Style and grade</dt><dd><?= loc_h($problem['Style']) ?> · <?= loc_h(loc_grade($problem)) ?></dd>
<dt>Colour</dt><dd><?= loc_h($problem['Colour'] ?: 'Not set') ?></dd>
<dt>Set date</dt><dd><?= loc_h($problem['SetDate'] ?: 'Not set') ?></dd>
<dt>Removed date</dt><dd><?= loc_h($problem['RemovedDate'] ?: 'Not set') ?></dd>
<dt>Tags</dt><dd><?= loc_h($tags ? implode(', ', $tags) : 'No tags') ?></dd>
</dl>
<a class="action" href="edit.php?id=<?= $id ?>">Edit problem</a>
<a class="action danger" href="delete.php?id=<?= $id ?>">Delete problem</a>
<?php if (is_file(__DIR__ . '/../sessions/new.php')): ?>
<p><a href="../sessions/new.php?location_id=<?= (int) $problem['LocationID'] ?>&amp;problem_id=<?= $id ?>">Log an attempt in a new session</a></p>
<?php else: ?>
<p><a href="../sessions/">View sessions</a> · New session logging is not available yet.</p>
<?php endif; ?>
<h2>Your attempts</h2>
<?php if (!$attempts): ?><p>You have no attempts on this problem.</p><?php endif; ?>
<?php foreach ($attempts as $attempt): ?>
<?php if (is_file(__DIR__ . '/../sessions/detail.php')): ?>
<a class="record" href="../sessions/detail.php?id=<?= (int) $attempt['SessionID'] ?>">
<?php else: ?>
<div class="record">
<?php endif; ?>
<?= loc_h($attempt['SessionDate']) ?> · Try <?= (int) $attempt['AttemptNumber'] ?> · <?= loc_h($attempt['Outcome']) ?>
<small><?= loc_h($attempt['AttemptNotes']) ?></small>
<?= is_file(__DIR__ . '/../sessions/detail.php') ? '</a>' : '</div>' ?>
<?php endforeach; loc_end(); ?>
