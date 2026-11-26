<?php
// Add Attempt -- Owner: Chenyue.
//
// Two ways in:
//   attempt_add.php?session=7   one more try in an existing session
//   attempt_add.php?draft=1     the FIRST try of a new session (from New
//                               Session); the SESSION row and this ATTEMPT
//                               row are saved together in one transaction,
//                               so a session never exists without an attempt
//                               (rule 6).
//
// The problem list only offers problems at the session's location that were
// still up on the session date (rules 8, 15), and AttemptNumber is filled in
// here, never typed (rule 9). The triggers in db/advanced/chenyue.sql check
// all three rules again in the database; if one refuses the row, its message
// is shown on this form.
require_once __DIR__ . '/_lib.php';
$userId = require_login();

$isDraft = isset($_GET['draft']);
if ($isDraft) {
    $draft = $_SESSION['session_draft'] ?? null;
    if (!$draft) {
        redirect('sessions/new.php'); // draft expired or already saved
    }
    $locSt = db()->prepare('SELECT Name AS LocationName, LocationType FROM LOCATION WHERE LocationID = ?');
    $locSt->execute([$draft['LocationID']]);
    $session = ($locSt->fetch() ?: ['LocationName' => '?', 'LocationType' => '']) + $draft + ['SessionID' => null];
} else {
    $session = load_session($userId, int_param($_GET['session'] ?? null));
}
$sessionId = $session['SessionID'] === null ? null : (int) $session['SessionID'];

$choices = problem_choices((int) $session['LocationID'], $session['SessionDate'], $sessionId);
$byId = array_column($choices, null, 'ProblemID');

$values = [
    'problem' => (string) ($_GET['problem'] ?? ($isDraft ? ($draft['ProblemID'] ?? '') : '')),
    'outcome' => '',
    'notes' => '',
];
$errors = [];
$dbError = null;

