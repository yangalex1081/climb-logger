<?php
// Edit Attempt -- Owner: Chenyue.
//
// Only Outcome and AttemptNotes can change; trg_attempt_bu_rules refuses any
// change to the session, problem or AttemptNumber, and chk_attempt_outcome
// allows only flash / send / fall / project (rule 10).
require_once __DIR__ . '/_lib.php';
$userId = require_login();

$attempt = load_attempt($userId, int_param($_GET['id'] ?? null));
$attemptId = (int) $attempt['AttemptID'];

$values = ['outcome' => $attempt['Outcome'], 'notes' => (string) $attempt['AttemptNotes']];
$errors = [];
$dbError = null;

if (is_post()) {
    csrf_check();
    $values = ['outcome' => post('outcome'), 'notes' => post('notes')];
    if (!isset(OUTCOMES[$values['outcome']])) {
        $errors['outcome'] = 'Choose how the attempt went.';
    }
    if (mb_strlen($values['notes']) > 2000) {
        $errors['notes'] = 'Notes can be at most 2000 characters.';
    }
    if (!$errors) {
        try {
            $st = db()->prepare(
                'UPDATE ATTEMPT AS a
                 JOIN `SESSION` AS s ON s.SessionID = a.SessionID
                 SET a.Outcome = ?, a.AttemptNotes = ?
                 WHERE a.AttemptID = ? AND s.UserID = ?'
            );
            $st->execute([$values['outcome'], null_if_blank($values['notes']), $attemptId, $userId]);
            flash('success', 'Attempt ' . $attempt['AttemptNumber'] . ' on ' . $attempt['ProblemName'] . ' updated.');
            redirect('sessions/detail.php?id=' . (int) $attempt['SessionID']);
        } catch (PDOException $e) {
            $dbError = db_error_message($e);
        }
    }
}

page_start('Edit Attempt', 'sessions');
sessions_css();
?>
<p><a href="<?= e(url('sessions/detail.php?id=' . (int) $attempt['SessionID'])) ?>">← Back to session</a></p>
<?php form_error($dbError); ?>

<form method="post" class="card" novalidate>
    <?= csrf_field() ?>
    <dl class="facts">
        <dt>Problem</dt><dd><?= e($attempt['ProblemName']) ?> <span class="muted">· <?= e($attempt['Grade']) ?> <?= e($attempt['Style']) ?></span></dd>
        <dt>Attempt</dt><dd>#<?= (int) $attempt['AttemptNumber'] ?></dd>
        <dt>Session</dt><dd><?= e(nice_date($attempt['SessionDate'])) ?>, <?= e($attempt['LocationName']) ?></dd>
    </dl>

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
        <textarea name="notes" rows="3" maxlength="2000"><?= e($values['notes']) ?></textarea>
        <?php field_error($errors, 'notes'); ?>
    </label>

    <button type="submit">Save changes</button>
</form>
<?php page_end(); ?>
