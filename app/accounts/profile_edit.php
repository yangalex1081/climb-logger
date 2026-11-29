<?php
// Edit profile -- Owner: Alex. Queries 6-7 in db/queries/alex.sql.
// The climber's Update: name, email, phone and body stats (kg / cm).
// Username and DOB are shown on Profile but are not editable here (docs/ui.md).
// Email must stay unique (rule 2): checked first, and the UNIQUE key's 1062
// is caught too, for two people saving the same address at the same moment.
// Weight, height and wingspan must be positive -- checked here, and backed by
// the chk_user_weight / chk_user_height / chk_user_wingspan CHECKs.
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();

$st = db()->prepare(
    'SELECT FirstName, LastName, Email, Phone, `Weight`, Height, Wingspan
     FROM `USER`
     WHERE UserID = ?'
);
$st->execute([$userId]);
$u = $st->fetch();

$error = null;
$f = [
    'first_name' => $u['FirstName'],
    'last_name' => $u['LastName'],
    'email' => $u['Email'],
    'phone' => (string) $u['Phone'],
    'weight' => (string) $u['Weight'],
    'height' => (string) $u['Height'],
    'wingspan' => (string) $u['Wingspan'],
];

/** '' for blank, otherwise the number, or false when it is not a positive number. */
function positive_number(string $value, bool $integer)
{
    if ($value === '') {
        return '';
    }
    $pattern = $integer ? '/^\d{1,3}$/' : '/^\d{1,3}(\.\d)?$/';
    if (!preg_match($pattern, $value) || (float) $value <= 0) {
        return false;
    }
    return $value;
}

if (is_post()) {
    csrf_check();
    foreach ($f as $key => $_) {
        $f[$key] = post($key);
    }
    $weight = positive_number($f['weight'], false);
    $height = positive_number($f['height'], true);
    $wingspan = positive_number($f['wingspan'], true);

    if ($f['first_name'] === '' || $f['last_name'] === '' || $f['email'] === '') {
        $error = 'First name, last name and email are required.';
    } elseif (strlen($f['first_name']) > 50 || strlen($f['last_name']) > 50) {
        $error = 'Names: at most 50 characters.';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 100) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($f['phone']) > 20) {
        $error = 'Phone: at most 20 characters.';
    } elseif ($weight === false) {
        $error = 'Weight: a positive number of kg, with at most one decimal (for example 68.5).';
    } elseif ($height === false || $wingspan === false) {
        $error = 'Height and wingspan: a positive whole number of cm.';
    } else {
        // Query 7: is the new email used by someone else?
        $st = db()->prepare('SELECT COUNT(*) FROM `USER` WHERE Email = ? AND UserID <> ?');
        $st->execute([$f['email'], $userId]);
        if ((int) $st->fetchColumn() > 0) {
            $error = 'That email is already in use.';
        } else {
            try {
                // Query 6, with email folded in. WHERE UserID = the logged-in
                // climber, so nobody can edit another account.
                $st = db()->prepare(
                    'UPDATE `USER`
                     SET FirstName = ?, LastName = ?, Email = ?, Phone = ?,
                         `Weight` = ?, Height = ?, Wingspan = ?
                     WHERE UserID = ?'
                );
                $st->execute([
                    $f['first_name'], $f['last_name'], $f['email'],
                    null_if_blank($f['phone']), null_if_blank($weight),
                    null_if_blank($height), null_if_blank($wingspan),
                    $userId,
                ]);
                flash('success', 'Profile saved.');
                redirect('accounts/profile.php');
            } catch (PDOException $e) {
                $error = ((int) ($e->errorInfo[1] ?? 0)) === 1062
                    ? 'That email is already in use.'
                    : db_error_message($e);
            }
        }
    }
}

page_start('Edit profile', 'more');
form_error($error);
?>
<form method="post" class="card">
    <?= csrf_field() ?>
    <div class="row">
        <label>First name
            <input name="first_name" value="<?= e($f['first_name']) ?>" maxlength="50" autocomplete="given-name" required>
        </label>
        <label>Last name
            <input name="last_name" value="<?= e($f['last_name']) ?>" maxlength="50" autocomplete="family-name" required>
        </label>
    </div>
    <label>Email
        <input name="email" type="email" value="<?= e($f['email']) ?>" maxlength="100" autocomplete="email" required>
    </label>
    <label>Phone <span class="muted">(optional)</span>
        <input name="phone" type="tel" value="<?= e($f['phone']) ?>" maxlength="20" autocomplete="tel">
    </label>
    <label>Weight <span class="muted">(kg, optional)</span>
        <input name="weight" type="number" inputmode="decimal" step="0.1" min="0.1" max="999.9" value="<?= e($f['weight']) ?>">
    </label>
    <div class="row">
        <label>Height <span class="muted">(cm)</span>
            <input name="height" type="number" inputmode="numeric" step="1" min="1" max="999" value="<?= e($f['height']) ?>">
        </label>
        <label>Wingspan <span class="muted">(cm)</span>
            <input name="wingspan" type="number" inputmode="numeric" step="1" min="1" max="999" value="<?= e($f['wingspan']) ?>">
        </label>
    </div>
    <p class="muted">Username and date of birth cannot be changed.</p>
    <button type="submit">Save</button>
    <a class="button secondary" href="<?= e(url('accounts/profile.php')) ?>">Cancel</a>
</form>
<?php page_end(); ?>
