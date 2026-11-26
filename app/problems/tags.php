<?php
require_once __DIR__ . '/../locations/_common.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    loc_check_csrf();
    try {
        $action = loc_value($_POST, 'action');
        $name = loc_value($_POST, 'TagName');
        $id = filter_var(loc_value($_POST, 'TagID'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($action !== 'delete' && ($name === '' || mb_strlen($name) > 50)) throw new InvalidArgumentException('Enter a tag name of at most 50 characters.');
        if ($action === 'add') {
            loc_query('INSERT INTO TAG (TagName) VALUES (?)', [$name]);
        } elseif ($action === 'edit' && $id) {
            loc_query('UPDATE TAG SET TagName=? WHERE TagID=?', [$name, $id]);
        } elseif ($action === 'delete' && $id) {
            loc_query('DELETE FROM TAG WHERE TagID=?', [$id]);
        } else {
            throw new InvalidArgumentException('Choose a valid tag action.');
        }
        header('Location: tags.php?saved=1');
        exit;
    } catch (PDOException $e) {
        $error = loc_database_error($e);
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }
}
$tags = loc_query('SELECT * FROM TAG ORDER BY TagName')->fetchAll(PDO::FETCH_ASSOC);
loc_start('Shared tags');
loc_error($error);
?>
<a href="../locations/index.php">Back to locations</a>
<p>Renaming a tag changes its name on every linked problem. Tags in use cannot be deleted.</p>
<?php if (loc_value($_GET, 'saved') === '1'): ?><p class="success">Tag change saved.</p><?php endif; ?>
<h2>Add a tag</h2>
<form method="post">
<?= loc_csrf() ?><input type="hidden" name="action" value="add">
<?php loc_input('TagName', 'Tag name', loc_value($_POST, 'action') === 'add' ? loc_value($_POST, 'TagName') : '', 'text', true, 50); ?>
<button>Add tag</button>
</form>
<h2>Existing tags</h2>
<?php foreach ($tags as $tag): ?>
<div class="record">
<form method="post">
<?= loc_csrf() ?><input type="hidden" name="TagID" value="<?= (int) $tag['TagID'] ?>">
<label>Tag name <input name="TagName" value="<?= loc_h($error !== '' && loc_value($_POST, 'action') === 'edit' && loc_value($_POST, 'TagID') === (string) $tag['TagID'] ? loc_value($_POST, 'TagName') : $tag['TagName']) ?>" required maxlength="50"></label>
<button name="action" value="edit">Save name</button>
</form>
<form method="post" data-confirm="Delete this shared tag? Tags in use cannot be deleted.">
<?= loc_csrf() ?>
<input type="hidden" name="TagID" value="<?= (int) $tag['TagID'] ?>">
<button class="danger" name="action" value="delete">Delete tag</button>
</form>
</div>
<?php endforeach; loc_end(); ?>
