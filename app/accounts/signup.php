<?php
// Sign up -- Owner: Alex. Queries 2-3 in db/queries/alex.sql.
// Every field is required except Phone (rule 1). Weight, height and wingspan
// are added later in Edit profile. Username and Email are unique (rule 2);
// the error does not say which one was taken, so accounts cannot be guessed.
// DOB in the future is refused by the trg_user_dob_ins trigger (alex.sql).
require_once __DIR__ . '/../includes/bootstrap.php';
require_guest();

$error = null;
$f = [
    'username' => '', 'first_name' => '', 'last_name' => '',
    'email' => '', 'dob' => '', 'phone' => '',
];

if (is_post()) {
    csrf_check();
    foreach ($f as $key => $_) {
        $f[$key] = post($key);
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if ($f['username'] === '' || $f['first_name'] === '' || $f['last_name'] === ''
        || $f['email'] === '' || $f['dob'] === '' || $password === '') {
        $error = 'Fill in every field except phone.';
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $f['username'])) {
        $error = 'Username: 3–50 letters, numbers, dots or underscores.';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 100) {
        $error = 'Enter a valid email address.';
    } elseif (!is_valid_date($f['dob'])) {
        $error = 'Enter your date of birth.';
    } elseif (strlen($password) < 8) {
        $error = 'Password: at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } elseif (strlen($f['phone']) > 20) {
        $error = 'Phone: at most 20 characters.';
    } else {
        // Query 2: is the username or email taken? One generic answer.
        $st = db()->prepare('SELECT COUNT(*) FROM `USER` WHERE Username = ? OR Email = ?');
        $st->execute([$f['username'], $f['email']]);
        if ((int) $st->fetchColumn() > 0) {
            $error = 'That username or email is already in use.';
        } else {
            try {
                // Query 3. UserID comes from AUTO_INCREMENT.
                $st = db()->prepare(
                    'INSERT INTO `USER`
                        (Username, FirstName, LastName, Email, PasswordHash, DOB, Phone)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $st->execute([
                    $f['username'], $f['first_name'], $f['last_name'], $f['email'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $f['dob'], null_if_blank($f['phone']),
                ]);
                log_in((int) db()->lastInsertId());
                flash('success', 'Welcome to Climb Logger, ' . $f['first_name'] . '!');
                redirect('home/');
            } catch (PDOException $e) {
                // Two people grabbing the same username at the same moment
                // land here (1062), as does the DOB trigger (45000).
                $error = ((int) ($e->errorInfo[1] ?? 0)) === 1062
                    ? 'That username or email is already in use.'
                    : db_error_message($e);
            }
        }
    }
}

page_start('Sign up');
form_error($error);
?>
<form method="post" class="card">
    <?= csrf_field() ?>
    <label>Username
        <input name="username" value="<?= e($f['username']) ?>" maxlength="50" autocomplete="username" required>
    </label>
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
    <label>Date of birth
        <input name="dob" type="date" value="<?= e($f['dob']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
    </label>
    <label>Phone <span class="muted">(optional)</span>
        <input name="phone" type="tel" value="<?= e($f['phone']) ?>" maxlength="20" autocomplete="tel">
    </label>
    <label>Password <span class="muted">(at least 8 characters)</span>
        <input name="password" type="password" minlength="8" autocomplete="new-password" required>
    </label>
    <label>Confirm password
        <input name="password_confirm" type="password" minlength="8" autocomplete="new-password" required>
    </label>
    <button type="submit">Create account</button>
</form>

<p class="center">Already have an account? <a href="<?= e(url('accounts/login.php')) ?>">Log in</a></p>
<?php page_end(); ?>
