<?php
// Log in -- Owner: Alex. Query 1 in db/queries/alex.sql.
// Username OR email + password. The error never says which part was wrong.
require_once __DIR__ . '/../includes/bootstrap.php';
require_guest();

$error = null;
$login = '';
$next = safe_next((string) ($_GET['next'] ?? ''));

if (is_post()) {
    csrf_check();
    $login = post('login');
    $password = (string) ($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Enter your username or email, and your password.';
    } else {
        $st = db()->prepare(
            'SELECT UserID, PasswordHash FROM `USER`
             WHERE Username = ? OR Email = ?
             LIMIT 1'
        );
        $st->execute([$login, $login]);
        $user = $st->fetch();

        // password_verify compares against the bcrypt hash; the plain
        // password is never stored or sent to the database.
        if ($user && password_verify($password, $user['PasswordHash'])) {
            log_in((int) $user['UserID']);
            redirect($next ?? 'home/');
        }
        $error = 'That username/email and password do not match.';
    }
}

page_start('Log in');
?>
<?php if (isset($_GET['logged_out'])): ?>
    <p class="flash flash-success">You are logged out.</p>
<?php endif; ?>
<?php form_error($error); ?>

<form method="post" class="card">
    <?= csrf_field() ?>
    <label>Username or email
        <input name="login" value="<?= e($login) ?>" autocomplete="username" required autofocus>
    </label>
    <label>Password
        <input name="password" type="password" autocomplete="current-password" required>
    </label>
    <button type="submit">Log in</button>
</form>

<p class="center">New here? <a href="<?= e(url('accounts/signup.php')) ?>">Create an account</a></p>
<?php page_end(); ?>
