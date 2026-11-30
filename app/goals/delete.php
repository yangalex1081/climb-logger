<?php
// Confirm before deleting a goal (Q11 in db/queries/kushaal.sql).
declare(strict_types=1);

require_once __DIR__ . '/_common.php';
$userId = require_login();
$pdo = db();
$error = null;
if (is_post()) {
    goal_check_csrf();
}
$goal = goal_load($pdo, goal_id($_GET['id'] ?? null), $userId);
$id = (int) $goal['GoalID'];

if (is_post()) {
    try {
        $statement = $pdo->prepare('DELETE FROM GOAL WHERE GoalID = ? AND UserID = ?');
        $statement->execute([$id, $userId]);
        if ($statement->rowCount() === 0) {
            goal_not_found();
        }
        flash('success', 'Goal deleted.');
        redirect('goals/');
    } catch (PDOException $exception) {
        $error = db_error_message($exception);
    }
}

goal_start('Delete goal');
?>
<p>Delete your <strong><?= e($goal['Grade']) ?> <?= e(GOAL_STYLES[$goal['TargetStyle']]) ?></strong> goal due <?= e(goal_date($goal['TargetDate'])) ?>?</p>
<?php form_error($error); ?>
<form method="post" action="<?= e(url('goals/delete.php?id=' . $id)) ?>" class="home-actions">
    <?= csrf_field() ?>
    <button type="submit" class="danger">Confirm delete</button>
    <a class="button secondary" href="<?= e(url('goals/')) ?>">Cancel</a>
</form>
<?php goal_end(); ?>
