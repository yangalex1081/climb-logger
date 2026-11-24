<?php
// More tab -- Owner: Alex. Profile, My Gear, Progress trends, Log out.
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$user = current_user();

page_start('More', 'more');
?>
<p class="muted">Logged in as <strong><?= e($user['Username']) ?></strong></p>

<ul class="list">
    <li><a href="<?= e(url('accounts/profile.php')) ?>">Profile</a></li>
    <li><a href="<?= e(url('gear/')) ?>">My Gear</a></li>
    <li><a href="<?= e(url('home/trends.php')) ?>">Progress trends</a></li>
</ul>

<form method="post" action="<?= e(url('accounts/logout.php')) ?>">
    <?= csrf_field() ?>
    <button type="submit" class="secondary">Log out</button>
</form>
<?php page_end(); ?>
