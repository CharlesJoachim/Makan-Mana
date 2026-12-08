<?php
/*
 * session/api/match_status.php  (Module C - Siaw)
 * -----------------------------------------------
 * GET session/api/match_status.php?id=SESSION_ID
 *
 * Every phone on session/swipe.php calls this every 2 seconds
 * (setInterval in assets/js/swipe.js). As soon as status = 'matched'
 * the phone shows the full-screen "It's a Match!" overlay.
 *
 * Reply (JSON):
 *   { ok, status, done_count, participant_count, result_url,
 *     matched_spot: { spot_id, name, cuisine, photo_url, decided_by } | null }
 *   decided_by = 'swipes' (everyone swiped right), 'votes' (most right swipes)
 *                or 'wheel' (Spin the Wheel, e.g. after a tie)
 */
define('DECK_LIBRARY_ONLY', true);
require __DIR__ . '/deck.php';   // bootstrap + find_member_session()

if (!is_logged_in()) {
    json_response(['ok' => false, 'error' => 'Please log in again.'], 401);
}

$sessionId = session_id_from(get('id'));
$session = $sessionId ? find_member_session($sessionId, current_user_id()) : null;
if ($session === null) {
    json_response(['ok' => false, 'error' => 'Session not found or you are not in it.'], 404);
}

// How many members have finished their deck ("2 of 4 finished swiping").
$stmt = db()->prepare(
    "SELECT COUNT(*) AS participant_count,
            COUNT(*) FILTER (WHERE status = 'done') AS done_count
     FROM session_participants
     WHERE session_id = ?"
);
$stmt->execute([$sessionId]);
$counts = $stmt->fetch();

// The matched food spot (only when there is a match).
$matchedSpot = null;
if ($session['status'] === 'matched' && $session['matched_spot_id'] !== null) {
    $stmt = db()->prepare(
        'SELECT f.spot_id, f.name, f.photo_path, c.name AS cuisine
         FROM food_spots f JOIN cuisines c ON c.cuisine_id = f.cuisine_id
         WHERE f.spot_id = ?'
    );
    $stmt->execute([$session['matched_spot_id']]);
    $spot = $stmt->fetch();
    if ($spot) {
        $matchedSpot = [
            'spot_id'   => (int) $spot['spot_id'],
            'name'      => $spot['name'],
            'cuisine'   => $spot['cuisine'],
            'photo_url' => $spot['photo_path'] ? url($spot['photo_path']) : null,
            // 'swipes' = everyone swiped right, 'wheel' = picked by Spin the Wheel
            'decided_by' => decided_by($sessionId, (int) $spot['spot_id']),
        ];
    }
}

json_response([
    'ok'                => true,
    'status'            => $session['status'],
    'done_count'        => (int) $counts['done_count'],
    'participant_count' => (int) $counts['participant_count'],
    'matched_spot'      => $matchedSpot,
    'result_url'        => url('session/match.php?id=' . $sessionId),
]);
