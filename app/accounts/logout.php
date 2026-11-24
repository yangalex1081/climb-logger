<?php
// Log out -- Owner: Alex. POST only (the button on More), so a link on
// another site cannot log a climber out.
require_once __DIR__ . '/../includes/bootstrap.php';

if (!is_post()) {
    redirect('accounts/more.php');
}
csrf_check();
log_out();
redirect('accounts/login.php?logged_out=1');
