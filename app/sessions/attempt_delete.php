<?php
// Delete Attempt -- Owner: Chenyue. POST only, from a button on Session Detail.
//
// Only the latest try on a problem can go (rule 9, no gaps), and never the
// last attempt left in a session (rule 6). Session Detail only shows the
// button where it is allowed, and trg_attempt_bd_keep_last refuses anything
// else in the database; its message comes back as a flash.
require_once __DIR__ . '/_lib.php';
$userId = require_login();

if (!is_post()) {
    redirect('sessions/');
}
csrf_check();

// A page left open in another tab may offer an attempt that is already gone:
// say so and go back to the session instead of showing a 404.
$sessionId = int_param($_POST['session'] ?? null);
$attemptId = int_param($_POST['id'] ?? null);
$check = db()->prepare(
    'SELECT 1 FROM ATTEMPT AS a JOIN `SESSION` AS s ON s.SessionID = a.SessionID
     WHERE a.AttemptID = ? AND s.UserID = ?'
);
$check->execute([$attemptId ?? 0, $userId]);
if (!$check->fetch() && $sessionId !== null) {
    load_session($userId, $sessionId); // 404 unless the session is this climber's
    flash('error', 'That attempt was already deleted, maybe in another tab.');
    redirect('sessions/detail.php?id=' . $sessionId);
}

$attempt = load_attempt($userId, $attemptId); // 404 unless it is this climber's

try {
    // The join on SESSION repeats the ownership check inside the DELETE itself.
    $st = db()->prepare(
        'DELETE a FROM ATTEMPT AS a
         JOIN `SESSION` AS s ON s.SessionID = a.SessionID
         WHERE a.AttemptID = ? AND s.UserID = ?'
    );
    $st->execute([$attempt['AttemptID'], $userId]);
    flash('success', 'Attempt ' . $attempt['AttemptNumber'] . ' on ' . $attempt['ProblemName'] . ' deleted.');
} catch (PDOException $e) {
    flash('error', db_error_message($e)); // e.g. "Rule 6: a session must keep at least one attempt; ..."
}
redirect('sessions/detail.php?id=' . (int) $attempt['SessionID']);
