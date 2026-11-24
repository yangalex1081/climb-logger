<?php
// PLACEHOLDER from the app skeleton -- Owner: Peijie. Replace this page
// with the Locations list (search by name + filter by type), then add
// detail.php and add.php. This is the "Problems" tab.
//
// Locations and problems are shared by every climber, so these queries are
// NOT limited to $userId -- but the page still requires a login.
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

// Example query: every location, alphabetical.
$locations = db()->query(
    'SELECT LocationID, Name, LocationType, City FROM LOCATION ORDER BY Name'
)->fetchAll();

page_start('Locations', 'problems');
?>
<p class="muted">Placeholder — Peijie's Locations list goes here.</p>
<ul class="list">
<?php foreach ($locations as $l): ?>
    <li><span class="item"><?= e($l['Name']) ?> · <?= e($l['LocationType']) ?> · <?= e($l['City']) ?></span></li>
<?php endforeach; ?>
</ul>
<?php page_end(); ?>
