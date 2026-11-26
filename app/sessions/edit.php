<?php
// Edit Session -- Owner: Chenyue.
//
// Only Feeling and SessionNotes can change. The date and location stay fixed
// once a session has attempts, because rules 8 and 15 were checked against
// them when each attempt was saved; to fix those, delete the session and log
// it again. Feeling 1-5 is also checked by chk_session_feeling (rule 5).
require_once __DIR__ . '/_lib.php';
$userId = require_login();

$session = load_session($userId, int_param($_GET['id'] ?? null));
$sessionId = (int) $session['SessionID'];

$values = ['feeling' => (string) $session['Feeling'], 'notes' => (string) $session['SessionNotes']];
$errors = [];
$dbError = null;

if (is_post()) {
    csrf_check();
    $values = ['feeling' => post('feeling'), 'notes' => post('notes')];
    $feeling = int_param($values['feeling']);
    if ($feeling === null || $feeling > 5) {
        $errors['feeling'] = 'Choose how you felt, from 1 to 5.';
    }
    if (mb_strlen($values['notes']) > 2000) {
        $errors['notes'] = 'Notes can be at most 2000 characters.';
    }
    if (!$errors) {
        try {
            $st = db()->prepare(
                'UPDATE `SESSION` SET Feeling = ?, SessionNotes = ? WHERE SessionID = ? AND UserID = ?'
            );
            $st->execute([$feeling, null_if_blank($values['notes']), $sessionId, $userId]);
            flash('success', 'Session updated.');
            redirect('sessions/detail.php?id=' . $sessionId);
        } catch (PDOException $e) {
            $dbError = db_error_message($e);
        }
    }
}

page_start('Edit Session', 'sessions');
sessions_css();
?>
<p><a href="<?= e(url('sessions/detail.php?id=' . $sessionId)) ?>">← Back to session</a></p>
<?php form_error($dbError); ?>

<form method="post" class="card" novalidate>
    <?= csrf_field() ?>
    <dl class="facts">
        <dt>Date</dt><dd><?= e(nice_date($session['SessionDate'])) ?></dd>
        <dt>Location</dt><dd><?= e($session['LocationName']) ?></dd>
    </dl>
    <p class="muted small">Date and location cannot change once attempts are logged. To fix them, delete the session and log it again.</p>

    <fieldset class="feeling"<?= isset($errors['feeling']) ? ' aria-invalid="true"' : '' ?>>
        <legend>How did you feel?</legend>
        <div class="segmented">
<?php foreach (FEELINGS as $n => $word): ?>
            <label><input type="radio" name="feeling" value="<?= $n ?>"<?= $values['feeling'] === (string) $n ? ' checked' : '' ?> required>
                <span><strong><?= $n ?></strong><small><?= e($word) ?></small></span></label>
<?php endforeach; ?>
        </div>
        <?php field_error($errors, 'feeling'); ?>
    </fieldset>

    <label><span>Notes <span class="muted">(optional)</span></span>
        <textarea name="notes" rows="4" maxlength="2000"><?= e($values['notes']) ?></textarea>
        <?php field_error($errors, 'notes'); ?>
    </label>

    <button type="submit">Save changes</button>
</form>
<?php page_end(); ?>
