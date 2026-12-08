<?php
/*
 * session/api/end_voting.php  (POST) - Module C (Siaw): leader ends voting early.
 * -------------------------------------------------------------------------------
 * Fields: csrf_token, id (session id).
 *
 * Only the session leader (creator or group owner) may do this, and only while
 * the group is swiping. Useful when someone leaves halfway and everyone else
 * would be stuck waiting. Votes cast so far are counted the normal way:
 * most votes wins, a tie goes to Spin the Wheel. Every phone sees the result
 * on its next status check (assets/js/swipe.js polls every 2 seconds).
 */
define('DECK_LIBRARY_ONLY', true);
require __DIR__ . '/deck.php';   // bootstrap + find_member_session(), count_votes_and_finish()

require_login();
if (!is_post()) {
    redirect('session/index.php');
}
verify_csrf();

$me = current_user_id();
$sessionId = session_id_from(post('id'));
$session = $sessionId ? find_member_session($sessionId, $me) : null;
if ($session === null) {
    flash('error', 'That swipe session was not found, or you are not part of it.');
    redirect('session/index.php');
}
if (!is_session_leader($session, $me)) {
    flash('error', 'Only the session leader can end voting.');
    redirect('session/swipe.php?id=' . $sessionId);
}

if ($session['status'] === 'swiping') {
    // Everyone counts as finished, then the votes are counted.
    $stmt = db()->prepare("UPDATE session_participants SET status = 'done' WHERE session_id = ?");
    $stmt->execute([$sessionId]);
    count_votes_and_finish($sessionId);
}

redirect('session/match.php?id=' . $sessionId);
