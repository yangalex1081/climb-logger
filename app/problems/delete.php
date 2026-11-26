<?php
require_once __DIR__ . '/../locations/_common.php';
$id = loc_id($_GET['id'] ?? null);
$problem = loc_record('SELECT * FROM PROBLEM WHERE ProblemID=?', [$id]);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    loc_check_csrf();
    try {
        $pdo->beginTransaction();
        loc_query('SELECT ProblemID FROM PROBLEM WHERE ProblemID=? FOR UPDATE', [$id]);
        loc_query('DELETE FROM PROBLEM_TAG WHERE ProblemID=?', [$id]);
        loc_query('DELETE FROM PROBLEM WHERE ProblemID=?', [$id]);
        $pdo->commit();
        header('Location: ../locations/detail.php?id=' . (int) $problem['LocationID'] . '&problem_deleted=1');
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Problems with attempts must be kept. Use Edit problem to set a removed date instead. ' . loc_database_error($e);
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }
}
loc_start('Delete problem');
loc_error($error);
?>
<p>Delete <strong><?= loc_h($problem['Name']) ?></strong> and its tag links? This cannot be undone.</p>
<p>If it has historical attempts, keep it and set its removed date instead.</p>
<form method="post" data-confirm="Delete this problem and its tag links? This cannot be undone.">
<?= loc_csrf() ?>
<button class="danger">Confirm delete</button>
<a href="detail.php?id=<?= $id ?>">Cancel</a>
</form>
<?php loc_end(); ?>
