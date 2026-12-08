<?php
/*
 * session/cancel.php  (POST only) - Module C1 (Siaw): DELETE a session.
 * ---------------------------------------------------------------------
 * We do a "soft delete": status becomes 'cancelled' instead of removing the
 * row, so the group's history (and any swipes) is kept.
 *
 * Form:  <form method="post" action="session/cancel.php">
 *            csrf_field() + <input type="hidden" name="id" value="...">
 * Only the creator (or the group owner) can cancel, and only a session that
 * has not finished yet (lobby or swiping).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

// Only accept form submissions - a plain link must never cancel anything.
if (!is_post()) {
    http_response_code(405);
    exit('Please use the Cancel button.');
}
verify_csrf();

$me = current_user_id();
$id = filter_var(post('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    flash('error', 'That session does not exist.');
    redirect('session/index.php');
}

$stmt = db()->prepare(
    'SELECT s.session_id, s.status, s.created_by, g.owner_id
     FROM swipe_sessions s
     JOIN friend_groups g ON g.group_id = s.group_id
     WHERE s.session_id = ?'
);
$stmt->execute([$id]);
$session = $stmt->fetch();

if (!$session || ((int) $session['created_by'] !== $me && (int) $session['owner_id'] !== $me)) {
    flash('error', 'Only the person who created this session can cancel it.');
    redirect('session/index.php');
}

// The status check is inside the UPDATE so a session that just matched is not cancelled.
$stmt = db()->prepare(
    "UPDATE swipe_sessions SET status = 'cancelled'
     WHERE session_id = ? AND status IN ('lobby', 'swiping')"
);
$stmt->execute([$id]);

if ($stmt->rowCount() === 1) {
    flash('success', 'Session cancelled.');
} else {
    flash('error', 'This session is already finished, so it cannot be cancelled.');
}
redirect('session/index.php');
