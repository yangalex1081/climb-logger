<?php
// PLACEHOLDER from the app skeleton -- Owner: Peijie. Replace this page
// with Problem Detail, then add add.php and edit.php.
// Other areas link here as problems/detail.php?id=<ProblemID>.
//
// Shows how to read an ID from the URL safely: cast it to int, look it up
// with a prepared statement, and answer 404 when it does not exist.
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$st = db()->prepare(
    'SELECT p.Name, p.Style, p.Colour, l.Name AS LocationName,
            COALESCE(g.VScale, g.YDS, g.FrenchGrade) AS Grade
     FROM PROBLEM AS p
     JOIN LOCATION AS l ON l.LocationID = p.LocationID
     JOIN GRADE AS g ON g.GradeID = p.GradeID
     WHERE p.ProblemID = ?'
);
$st->execute([$id]);
$problem = $st->fetch();

if (!$problem) {
    http_response_code(404);
    page_start('Problem not found', 'problems');
    echo '<p class="card">That problem does not exist.</p>';
    page_end();
    exit;
}

page_start($problem['Name'], 'problems');
?>
<section class="card">
    <p><?= e($problem['Grade']) ?> · <?= e($problem['Style']) ?> · <?= e($problem['Colour']) ?></p>
    <p class="muted">At <?= e($problem['LocationName']) ?>. Placeholder — Peijie's Problem Detail goes here.</p>
</section>
<?php page_end(); ?>