if (is_post()) {
    csrf_check();
    $values = ['problem' => post('problem'), 'outcome' => post('outcome'), 'notes' => post('notes')];
    $problemId = int_param($values['problem']);
    if ($problemId === null || !isset($byId[$problemId])) {
        $errors['problem'] = 'Choose a problem at ' . $session['LocationName'] . '.';
    }
    if (!isset(OUTCOMES[$values['outcome']])) {
        $errors['outcome'] = 'Choose how the attempt went.'; // rule 10
    }
    if (mb_strlen($values['notes']) > 2000) {
        $errors['notes'] = 'Notes can be at most 2000 characters.';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            if ($isDraft) {
                // New session: insert it first; its first attempt is number 1.
                $st = $pdo->prepare(
                    'INSERT INTO `SESSION` (UserID, LocationID, SessionDate, Feeling, SessionNotes)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $st->execute([$userId, $draft['LocationID'], $draft['SessionDate'], $draft['Feeling'], $draft['SessionNotes']]);
                $sessionId = (int) $pdo->lastInsertId();
                $nextNumber = 1;
            } else {
                // Existing session: lock its row so two saves on the same
                // session (two tabs, two phones) take turns instead of both
                // picking the same AttemptNumber.
                $lock = $pdo->prepare('SELECT SessionID FROM `SESSION` WHERE SessionID = ? AND UserID = ? FOR UPDATE');
                $lock->execute([$sessionId, $userId]);
                if (!$lock->fetch()) {
                    throw new RuntimeException('session gone');
                }
                $num = $pdo->prepare(
                    'SELECT COALESCE(MAX(AttemptNumber), 0) + 1 FROM ATTEMPT WHERE SessionID = ? AND ProblemID = ?'
                );
                $num->execute([$sessionId, $problemId]);
                $nextNumber = (int) $num->fetchColumn();
            }

            $st = $pdo->prepare(
                'INSERT INTO ATTEMPT (SessionID, ProblemID, AttemptNumber, Outcome, AttemptNotes)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $st->execute([$sessionId, $problemId, $nextNumber, $values['outcome'], null_if_blank($values['notes'])]);

            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $dbError = db_error_message($e); // e.g. "Rule 8: the problem is not at the session's location"
            if ($isDraft) {
                $sessionId = null;
            }
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            not_found();
        }

        if ($dbError === null) {
            $problemName = $byId[$problemId]['Name'];
            if ($isDraft) {
                unset($_SESSION['session_draft']);
                flash('success', 'Session saved with its first attempt on ' . $problemName . '.');
            } else {
                flash('success', 'Attempt ' . $nextNumber . ' on ' . $problemName . ' saved.');
            }
            if (isset($_POST['another'])) {
                redirect('sessions/attempt_add.php?session=' . $sessionId . '&problem=' . $problemId);
            }
            redirect('sessions/detail.php?id=' . $sessionId);
        }
    }
}

$back = $isDraft ? url('sessions/new.php') : url('sessions/detail.php?id=' . $sessionId);
page_start($isDraft ? 'First Attempt' : 'Add Attempt', 'sessions');
sessions_css();
?>
<p><a href="<?= e($back) ?>">← <?= $isDraft ? 'Back to New Session' : 'Back to session' ?></a></p>

<div class="card context">
    <strong><?= e($session['LocationName']) ?></strong>
    <span class="muted">· <?= e(nice_date($session['SessionDate'])) ?></span>
    <?= feeling_dots((int) $session['Feeling']) ?>
<?php if ($isDraft): ?>
    <p class="muted small">New session — it is saved together with this attempt.</p>
<?php endif; ?>
</div>

<?php form_error($dbError); ?>

<?php if (!$choices): ?>
<div class="card">
    <p>There are no problems at <?= e($session['LocationName']) ?> that were up on <?= e(nice_date($session['SessionDate'])) ?>.</p>
    <p><a href="<?= e(url('problems/add.php?location_id=' . (int) $session['LocationID'])) ?>">Add a problem at this location</a>, then come back.</p>
</div>
<?php else: ?>
<form method="post" class="card" novalidate>
    <?= csrf_field() ?>

    <label>Problem
        <select name="problem" id="problem" required<?= isset($errors['problem']) ? ' aria-invalid="true"' : '' ?>>
            <option value="">Choose a problem</option>
<?php
$groups = [];
foreach ($choices as $c) {
    $groups[$c['Style'] === 'boulder' ? 'Boulders' : 'Routes'][] = $c;
}
foreach ($groups as $label => $rows): ?>
            <optgroup label="<?= e($label) ?>">
<?php foreach ($rows as $c): ?>
                <option value="<?= (int) $c['ProblemID'] ?>" data-next="<?= (int) $c['NextNumber'] ?>"<?= (string) $c['ProblemID'] === $values['problem'] ? ' selected' : '' ?>>
                    <?= e($c['Grade']) ?> · <?= e($c['Name']) ?><?= $c['Colour'] ? ' (' . e($c['Colour']) . ')' : '' ?>
                </option>
<?php endforeach; ?>
            </optgroup>
<?php endforeach; ?>
        </select>
        <span class="hint muted" id="attempt-number" aria-live="polite"></span>
        <?php field_error($errors, 'problem'); ?>
    </label>

    <fieldset<?= isset($errors['outcome']) ? ' aria-invalid="true"' : '' ?>>
        <legend>Outcome</legend>
        <div class="segmented outcomes">
<?php foreach (OUTCOMES as $value => $label): ?>
            <label><input type="radio" name="outcome" value="<?= e($value) ?>"<?= $values['outcome'] === $value ? ' checked' : '' ?> required>
                <span><?= e($label) ?></span></label>
<?php endforeach; ?>
        </div>
        <?php field_error($errors, 'outcome'); ?>
    </fieldset>

    <label><span>Notes <span class="muted">(optional)</span></span>
        <textarea name="notes" rows="2" maxlength="2000" placeholder="Beta, what went wrong, what to try next"><?= e($values['notes']) ?></textarea>
        <?php field_error($errors, 'notes'); ?>
    </label>

    <div class="actions">
        <button type="submit"><?= $isDraft ? 'Save session' : 'Save attempt' ?></button>
        <button type="submit" name="another" value="1" class="secondary">Save and log another</button>
    </div>
</form>
<?php endif; ?>
<script src="<?= e(url('sessions/sessions.js')) ?>"></script>
<?php page_end(); ?>
