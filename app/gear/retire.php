<?php
// Retire / remove one piece of gear -- Owner: Alex. Queries 15-17 in
// db/queries/alex.sql. Opened from My Gear as gear/retire.php?id=<UserGearID>.
//
// Retire (the second Update) sets RetiredDate on this copy and never deletes
// it -- retired gear stays in My Gear (docs/ui.md). RetiredDate cannot be
// before PurchaseDate: chk_user_gear_retireddate (rule 20) enforces it, and
// its error is turned into a sentence below. A future retired date is
// refused here, in the app.
//
// Remove (the Delete) is for a copy entered by mistake; it posts to
// gear/remove.php. Every query is scoped to the logged-in climber, so
// changing ?id= cannot reach someone else's gear.
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

// Query 16: this copy, only if it belongs to the logged-in climber.
$st = db()->prepare(
    'SELECT ug.UserGearID, ug.PurchaseDate, ug.RetiredDate,
            g.GearType, g.Brand, g.Model
     FROM USER_GEAR AS ug
     JOIN GEAR AS g ON g.GearID = ug.GearID
     WHERE ug.UserGearID = ? AND ug.UserID = ?'
);
$st->execute([$id, $userId]);
$gear = $st->fetch();

if (!$gear) {
    http_response_code(404);
    page_start('Gear not found', 'more');
    echo '<p class="card">That gear is not in your list.</p>';
    echo '<p><a class="button secondary" href="' . e(url('gear/')) . '">Back to My Gear</a></p>';
    page_end();
    exit;
}

$name = $gear['Brand'] . ' ' . $gear['Model'];
$error = null;
$retiredDate = date('Y-m-d');

if (is_post() && $gear['RetiredDate'] === null) {
    csrf_check();
    $retiredDate = post('retired_date');

    if (!is_valid_date($retiredDate)) {
        $error = 'Enter the date you retired it.';
    } elseif ($retiredDate > date('Y-m-d')) {
        $error = 'The retired date cannot be in the future.';
    } else {
        try {
            // Query 15. "RetiredDate IS NULL" so an already-retired copy keeps
            // its first date if two tabs submit at once.
            $st = db()->prepare(
                'UPDATE USER_GEAR SET RetiredDate = ?
                 WHERE UserGearID = ? AND UserID = ? AND RetiredDate IS NULL'
            );
            $st->execute([$retiredDate, $id, $userId]);
            flash('success', 'Retired ' . $name . '.');
            redirect('gear/');
        } catch (PDOException $e) {
            $error = strpos((string) ($e->errorInfo[2] ?? ''), 'chk_user_gear_retireddate') !== false
                ? 'The retired date cannot be before the purchase date (' . $gear['PurchaseDate'] . ').'
                : db_error_message($e);
        }
    }
}

page_start($name, 'more');
form_error($error);
?>
<section class="card">
    <p class="muted"><?= e($gear['GearType']) ?></p>
    <dl class="facts">
        <dt>Bought</dt><dd><?= e($gear['PurchaseDate']) ?></dd>
        <dt>Status</dt><dd><?= $gear['RetiredDate'] === null ? 'In use' : 'Retired ' . e($gear['RetiredDate']) ?></dd>
    </dl>
</section>

<?php if ($gear['RetiredDate'] === null): ?>
<form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <h2>Retire</h2>
    <p class="muted">Retired gear stays in your list, marked retired.</p>
    <label>Retired on
        <input name="retired_date" type="date" value="<?= e($retiredDate) ?>"
               min="<?= e($gear['PurchaseDate']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
    </label>
    <button type="submit">Retire</button>
</form>
<?php endif; ?>

<form method="post" action="<?= e(url('gear/remove.php')) ?>" class="card"
      data-confirm="Remove <?= e($name) ?> from your gear? Only do this for a copy you added by mistake. This cannot be undone.">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <h2>Remove</h2>
    <p class="muted">Added this by mistake? Remove deletes it completely. To stop using gear you really owned, retire it instead.</p>
    <button type="submit" class="danger">Remove</button>
</form>

<p><a class="button secondary" href="<?= e(url('gear/')) ?>">Back to My Gear</a></p>
<?php page_end(); ?>
