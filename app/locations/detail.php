<?php
require_once __DIR__ . '/_common.php';
$id = loc_id($_GET['id'] ?? null);
$location = loc_record('SELECT * FROM LOCATION WHERE LocationID = ?', [$id]);
$style = loc_value($_GET, 'style');
$grade = loc_value($_GET, 'grade');
$tag = loc_value($_GET, 'tag');
$availability = loc_value($_GET, 'availability', 'current');
$search = loc_value($_GET, 'search');
$problems = loc_query('SELECT p.*, g.VScale, g.YDS, g.FrenchGrade
    FROM PROBLEM p JOIN GRADE g ON p.GradeID = g.GradeID
    WHERE p.LocationID = ? AND p.Name LIKE ?
      AND (? = \'\' OR p.Style = ?) AND (? = \'\' OR p.GradeID = ?)
      AND (? = \'all\' OR p.RemovedDate IS NULL)
      AND (? = \'\' OR EXISTS (SELECT 1 FROM PROBLEM_TAG pt WHERE pt.ProblemID = p.ProblemID AND pt.TagID = ?))
    ORDER BY p.Name', [$id, '%' . $search . '%', $style, $style, $grade, $grade, $availability, $tag, $tag])->fetchAll(PDO::FETCH_ASSOC);
$grades = ['' => 'All grades'];
foreach (loc_query('SELECT * FROM GRADE ORDER BY GradeID')->fetchAll(PDO::FETCH_ASSOC) as $row) $grades[$row['GradeID']] = loc_grade($row);
$tags = ['' => 'All tags'];
foreach (loc_query('SELECT * FROM TAG ORDER BY TagName')->fetchAll(PDO::FETCH_ASSOC) as $row) $tags[$row['TagID']] = $row['TagName'];
loc_start($location['Name']);
?>
<a href="index.php">Back to locations</a>
<?php if (loc_value($_GET, 'saved') === '1'): ?><p class="success">Location saved.</p><?php endif; ?>
<?php if (loc_value($_GET, 'problem_deleted') === '1'): ?><p class="success">Problem deleted.</p><?php endif; ?>
<dl>
<dt>Type</dt><dd><?= loc_h($location['LocationType']) ?></dd>
<dt>Address</dt><dd><?= loc_h(implode(', ', array_filter([$location['Street'], $location['City'], $location['State'], $location['Country']]))) ?></dd>
<dt>Phone</dt><dd><?= loc_h($location['Phone'] ?: 'Not set') ?></dd>
<dt>Email</dt><dd><?= loc_h($location['Email'] ?: 'Not set') ?></dd>
</dl>
<a class="action" href="edit.php?id=<?= $id ?>">Edit location</a>
<a class="action danger" href="delete.php?id=<?= $id ?>">Delete location</a>
<h2>Problems</h2>
<form method="get">
<input type="hidden" name="id" value="<?= $id ?>">
<?php
loc_input('search', 'Search problem name', $search, 'search', false, 100);
loc_select('style', 'Style', ['' => 'All styles', 'boulder' => 'Boulder', 'sport' => 'Sport', 'trad' => 'Trad'], $style);
loc_select('grade', 'Grade', $grades, $grade);
loc_select('tag', 'Tag', $tags, $tag);
loc_select('availability', 'Show', ['current' => 'Current problems', 'all' => 'All, including removed'], $availability);
?>
<button>Apply filters</button> <a href="detail.php?id=<?= $id ?>">Clear filters</a>
</form>
<a class="action" href="../problems/add.php?location_id=<?= $id ?>">Add problem</a>
<?php if (!$problems): ?><p>No problems found.</p><?php endif; ?>
<?php foreach ($problems as $problem): ?>
<a class="record" href="../problems/detail.php?id=<?= (int) $problem['ProblemID'] ?>">
    <strong><?= loc_h($problem['Name']) ?></strong>
    <small><?= loc_h($problem['Style']) ?> · <?= loc_h(loc_grade($problem)) ?> · <?= loc_h($problem['Colour']) ?><?= $problem['RemovedDate'] ? ' · Removed' : '' ?></small>
</a>
<?php endforeach; loc_end(); ?>
