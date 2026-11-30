<?php
// Filter and sort the signed-in user's goals (Q6 in db/queries/kushaal.sql).
declare(strict_types=1);

require_once __DIR__ . '/_common.php';
$userId = require_login();
$pdo = db();
$today = goal_today($pdo);

$statusTabs = ['' => 'All'] + GOAL_STATUSES;
$status = goal_text($_GET, 'status');
$status = isset($statusTabs[$status]) ? $status : '';
$style = goal_text($_GET, 'style');
$style = isset(GOAL_STYLES[$style]) ? $style : '';
$sort = goal_text($_GET, 'sort') === 'latest' ? 'latest' : 'earliest';

$statement = $pdo->prepare(<<<'SQL'
    SELECT g.GoalID, g.TargetStyle, g.TargetDate, g.Status, g.AchievedDate, g.CreatedAt,
           CASE WHEN g.TargetStyle = 'boulder' THEN gr.VScale
                ELSE COALESCE(gr.YDS, gr.FrenchGrade) END AS Grade
    FROM GOAL g
    JOIN GRADE gr ON gr.GradeID = g.GradeID
    WHERE g.UserID = ?
      AND (? IS NULL OR g.Status = ?)
      AND (? IS NULL OR g.TargetStyle = ?)
    ORDER BY CASE WHEN ? = 'latest' THEN g.TargetDate END DESC,
             g.TargetDate, g.GoalID
    SQL);
$statusFilter = null_if_blank($status);
$styleFilter = null_if_blank($style);
$statement->execute([$userId, $statusFilter, $statusFilter, $styleFilter, $styleFilter, $sort]);
$goals = $statement->fetchAll();

goal_start('Goals');
?>
<p>Goals change when you update them.</p>
<div class="home-actions">
    <a class="button" href="<?= e(url('goals/add.php')) ?>">Create goal</a>
</div>
<nav class="goals-status" aria-label="Filter goals by status">
<?php foreach ($statusTabs as $value => $label): ?>
    <?php $query = http_build_query(array_filter(['status' => $value, 'style' => $style, 'sort' => $sort])); ?>
    <a href="<?= e(url('goals/?' . $query)) ?>"<?= $value === $status ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
</nav>
<form method="get" action="<?= e(url('goals/')) ?>" class="goals-filters">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <label>Style
        <select name="style">
            <option value="">All styles</option>
<?php foreach (GOAL_STYLES as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= $value === $style ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
        </select>
    </label>
    <label>Sort by
        <select name="sort">
            <option value="earliest"<?= $sort === 'earliest' ? ' selected' : '' ?>>Target: earliest</option>
            <option value="latest"<?= $sort === 'latest' ? ' selected' : '' ?>>Target: latest</option>
        </select>
    </label>
    <button type="submit" class="secondary">Apply filters</button>
</form>

<?php foreach ($goals as $goal): ?>
    <article class="home-panel home-detail goal-card">
        <h2><?= e($goal['Grade']) ?> <span aria-hidden="true">|</span> <?= e(GOAL_STYLES[$goal['TargetStyle']]) ?></h2>
        <p>Target: <?= e(goal_date($goal['TargetDate'])) ?></p>
<?php if ($goal['Status'] === 'active' && $goal['TargetDate'] < $today): ?>
        <small>Past target date · still active</small>
<?php elseif ($goal['Status'] === 'achieved'): ?>
        <small>Achieved <?= e(goal_date($goal['AchievedDate'])) ?> · created <?= e(goal_date($goal['CreatedAt'])) ?></small>
<?php else: ?>
        <small><?= e(GOAL_STATUSES[$goal['Status']]) ?> · created <?= e(goal_date($goal['CreatedAt'])) ?></small>
<?php endif; ?>
        <div class="goal-card-actions">
            <a href="<?= e(url('goals/edit.php?id=' . (int) $goal['GoalID'])) ?>">Update goal</a>
            <a class="goal-delete-link" href="<?= e(url('goals/delete.php?id=' . (int) $goal['GoalID'])) ?>">Delete</a>
        </div>
    </article>
<?php endforeach; ?>

<?php if ($goals): ?>
    <p class="home-caption">
        <?= count($goals) ?><?= $status === '' ? '' : ' ' . e($status) ?> goal<?= count($goals) === 1 ? '' : 's' ?>
    </p>
<?php else: ?>
    <p class="home-panel home-detail"><?= $status !== '' || $style !== '' ? 'No goals match these filters.' : 'No goals yet.' ?></p>
<?php endif; ?>
<?php goal_end(); ?>
