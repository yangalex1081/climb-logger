<?php
// New Session -- Owner: Chenyue.
//
// A session is never saved on its own (rule 6: every session has at least one
// attempt). This page only checks where / when / how it felt and keeps it as a
// draft in the PHP session; Add Attempt then saves the SESSION row and its
// first ATTEMPT row together, in one transaction.
//
// Problem Detail links here as new.php?location_id=4&problem_id=12, which
// preselects the location and, on the next screen, the problem.
require_once __DIR__ . '/_lib.php';
$userId = require_login();

$today = date('Y-m-d');
$locations = all_locations();
$validLocationIds = array_map('intval', array_column($locations, 'LocationID'));

// Start from an unfinished draft if the climber came Back from Add Attempt.
$draft = $_SESSION['session_draft'] ?? null;
$values = [
    'location' => (string) ($draft['LocationID'] ?? (int_param($_GET['location_id'] ?? null) ?? '')),
    'date' => (string) ($draft['SessionDate'] ?? $today),
    'feeling' => (string) ($draft['Feeling'] ?? ''),
    'notes' => (string) ($draft['SessionNotes'] ?? ''),
];
$problemId = int_param($_GET['problem_id'] ?? null) ?? ($draft['ProblemID'] ?? null);
$errors = [];

if (is_post()) {
    csrf_check();
    $values = [
        'location' => post('location'),
        'date' => post('date'),
        'feeling' => post('feeling'),
        'notes' => post('notes'),
    ];
    $problemId = int_param($_POST['problem_id'] ?? null);

    $locationId = int_param($values['location']);
    if ($locationId === null || !in_array($locationId, $validLocationIds, true)) {
        $errors['location'] = 'Choose where you climbed.';
    }
    if (!is_valid_date($values['date'])) {
        $errors['date'] = 'Enter a real date.';
    } elseif ($values['date'] > $today) {
        $errors['date'] = 'A session cannot be in the future.';
    }
    $feeling = int_param($values['feeling']);
    if ($feeling === null || $feeling > 5) {
        $errors['feeling'] = 'Choose how you felt, from 1 to 5.'; // rule 5
    }
    if (mb_strlen($values['notes']) > 2000) {
        $errors['notes'] = 'Notes can be at most 2000 characters.';
    }

    if (!$errors) {
        $_SESSION['session_draft'] = [
            'LocationID' => $locationId,
            'SessionDate' => $values['date'],
            'Feeling' => $feeling,
            'SessionNotes' => null_if_blank($values['notes']),
            'ProblemID' => $problemId,
        ];
        redirect('sessions/attempt_add.php?draft=1');
    }
}

page_start('New Session', 'sessions');
sessions_css();
?>
<p><a href="<?= e(url('sessions/')) ?>">← Sessions</a></p>

<form method="post" class="card" novalidate>
    <?= csrf_field() ?>
<?php if ($problemId !== null): ?>
    <input type="hidden" name="problem_id" value="<?= (int) $problemId ?>">
<?php endif; ?>

    <label>Location
        <select name="location" required<?= isset($errors['location']) ? ' aria-invalid="true"' : '' ?>>
            <option value="">Choose a location</option>
<?php foreach ($locations as $loc): ?>
            <option value="<?= (int) $loc['LocationID'] ?>"<?= (string) $loc['LocationID'] === $values['location'] ? ' selected' : '' ?>>
                <?= e($loc['Name']) ?> (<?= e($loc['LocationType']) ?>, <?= e($loc['City']) ?>)
            </option>
<?php endforeach; ?>
        </select>
        <?php field_error($errors, 'location'); ?>
    </label>

    <label>Date
        <input type="date" name="date" value="<?= e($values['date']) ?>" max="<?= e($today) ?>" required<?= isset($errors['date']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'date'); ?>
    </label>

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
        <textarea name="notes" rows="3" maxlength="2000" placeholder="Conditions, who you climbed with, how it went"><?= e($values['notes']) ?></textarea>
        <?php field_error($errors, 'notes'); ?>
    </label>

    <button type="submit">Next: add first attempt</button>
    <p class="muted small">Nothing is saved until you add the first attempt.</p>
</form>
<?php page_end(); ?>
