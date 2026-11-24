<?php
// PLACEHOLDER from the app skeleton -- Owner: Kushaal. Replace this page
// with Progress trends (reached from the More tab). Same pattern as
// home/index.php: bootstrap, require_login(), queries limited to $userId.
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();

page_start('Progress trends', 'more');
?>
<p class="card muted">Placeholder — Kushaal's Progress trends screen goes here.</p>
<?php page_end(); ?>
