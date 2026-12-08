<?php
/*
 * session/api/swipe.php  (Module C - Siaw)
 * ----------------------------------------
 * POST (AJAX from assets/js/swipe.js) - save ONE swipe and run the match engine.
 *
 * POST fields:
 *   csrf_token  - from the page (checked by verify_csrf())
 *   session_id  - the swipe session
 *   spot_id     - the food spot card that was swiped
 *   direction   - 'left' (no) or 'right' (yes, I'd eat here)
 *
 * Match engine: after a RIGHT swipe we count the right swipes on that spot.
 * If it equals the number of participants, EVERYONE said yes -> it's a match:
 *     swipe_sessions.status = 'matched', matched_spot_id, matched_at
 *
 * Reply (JSON): { ok, matched, status, remaining, result_url }
 */
define('DECK_LIBRARY_ONLY', true);
require __DIR__ . '/deck.php';   // bootstrap + shared swipe/match functions

if (!is_logged_in()) {
    json_response(['ok' => false, 'error' => 'Please log in again.'], 401);
}
if (!is_post()) {
    json_response(['ok' => false, 'error' => 'Use POST.'], 405);
}
verify_csrf();

$userId = current_user_id();

// ---------- 1. Validate the input ----------
$sessionId = session_id_from(post('session_id'));
$spotId    = session_id_from(post('spot_id'));   // same "positive whole number" check
$direction = post('direction');

$errors = [];
validate_required($errors, 'direction', $direction, 'Direction');
validate_in($errors, 'direction', $direction, 'direction', ['left', 'right']);
if ($sessionId === 0) {
    $errors['session_id'] = 'Invalid session.';
}
if ($spotId === 0) {
    $errors['spot_id'] = 'Invalid food spot.';
}
if ($errors) {
    json_response(['ok' => false, 'error' => implode(' ', $errors)], 422);
}

// ---------- 2. Am I in this session, and is it still swiping? ----------
$session = find_member_session($sessionId, $userId);
if ($session === null) {
    json_response(['ok' => false, 'error' => 'Session not found or you are not in it.'], 404);
}
$resultUrl = url('session/match.php?id=' . $sessionId);
if ($session['status'] !== 'swiping') {
    // Somebody already matched / the deck ran out / it was cancelled.
    json_response([
        'ok'         => false,
        'error'      => 'This session is no longer swiping.',
        'status'     => $session['status'],
        'result_url' => $resultUrl,
    ], 409);
}

// ---------- 3. The card must be one of MY remaining cards ----------
// (stops swiping spots that fail the filters / dietary needs, or swiping twice)
$deckIds = array_map('intval', array_column(deck_spots($session, $userId), 'spot_id'));
if (!in_array($spotId, $deckIds, true)) {
    json_response(['ok' => false, 'error' => 'You already swiped this card (or it is not in your deck).'], 409);
}

// ---------- 4. Save the swipe ----------
// UNIQUE (session_id, user_id, spot_id) = one swipe per person per card.
// ON CONFLICT DO NOTHING: a double-click just does nothing instead of crashing.
$stmt = db()->prepare(
    'INSERT INTO swipes (session_id, user_id, spot_id, direction)
     VALUES (?, ?, ?, ?)
     ON CONFLICT (session_id, user_id, spot_id) DO NOTHING'
);
$stmt->execute([$sessionId, $userId, $spotId, $direction]);

// ---------- 5. Match engine ----------
$matched = false;
if ($direction === 'right') {
    // One UPDATE does the check and the change together, so two phones
    // finishing at the same moment cannot both "win".
    $stmt = db()->prepare(
        "UPDATE swipe_sessions
         SET status = 'matched', matched_spot_id = ?, matched_at = now()
         WHERE session_id = ?
           AND status = 'swiping'
           AND (SELECT COUNT(*) FROM swipes
                WHERE session_id = ? AND spot_id = ? AND direction = 'right')
             = (SELECT COUNT(*) FROM session_participants WHERE session_id = ?)"
    );
    $stmt->execute([$spotId, $sessionId, $sessionId, $spotId, $sessionId]);
    $matched = $stmt->rowCount() === 1;   // 1 row changed = we just made the match
}

// ---------- 6. Was that my last card? ----------
$remaining = count($deckIds) - 1;
if (!$matched && $remaining <= 0) {
    mark_done_if_finished($sessionId, $userId);   // may set status 'no_match'
}

// Read the status again (another phone may have matched in the meantime).
$stmt = db()->prepare('SELECT status FROM swipe_sessions WHERE session_id = ?');
$stmt->execute([$sessionId]);
$status = $stmt->fetchColumn();

json_response([
    'ok'         => true,
    'matched'    => $status === 'matched',
    'status'     => $status,
    'remaining'  => max(0, $remaining),
    'result_url' => $resultUrl,
]);
