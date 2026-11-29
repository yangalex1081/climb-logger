<?php
// Add gear -- Owner: Alex. Queries 11-14 in db/queries/alex.sql.
// The climber's Add. GEAR is the shared product catalog and USER_GEAR is one
// owned copy, so saving is two steps in one transaction:
//   1. find the product (type + brand + model) in GEAR, or add it (query 12-13)
//   2. add the climber's copy to USER_GEAR, RetiredDate NULL = in use (14)
// Buying the same product again simply adds a second copy (rule 19).
// A future purchase date is refused by the trg_user_gear_purchase_ins
// trigger (db/advanced/alex.sql); its message is shown on the form. The date
// field has no max= on purpose, so the database is the one that says no.
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();

// Query 11: type suggestions for the form (the climber may type a new one).
$types = db()->query('SELECT DISTINCT GearType FROM GEAR ORDER BY GearType')->fetchAll(PDO::FETCH_COLUMN);

$error = null;
$f = ['type' => '', 'brand' => '', 'model' => '', 'cost' => '', 'purchase_date' => date('Y-m-d')];

if (is_post()) {
    csrf_check();
    foreach ($f as $key => $_) {
        $f[$key] = post($key);
    }
    $f['type'] = strtolower($f['type']);

    if ($f['type'] === '' || $f['brand'] === '' || $f['model'] === '' || $f['purchase_date'] === '') {
        $error = 'Type, brand, model and purchase date are required.';
    } elseif (strlen($f['type']) > 30 || strlen($f['brand']) > 50 || strlen($f['model']) > 50) {
        $error = 'Type: at most 30 characters. Brand and model: at most 50.';
    } elseif ($f['cost'] !== '' && !preg_match('/^\d{1,4}(\.\d{1,2})?$/', $f['cost'])) {
        $error = 'Cost: a price from 0 to 9999.99, for example 189.95.';
    } elseif (!is_valid_date($f['purchase_date'])) {
        $error = 'Enter the purchase date.';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Query 12: is this product already in the catalog?
            // Matching ignores case (utf8mb4_general_ci), so "scarpa drago"
            // finds "Scarpa Drago"; the catalog's spelling is kept.
            $st = $pdo->prepare('SELECT GearID, Brand, Model FROM GEAR WHERE GearType = ? AND Brand = ? AND Model = ? LIMIT 1');
            $st->execute([$f['type'], $f['brand'], $f['model']]);
            $product = $st->fetch();

            if ($product) {
                $gearId = (int) $product['GearID'];
                $f['brand'] = $product['Brand'];
                $f['model'] = $product['Model'];
            } else {
                // Query 13: a new product. GearID comes from AUTO_INCREMENT.
                $st = $pdo->prepare('INSERT INTO GEAR (GearType, Brand, Model, Cost) VALUES (?, ?, ?, ?)');
                $st->execute([$f['type'], $f['brand'], $f['model'], null_if_blank($f['cost'])]);
                $gearId = (int) $pdo->lastInsertId();
            }

            // Query 14: the climber's own copy. The purchase-date trigger
            // fires here; if it does, the rollBack below also undoes step 1.
            $st = $pdo->prepare(
                'INSERT INTO USER_GEAR (UserID, GearID, PurchaseDate, RetiredDate) VALUES (?, ?, ?, NULL)'
            );
            $st->execute([$userId, $gearId, $f['purchase_date']]);

            $pdo->commit();
            flash('success', 'Added ' . $f['brand'] . ' ' . $f['model'] . '.');
            redirect('gear/');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = db_error_message($e);
        }
    }
}

page_start('Add gear', 'more');
form_error($error);
?>
<form method="post" class="card">
    <?= csrf_field() ?>
    <label>Type <span class="muted">(shoes, harness, chalk bag…)</span>
        <input name="type" list="gear-types" value="<?= e($f['type']) ?>" maxlength="30" required>
        <datalist id="gear-types">
        <?php foreach ($types as $t): ?>
            <option value="<?= e($t) ?>">
        <?php endforeach; ?>
        </datalist>
    </label>
    <div class="row">
        <label>Brand
            <input name="brand" value="<?= e($f['brand']) ?>" maxlength="50" required>
        </label>
        <label>Model
            <input name="model" value="<?= e($f['model']) ?>" maxlength="50" required>
        </label>
    </div>
    <label>Cost <span class="muted">(optional; only saved for a product new to the catalog)</span>
        <input name="cost" type="number" inputmode="decimal" step="0.01" min="0" max="9999.99" value="<?= e($f['cost']) ?>">
    </label>
    <label>Purchase date
        <input name="purchase_date" type="date" value="<?= e($f['purchase_date']) ?>" required>
    </label>
    <button type="submit">Add gear</button>
    <a class="button secondary" href="<?= e(url('gear/')) ?>">Cancel</a>
</form>
<?php page_end(); ?>
