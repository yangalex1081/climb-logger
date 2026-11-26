<?php
require_once __DIR__ . '/../locations/_common.php';
$editing = $editing ?? false;
$id = $editing ? loc_id($_GET['id'] ?? null) : null;
$values = $editing ? loc_record('SELECT * FROM PROBLEM WHERE ProblemID=?', [$id]) : [
    'LocationID' => loc_value($_GET, 'location_id'), 'GradeID' => '', 'Name' => '',
    'Style' => 'boulder', 'Colour' => '', 'SetDate' => '', 'RemovedDate' => ''
];
$originalLocation = $values['LocationID'];
$selectedTags = $editing ? loc_query('SELECT TagID FROM PROBLEM_TAG WHERE ProblemID=?', [$id])->fetchAll(PDO::FETCH_COLUMN) : [];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    loc_check_csrf();
    foreach (array_keys($values) as $field) {
        if ($field !== 'ProblemID') $values[$field] = loc_value($_POST, $field);
    }
    $selectedTags = isset($_POST['tags']) && is_array($_POST['tags']) ? $_POST['tags'] : [];
    try {
        if (isset($_POST['tags']) && !is_array($_POST['tags'])) throw new InvalidArgumentException('Choose tags from the list.');
        if ($values['Name'] === '' || mb_strlen($values['Name']) > 100) throw new InvalidArgumentException('Enter a problem name of at most 100 characters.');
        if (mb_strlen($values['Colour']) > 30) throw new InvalidArgumentException('Colour must be at most 30 characters.');
        $locationID = filter_var($values['LocationID'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $gradeID = filter_var($values['GradeID'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$locationID || !$gradeID) throw new InvalidArgumentException('Choose a location and grade.');
        $tagIDs = [];
        foreach ($selectedTags as $tag) {
            if (!is_scalar($tag)) throw new InvalidArgumentException('Choose tags from the list.');
            $tagID = filter_var($tag, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$tagID) throw new InvalidArgumentException('Choose tags from the list.');
            $tagIDs[] = $tagID;
        }
        $tagIDs = array_unique($tagIDs);
        $setDate = loc_date((string) $values['SetDate']);
        $removedDate = loc_date((string) $values['RemovedDate']);
        $pdo->beginTransaction();
        if ($editing) {
            $old = loc_query('SELECT LocationID FROM PROBLEM WHERE ProblemID=? FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
            if (!$old) throw new InvalidArgumentException('This problem was deleted.');
            $history = loc_query('SELECT COUNT(*) FROM ATTEMPT WHERE ProblemID=?', [$id])->fetchColumn();
            if ($history && (int) $old['LocationID'] !== $locationID) throw new InvalidArgumentException('A problem with attempts cannot move to another location.');
            if ($removedDate && loc_query('SELECT COUNT(*) FROM ATTEMPT a JOIN `SESSION` s ON a.SessionID=s.SessionID WHERE a.ProblemID=? AND s.SessionDate>?', [$id, $removedDate])->fetchColumn()) {
                throw new InvalidArgumentException('The removed date cannot be earlier than an existing attempt.');
            }
        }
        $grade = loc_query('SELECT * FROM GRADE WHERE GradeID=? LOCK IN SHARE MODE', [$gradeID])->fetch(PDO::FETCH_ASSOC);
        if ($grade && (($values['Style'] === 'boulder' && $grade['VScale'] === null)
            || (in_array($values['Style'], ['sport', 'trad'], true) && $grade['VScale'] !== null))) {
            throw new InvalidArgumentException('Choose a V-scale grade for boulder, or a route grade for sport/trad.');
        }
        $parameters = [$locationID, $gradeID, $values['Name'], $values['Style'], $values['Colour'] === '' ? null : $values['Colour'], $setDate, $removedDate];
        if ($editing) {
            $parameters[] = $id;
            loc_query('UPDATE PROBLEM SET LocationID=?, GradeID=?, Name=?, Style=?, Colour=?, SetDate=?, RemovedDate=? WHERE ProblemID=?', $parameters);
            loc_query('DELETE FROM PROBLEM_TAG WHERE ProblemID=?', [$id]);
        } else {
            loc_query('INSERT INTO PROBLEM (LocationID, GradeID, Name, Style, Colour, SetDate, RemovedDate) VALUES (?, ?, ?, ?, ?, ?, ?)', $parameters);
            $id = (int) $pdo->lastInsertId();
        }
        foreach ($tagIDs as $tagID) loc_query('INSERT INTO PROBLEM_TAG (ProblemID, TagID) VALUES (?, ?)', [$id, $tagID]);
        $pdo->commit();
        header('Location: detail.php?id=' . $id . '&saved=1');
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = loc_database_error($e);
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    }
}
$locations = ['' => 'Choose a location'];
foreach (loc_query('SELECT LocationID, Name FROM LOCATION ORDER BY Name')->fetchAll(PDO::FETCH_ASSOC) as $row) $locations[$row['LocationID']] = $row['Name'];
$grades = ['' => 'Choose a grade'];
foreach (loc_query('SELECT * FROM GRADE ORDER BY GradeID')->fetchAll(PDO::FETCH_ASSOC) as $row) $grades[$row['GradeID']] = loc_grade($row);
$tags = loc_query('SELECT * FROM TAG ORDER BY TagName')->fetchAll(PDO::FETCH_ASSOC);
$back = $editing ? 'detail.php?id=' . loc_id($_GET['id'] ?? null) : ($originalLocation ? '../locations/detail.php?id=' . (int) $originalLocation : '../locations/index.php');
loc_start($editing ? 'Edit problem' : 'Add problem');
loc_error($error);
?>
<a href="<?= loc_h($back) ?>">Back</a>
<form method="post">
<?= loc_csrf() ?>
<?php
loc_select('LocationID', 'Location', $locations, $values['LocationID']);
loc_input('Name', 'Problem name', $values['Name'], 'text', true, 100);
loc_select('Style', 'Style', ['boulder' => 'Boulder', 'sport' => 'Sport', 'trad' => 'Trad'], $values['Style']);
loc_select('GradeID', 'Grade', $grades, $values['GradeID']);
loc_input('Colour', 'Colour', $values['Colour'], 'text', false, 30);
loc_input('SetDate', 'Set date (optional)', $values['SetDate'], 'date');
loc_input('RemovedDate', 'Removed date (optional)', $values['RemovedDate'], 'date');
?>
<p class="muted">Boulder uses V-scale. Sport and trad use YDS / French grades.</p>
<fieldset><legend>Tags (optional)</legend>
<?php foreach ($tags as $tag): ?>
<label class="check"><input type="checkbox" name="tags[]" value="<?= (int) $tag['TagID'] ?>"<?= in_array((string) $tag['TagID'], array_map('strval', array_filter($selectedTags, 'is_scalar')), true) ? ' checked' : '' ?>> <?= loc_h($tag['TagName']) ?></label>
<?php endforeach; ?>
</fieldset>
<p><a href="tags.php">Manage shared tags</a> (save or cancel this form first).</p>
<button>Save problem</button> <a href="<?= loc_h($back) ?>">Cancel</a>
</form>
<?php loc_end(); ?>
