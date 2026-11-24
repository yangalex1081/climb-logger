<?php
// My Gear -- Owner: Alex. Query 8 in db/queries/alex.sql.
// In-use gear first, then retired (retired gear stays in the list). Two
// copies of one product show as two rows (rule 19). Add / retire / remove
// land by Nov 25.
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();

$st = db()->prepare(
    'SELECT ug.UserGearID, g.GearType, g.Brand, g.Model,
            ug.PurchaseDate, ug.RetiredDate
     FROM USER_GEAR AS ug
     JOIN GEAR AS g ON ug.GearID = g.GearID
     WHERE ug.UserID = ?
     ORDER BY ug.RetiredDate IS NOT NULL, ug.PurchaseDate DESC'
);
$st->execute([$userId]);
$gear = $st->fetchAll();

page_start('My Gear', 'more');
?>
<ul class="list">
<?php foreach ($gear as $g): ?>
    <li><span class="item">
        <strong><?= e($g['Brand'] . ' ' . $g['Model']) ?></strong>
        <span class="muted">· <?= e($g['GearType']) ?></span><br>
        <span class="muted">
            Bought <?= e($g['PurchaseDate']) ?>
            <?= $g['RetiredDate'] === null ? '· in use' : '· retired ' . e($g['RetiredDate']) ?>
        </span>
    </span></li>
<?php endforeach; ?>
<?php if (!$gear): ?>
    <li><span class="item muted">No gear yet.</span></li>
<?php endif; ?>
</ul>
<?php page_end(); ?>
