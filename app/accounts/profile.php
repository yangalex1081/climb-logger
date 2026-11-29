<?php
// Profile -- Owner: Alex. Queries 4-5 in db/queries/alex.sql.
// Age is worked out from DOB, never stored. Editing is accounts/profile_edit.php.
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();

$st = db()->prepare(
    'SELECT Username, FirstName, LastName, Email, Phone, DOB,
            TIMESTAMPDIFF(YEAR, DOB, CURDATE()) AS Age,
            `Weight`, Height, Wingspan,
            Wingspan - Height AS ApeIndex
     FROM `USER`
     WHERE UserID = ?'
);
$st->execute([$userId]);
$u = $st->fetch();

$st = db()->prepare(
    'SELECT COUNT(*) AS GearOwned,
            COALESCE(SUM(RetiredDate IS NULL), 0) AS GearInUse
     FROM USER_GEAR
     WHERE UserID = ?'
);
$st->execute([$userId]);
$gear = $st->fetch();

/** Show a missing value as a dash instead of a blank. */
function shown($value, string $unit = ''): string
{
    return $value === null ? '—' : e($value) . $unit;
}

page_start('Profile', 'more');
?>
<section class="card">
    <h2><?= e($u['FirstName'] . ' ' . $u['LastName']) ?></h2>
    <p class="muted">@<?= e($u['Username']) ?></p>
    <dl class="facts">
        <dt>Email</dt><dd><?= e($u['Email']) ?></dd>
        <dt>Phone</dt><dd><?= shown($u['Phone']) ?></dd>
        <dt>Date of birth</dt><dd><?= e($u['DOB']) ?> (age <?= e($u['Age']) ?>)</dd>
        <dt>Weight</dt><dd><?= shown($u['Weight'], ' kg') ?></dd>
        <dt>Height</dt><dd><?= shown($u['Height'], ' cm') ?></dd>
        <dt>Wingspan</dt><dd><?= shown($u['Wingspan'], ' cm') ?></dd>
        <dt>Ape index</dt><dd><?= $u['ApeIndex'] === null ? '—' : sprintf('%+d cm', (int) $u['ApeIndex']) ?></dd>
    </dl>
    <p><a class="button secondary" href="<?= e(url('accounts/profile_edit.php')) ?>">Edit profile</a></p>
</section>

<section class="card">
    <h2>Gear</h2>
    <p><?= e($gear['GearInUse']) ?> in use · <?= e($gear['GearOwned']) ?> owned in total</p>
    <a class="button secondary" href="<?= e(url('gear/')) ?>">My Gear</a>
</section>
<?php page_end(); ?>
