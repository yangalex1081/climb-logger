<?php
// Session Detail -- Owner: Chenyue.
//
// One session: where, when, how it felt, its notes, three counts worked out
// from the ATTEMPT rows (attempts, sends = flash + send, distinct problems),
// and every attempt grouped by problem. Links to add / edit / delete.
require_once __DIR__ . '/_lib.php';
$userId = require_login();

$session = load_session($userId, int_param($_GET['id'] ?? null));
$sessionId = (int) $session['SessionID'];

$st = db()->prepare(
    'SELECT a.AttemptID, a.ProblemID, a.AttemptNumber, a.Outcome, a.AttemptNotes,
            p.Name AS ProblemName, p.Style, p.Colour, ' . grade_sql() . ' AS Grade
     FROM ATTEMPT AS a
     JOIN PROBLEM AS p ON p.ProblemID = a.ProblemID
     JOIN GRADE AS g ON g.GradeID = p.GradeID
     WHERE a.SessionID = ?
     ORDER BY a.AttemptID'
);
$st->execute([$sessionId]);
$attempts = $st->fetchAll();

// Group by problem, in the order the problems were first tried.
$problems = [];
$sends = 0;
foreach ($attempts as $a) {
    $problems[$a['ProblemID']]['info'] = $a;
    $problems[$a['ProblemID']]['tries'][] = $a;
    if ($a['Outcome'] === 'flash' || $a['Outcome'] === 'send') {
        $sends++;
    }
}
foreach ($problems as &$group) {
    usort($group['tries'], fn($x, $y) => $x['AttemptNumber'] <=> $y['AttemptNumber']);
}
unset($group);
$onlyOne = count($attempts) === 1;

page_start('Session', 'sessions');
sessions_css();
?>
<p><a href="<?= e(url('sessions/')) ?>">← Sessions</a></p>

<section class="card">
    <h2><?= e(nice_date($session['SessionDate'])) ?></h2>
    <p class="loc">
        <a href="<?= e(url('locations/detail.php?id=' . (int) $session['LocationID'])) ?>"><?= e($session['LocationName']) ?></a>
        <span class="muted">· <?= e($session['LocationType']) ?>, <?= e($session['City']) ?></span>
    </p>
    <p><?= feeling_dots((int) $session['Feeling']) ?> <span class="muted"><?= e(FEELINGS[(int) $session['Feeling']]) ?></span></p>
<?php if ($session['SessionNotes'] !== null && $session['SessionNotes'] !== ''): ?>
    <p class="notes"><?= nl2br(e($session['SessionNotes'])) ?></p>
<?php endif; ?>
    <div class="stats">
        <div><strong><?= count($attempts) ?></strong><span>attempts</span></div>
        <div><strong><?= $sends ?></strong><span>sends</span></div>
        <div><strong><?= count($problems) ?></strong><span>problems</span></div>
    </div>
    <div class="actions">
        <a class="button" href="<?= e(url('sessions/attempt_add.php?session=' . $sessionId)) ?>">+ Add attempt</a>
        <a class="button secondary" href="<?= e(url('sessions/edit.php?id=' . $sessionId)) ?>">Edit session</a>
    </div>
</section>

<h2>Attempts</h2>
<?php foreach ($problems as $problemId => $group):
    $p = $group['info'];
    $last = end($group['tries']); ?>
<section class="card problem">
    <div class="problem-head">
        <a href="<?= e(url('problems/detail.php?id=' . (int) $problemId)) ?>"><strong><?= e($p['ProblemName']) ?></strong></a>
        <span class="muted"><?= e($p['Grade']) ?> · <?= e($p['Style']) ?><?= $p['Colour'] ? ' · ' . e($p['Colour']) : '' ?></span>
    </div>
    <ol class="tries">
<?php foreach ($group['tries'] as $t): ?>
        <li>
            <span class="try-no">#<?= (int) $t['AttemptNumber'] ?></span>
            <?= outcome_badge($t['Outcome']) ?>
            <span class="try-notes"><?= e((string) $t['AttemptNotes']) ?></span>
            <span class="try-actions">
                <a href="<?= e(url('sessions/attempt_edit.php?id=' . (int) $t['AttemptID'])) ?>">Edit</a>
<?php if ($t['AttemptID'] === $last['AttemptID'] && !$onlyOne): ?>
                <form method="post" action="<?= e(url('sessions/attempt_delete.php')) ?>" class="inline"
                      data-confirm="Delete attempt <?= (int) $t['AttemptNumber'] ?> on <?= e($p['ProblemName']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $t['AttemptID'] ?>">
                    <input type="hidden" name="session" value="<?= $sessionId ?>">
                    <button type="submit" class="link danger-link">Delete</button>
                </form>
<?php endif; ?>
            </span>
        </li>
<?php endforeach; ?>
    </ol>
</section>
<?php endforeach; ?>

<?php if ($onlyOne): ?>
<p class="muted small">This is the session's only attempt, so it cannot be deleted on its own — a session always keeps at least one attempt. Delete the whole session instead.</p>
<?php else: ?>
<p class="muted small">Only the latest try on each problem can be deleted, so attempt numbers never have gaps.</p>
<?php endif; ?>

<form method="post" action="<?= e(url('sessions/delete.php')) ?>" class="danger-zone"
      data-confirm="Delete this session and all <?= count($attempts) ?> of its attempts? This cannot be undone.">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $sessionId ?>">
    <button type="submit" class="danger">Delete session</button>
</form>
<?php page_end(); ?>
