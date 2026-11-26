<?php
require_once __DIR__ . '/_common.php';
$editing = $editing ?? false;
$id = $editing ? loc_id($_GET['id'] ?? null) : null;
$fields = ['Name' => 100, 'LocationType' => 20, 'Street' => 150, 'City' => 100,
    'State' => 100, 'Country' => 100, 'Phone' => 30, 'Email' => 254];
$values = $editing ? loc_record('SELECT * FROM LOCATION WHERE LocationID = ?', [$id]) : array_fill_keys(array_keys($fields), '');
if (!$editing) $values['LocationType'] = 'gym';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    loc_check_csrf();
    foreach ($fields as $field => $max) $values[$field] = loc_value($_POST, $field);
    try {
        if ($values['Name'] === '') throw new InvalidArgumentException('Enter a location name.');
        foreach ($fields as $field => $max) {
            if (mb_strlen($values[$field]) > $max) throw new InvalidArgumentException($field . ' is too long.');
        }
        if ($values['Email'] !== '' && !filter_var($values['Email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        $parameters = [];
        foreach ($fields as $field => $max) $parameters[] = $values[$field] === '' ? null : $values[$field];
        if ($editing) {
            $parameters[] = $id;
            loc_query('UPDATE LOCATION SET Name=?, LocationType=?, Street=?, City=?, State=?, Country=?, Phone=?, Email=? WHERE LocationID=?', $parameters);
        } else {
            loc_query('INSERT INTO LOCATION (Name, LocationType, Street, City, State, Country, Phone, Email) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', $parameters);
            $id = (int) $pdo->lastInsertId();
        }
        header('Location: detail.php?id=' . $id . '&saved=1');
        exit;
    } catch (PDOException $e) {
        $error = loc_database_error($e);
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }
}
$back = $editing ? 'detail.php?id=' . $id : 'index.php';
loc_start($editing ? 'Edit location' : 'Add location');
loc_error($error);
?>
<a href="<?= loc_h($back) ?>">Back</a>
<form method="post">
<?= loc_csrf() ?>
<?php
loc_input('Name', 'Name', $values['Name'], 'text', true, 100);
loc_select('LocationType', 'Type', ['gym' => 'Gym', 'outdoor crag' => 'Outdoor crag'], $values['LocationType']);
foreach (['Street', 'City', 'State', 'Country', 'Phone', 'Email'] as $field) {
    loc_input($field, $field, $values[$field], $field === 'Email' ? 'email' : 'text', false, $fields[$field]);
}
?>
<button>Save location</button> <a href="<?= loc_h($back) ?>">Cancel</a>
</form>
<?php loc_end(); ?>
