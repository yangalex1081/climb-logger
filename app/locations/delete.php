<?php
require_once __DIR__ . '/_common.php';
$id = loc_id($_GET['id'] ?? null);
$location = loc_record('SELECT * FROM LOCATION WHERE LocationID = ?', [$id]);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    loc_check_csrf();
    try {
        loc_query('DELETE FROM LOCATION WHERE LocationID = ?', [$id]);
        header('Location: index.php?deleted=1');
        exit;
    } catch (PDOException $e) {
        $error = 'Locations used by a problem or session must be kept. ' . loc_database_error($e);
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }
}
loc_start('Delete location');
loc_error($error);
?>
<p>Delete <strong><?= loc_h($location['Name']) ?></strong>? This cannot be undone.</p>
<p>A location with problems or sessions cannot be deleted.</p>
<form method="post" data-confirm="Delete this location? This cannot be undone.">
<?= loc_csrf() ?>
<button class="danger">Confirm delete</button>
<a href="detail.php?id=<?= $id ?>">Cancel</a>
</form>
<?php loc_end(); ?>
