<?php
// Delete Session -- Owner: Chenyue. POST only, from Session Detail.
//
// Deleting a session also deletes its attempts, through ON DELETE CASCADE on
// fk_attempt_session. This is also the only way to remove a session's last
// attempt (rule 6).
require_once __DIR__ . '/_lib.php';
$userId = require_login();

if (!is_post()) {
    redirect('sessions/');
}
csrf_check();

$session = load_session($userId, int_param($_POST['id'] ?? null)); // 404 unless it is this climber's

try {
    $st = db()->prepare('DELETE FROM `SESSION` WHERE SessionID = ? AND UserID = ?');
    $st->execute([$session['SessionID'], $userId]);
    flash('success', 'Session on ' . nice_date($session['SessionDate']) . ' at ' . $session['LocationName'] . ' deleted.');
    redirect('sessions/');
} catch (PDOException $e) {
    flash('error', db_error_message($e));
    redirect('sessions/detail.php?id=' . (int) $session['SessionID']);
}
