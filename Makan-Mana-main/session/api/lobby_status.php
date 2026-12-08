<?php
/*
 * session/api/lobby_status.php?id=  (GET, JSON) - Module C1 (Siaw)
 * ----------------------------------------------------------------
 * assets/js/lobby.js calls this every 2 seconds. It answers with:
 *   {
 *     "ok": true,
 *     "status": "lobby",              session status (lobby, swiping, matched, ...)
 *     "ready_count": 3, "total": 4,
 *     "all_ready": false,
 *     "me_ready": false,
 *     "continue_url": null,           link for "Continue" (null = still disabled)
 *     "members": [ { "name": "Siaw", "initials": "S", "avatar_url": null,
 *                    "is_me": true, "needs": "Vegetarian", "ready": false }, ... ]
 *   }
 * Only members of the group (or past participants) may ask.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

if (!is_logged_in()) {
    json_response(['ok' => false, 'message' => 'Please log in again.'], 401);
}

$me = current_user_id();
$id = filter_var(get('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    json_response(['ok' => false, 'message' => 'Invalid session id.'], 422);
}

// Session status + may I see it?
$stmt = db()->prepare(
    'SELECT s.status, s.group_id,
            EXISTS (SELECT 1 FROM group_members gm WHERE gm.group_id = s.group_id AND gm.user_id = ?) AS is_member,
            EXISTS (SELECT 1 FROM session_participants p WHERE p.session_id = s.session_id AND p.user_id = ?) AS is_participant
     FROM swipe_sessions s
     WHERE s.session_id = ?'
);
$stmt->execute([$me, $me, $id]);
$session = $stmt->fetch();
if (!$session || (!$session['is_member'] && !$session['is_participant'])) {
    json_response(['ok' => false, 'message' => 'You are not in this group.'], 403);
}

// Friends who joined the GROUP after the session was created (e.g. by scanning
// the QR) join the session now, so everyone sees them at once without
// waiting for them to open the lobby. Only while still in the lobby.
if ($session['status'] === 'lobby') {
    $stmt = db()->prepare(
        'INSERT INTO session_participants (session_id, user_id)
         SELECT ?, gm.user_id FROM group_members gm WHERE gm.group_id = ?
         ON CONFLICT DO NOTHING'
    );
    $stmt->execute([$id, $session['group_id']]);
}

// Same member query as lobby.php (me first, then by join time).
$stmt = db()->prepare(
    "SELECT u.user_id, u.full_name, u.avatar_path, p.status,
            COALESCE(string_agg(d.label, ', ' ORDER BY d.sort_order), '') AS needs
     FROM session_participants p
     JOIN users u ON u.user_id = p.user_id
     LEFT JOIN user_dietary ud ON ud.user_id = u.user_id
     LEFT JOIN dietary_options d ON d.dietary_id = ud.dietary_id
     WHERE p.session_id = ?
     GROUP BY u.user_id, u.full_name, u.avatar_path, p.status, p.joined_at
     ORDER BY (u.user_id = ?) DESC, p.joined_at, u.full_name"
);
$stmt->execute([$id, $me]);

// Build the list for JavaScript. Only send what the lobby needs (no emails).
$members = [];
$readyCount = 0;
$meReady = false;
foreach ($stmt->fetchAll() as $row) {
    $isMe = (int) $row['user_id'] === $me;
    $isReady = $row['status'] !== 'choosing'; // 'ready' or 'done'
    if ($isReady) {
        $readyCount++;
        $meReady = $meReady || $isMe;
    }
    $members[] = [
        'name'       => $row['full_name'],
        'initials'   => initials($row['full_name']),
        'avatar_url' => $row['avatar_path'] ? url($row['avatar_path']) : null,
        'is_me'      => $isMe,
        'needs'      => $row['needs'],
        'ready'      => $isReady,
    ];
}

// Where "Continue" goes - only for participants once swiping has started.
$continueUrl = null;
if ($session['is_participant'] && $session['status'] === 'swiping') {
    $continueUrl = url('session/swipe.php?id=' . $id);
} elseif ($session['is_participant'] && $session['status'] === 'matched') {
    $continueUrl = url('session/match.php?id=' . $id);
}

json_response([
    'ok'           => true,
    'status'       => $session['status'],
    'ready_count'  => $readyCount,
    'total'        => count($members),
    'all_ready'    => $members && $readyCount === count($members),
    'me_ready'     => $meReady,
    'continue_url' => $continueUrl,
    'members'      => $members,
]);
