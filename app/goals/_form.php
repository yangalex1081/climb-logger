<?php
// Shared Create and Update Goal form. See Q7–Q10 in db/queries/kushaal.sql.
declare(strict_types=1);

require_once __DIR__ . '/_common.php';
$userId = require_login();
if (!isset($editing)) {
    goal_not_found();
}
$pdo = db();
$title = $editing ? 'Update goal' : 'Create goal';
$error = null;

if (is_post()) {
    goal_check_csrf();
}

if ($editing) {
    $goal = goal_load($pdo, goal_id($_GET['id'] ?? null), $userId);
    $created = substr($goal['CreatedAt'], 0, 10);
    $formPath = 'goals/edit.php?id=' . (int) $goal['GoalID'];
} else {
    $goal = [
        'TargetStyle' => 'boulder',
        'GradeID' => '',
        'TargetDate' => '',
        'Status' => 'active',
        'AchievedDate' => null,
    ];
    $created = goal_today($pdo);
    $formPath = 'goals/add.php';
}

if (is_post()) {
    $goal['TargetStyle'] = goal_text($_POST, 'style');
    $goal['GradeID'] = goal_text($_POST, 'grade');
    $goal['TargetDate'] = goal_text($_POST, 'targetDate');
    $goal['Status'] = goal_text($_POST, 'status');
    $goal['AchievedDate'] = $goal['Status'] === 'achieved' ? goal_text($_POST, 'achievedDate') : null;
    $gradeId = goal_id($goal['GradeID']);

    if (!isset(GOAL_STYLES[$goal['TargetStyle']], GOAL_STATUSES[$goal['Status']]) || $gradeId === null) {
        $error = 'Choose a climbing style, target grade, and status.';
    } elseif (!goal_valid_date($goal['TargetDate'])) {
        $error = 'Enter a valid target date.';
    } elseif ($goal['TargetDate'] < $created) {
        $error = 'Target date cannot be before the creation date.';
    } elseif ($goal['Status'] === 'achieved' && !goal_valid_date($goal['AchievedDate'])) {
        $error = 'Enter an achieved date when the status is Achieved.';
    }

    if ($error === null) {
        $values = [$gradeId, $goal['TargetStyle'], $goal['TargetDate'], $goal['Status'], $goal['AchievedDate']];
        try {
            if ($editing) {
                $statement = $pdo->prepare(<<<'SQL'
                    UPDATE GOAL
                    SET GradeID = ?, TargetStyle = ?, TargetDate = ?, Status = ?, AchievedDate = ?
                    WHERE GoalID = ? AND UserID = ?
                    SQL);
                $statement->execute([...$values, (int) $goal['GoalID'], $userId]);
                if ($statement->rowCount() === 0) {
                    // MySQL also reports zero for an unchanged row.
                    goal_load($pdo, (int) $goal['GoalID'], $userId);
                }
            } else {
                $statement = $pdo->prepare(<<<'SQL'
                    INSERT INTO GOAL (GradeID, TargetStyle, TargetDate, Status, AchievedDate, UserID)
                    VALUES (?, ?, ?, ?, ?, ?)
                    SQL);
                $statement->execute([...$values, $userId]);
            }
            flash('success', $editing ? 'Goal updated.' : 'Goal created.');
            redirect('goals/');
        } catch (PDOException $exception) {
            $error = db_error_message($exception);
        }
    }
}

// Both grade sets are available so changing a style updates the picker in place.
$grades = ['boulder' => [], 'route' => []];
foreach ($pdo->query('SELECT GradeID, VScale, YDS, FrenchGrade FROM GRADE ORDER BY GradeID') as $grade) {
    $scale = $grade['VScale'] !== null ? 'boulder' : 'route';
    $grades[$scale][] = $grade;
}

goal_start($title);
?>
<p><a href="<?= e(url('goals/')) ?>">Back</a></p>
<p><?= $editing ? 'Keep your target and status current.' : 'Set a climbing target.' ?></p>
<?php form_error($error); ?>
<form method="post" action="<?= e(url($formPath)) ?>" class="goal-form">
    <?= csrf_field() ?>
    <label>Climbing style *
        <select name="style" required>
<?php foreach (GOAL_STYLES as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= $value === $goal['TargetStyle'] ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
        </select>
    </label>
    <label>Target grade *
        <select name="grade" required>
            <option value="">Choose a grade</option>
<?php foreach ($grades as $scale => $options): ?>
            <optgroup label="<?= $scale === 'boulder' ? 'V-scale' : 'Route grades' ?>" data-goal-scale="<?= e($scale) ?>">
<?php foreach ($options as $grade): ?>
                <?php $label = $grade['VScale'] ?? implode(' / ', array_filter([$grade['YDS'], $grade['FrenchGrade']])); ?>
                <option value="<?= (int) $grade['GradeID'] ?>"<?= (string) $grade['GradeID'] === (string) $goal['GradeID'] ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
            </optgroup>
<?php endforeach; ?>
        </select>
    </label>
    <label>Target date *
        <input type="date" name="targetDate" required min="<?= e($created) ?>" value="<?= e($goal['TargetDate']) ?>">
    </label>
    <label>Created on
        <input type="text" value="<?= e(goal_date($created)) ?>" readonly>
    </label>
    <label>Status *
        <select name="status" required>
<?php foreach (GOAL_STATUSES as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= $value === $goal['Status'] ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
        </select>
    </label>
    <label class="goal-achieved-date">Achieved date <span class="home-caption">Required for Achieved status.</span>
        <input type="date" name="achievedDate" value="<?= e($goal['AchievedDate']) ?>"<?= $goal['Status'] === 'achieved' ? ' required' : '' ?>>
    </label>
    <p class="home-caption">* Required. Target date cannot be before creation.</p>
    <div class="home-actions">
        <button type="submit"><?= $editing ? 'Save changes' : 'Create goal' ?></button>
        <a class="button secondary" href="<?= e(url('goals/')) ?>">Cancel</a>
    </div>
</form>
<script src="<?= e(url('goals/goals.js')) ?>" defer></script>
<?php goal_end(); ?>
