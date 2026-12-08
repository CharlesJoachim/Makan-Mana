<?php
/*
 * session/api/ready.php  (POST) - Module C1 (Siaw): UPDATE my lobby status.
 * -------------------------------------------------------------------------
 * Fields:  csrf_token, id (session id), ready = 1 ("I'm ready") or 0 ("Not ready"),
 *          ajax = 1 when called by assets/js/lobby.js (then we answer in JSON).
 *
 * When the LAST participant becomes ready, the session moves from 'lobby'
 * to 'swiping' - from then on "Continue" opens session/swipe.php?id= and the
 * filters/ready status can no longer change.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

$isAjax = post('ajax') === '1';

/** Answer with JSON (AJAX) or a flash message + back to the lobby (normal form). */
function ready_reply(bool $isAjax, $sessionId, bool $ok, string $message, int $status = 200): void
{
    if ($isAjax) {
        json_response(['ok' => $ok, 'message' => $message], $status);
    }
    flash($ok ? 'success' : 'error', $message);
    redirect($sessionId ? 'session/lobby.php?id=' . (int) $sessionId : 'session/index.php');
}

if (!is_logged_in()) {
    if ($isAjax) {
        json_response(['ok' => false, 'message' => 'Please log in again.'], 401);
    }
    require_login(); // sends the browser to the login page
}
if (!is_post()) {
    json_response(['ok' => false, 'message' => 'POST only.'], 405);
}
verify_csrf();

$me = current_user_id();
$id = filter_var(post('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$ready = post('ready');
if ($id === false || !in_array($ready, ['0', '1'], true)) {
    ready_reply($isAjax, $id ?: null, false, 'Invalid request.', 422);
}

// I must be a participant of a session that is still in the lobby.
$stmt = db()->prepare(
    'SELECT s.status
     FROM swipe_sessions s
     JOIN session_participants p ON p.session_id = s.session_id AND p.user_id = ?
     WHERE s.session_id = ?'
);
$stmt->execute([$me, $id]);
$sessionStatus = $stmt->fetchColumn();

if ($sessionStatus === false) {
    ready_reply($isAjax, null, false, 'You are not part of this session.', 403);
}
if ($sessionStatus !== 'lobby') {
    ready_reply($isAjax, $id, false, 'This session has already started.', 409);
}

// Update my row: ready (with the time) or back to choosing.
// The sub-query re-checks the lobby status, in case it changed a moment ago.
if ($ready === '1') {
    $sql = "UPDATE session_participants SET status = 'ready', ready_at = now()
            WHERE session_id = ? AND user_id = ?
              AND (SELECT status FROM swipe_sessions WHERE session_id = ?) = 'lobby'";
} else {
    $sql = "UPDATE session_participants SET status = 'choosing', ready_at = NULL
            WHERE session_id = ? AND user_id = ?
              AND (SELECT status FROM swipe_sessions WHERE session_id = ?) = 'lobby'";
}
db()->prepare($sql)->execute([$id, $me, $id]);

// Everyone ready? Then start swiping. One single UPDATE, so even if two
// people press "I'm ready" at the same moment it only happens once.
db()->prepare(
    "UPDATE swipe_sessions SET status = 'swiping'
     WHERE session_id = ? AND status = 'lobby'
       AND NOT EXISTS (SELECT 1 FROM session_participants
                       WHERE session_id = ? AND status = 'choosing')"
)->execute([$id, $id]);

ready_reply($isAjax, $id, true, $ready === '1' ? "You're ready!" : 'OK, take your time.');
