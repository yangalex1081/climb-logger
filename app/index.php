<?php
// Climb Logger -- entry point: Home if logged in, otherwise Log in.
require_once __DIR__ . '/includes/bootstrap.php';

redirect(current_user_id() !== null ? 'home/' : 'accounts/login.php');
