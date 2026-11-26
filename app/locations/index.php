<?php
require_once __DIR__ . '/_common.php';
$search = loc_value($_GET, 'search');
$type = loc_value($_GET, 'type');
$rows = loc_query('SELECT LocationID, Name, LocationType, City FROM LOCATION
    WHERE Name LIKE ? AND (? = \'\' OR LocationType = ?) ORDER BY Name',
    ['%' . $search . '%', $type, $type])->fetchAll(PDO::FETCH_ASSOC);
loc_start('Locations');
if (loc_value($_GET, 'deleted') === '1') echo '<p class="success">Location deleted.</p>';
?>
<form method="get">
<?php
loc_input('search', 'Search location name', $search, 'search', false, 100);
loc_select('type', 'Location type', ['' => 'All types', 'gym' => 'Gym', 'outdoor crag' => 'Outdoor crag'], $type);
?>
<button>Search and filter</button> <a href="index.php">Clear filters</a>
</form>
<a class="action" href="add.php">Add location</a>
<?php if (!$rows): ?><p>No locations found.</p><?php endif; ?>
<?php foreach ($rows as $row): ?>
<a class="record" href="detail.php?id=<?= (int) $row['LocationID'] ?>">
    <strong><?= loc_h($row['Name']) ?></strong>
    <small><?= loc_h($row['LocationType']) ?> · <?= loc_h($row['City']) ?></small>
</a>
<?php endforeach; loc_end(); ?>
