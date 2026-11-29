<?php
// Remove gear -- Owner: Alex. Query 17 in db/queries/alex.sql.
// The Delete: removes one USER_GEAR copy entered by mistake. POST only, from
// the Remove button on gear/retire.php (which asks first, via data-confirm).
// The GEAR catalog row stays, since other climbers may own the same product.
// "AND UserID = ?" means a climber can only ever delete their own copy.
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();

if (!is_post()) {
    redirect('gear/');
}
csrf_check();

$st = db()->prepare('DELETE FROM USER_GEAR WHERE UserGearID = ? AND UserID = ?');
$st->execute([(int) post('id'), $userId]);

if ($st->rowCount() === 1) {
    flash('success', 'Gear removed.');
} else {
    flash('error', 'That gear is not in your list.');
}
redirect('gear/');
