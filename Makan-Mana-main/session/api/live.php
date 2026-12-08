<?php
/*
 * session/api/live.php  (GET) - Module C (Siaw): "did a session start?"
 * ---------------------------------------------------------------------
 * Optional: ?group_id=3 (only that group, used on group/view.php).
 *
 * assets/js/live-sessions.js calls this every 3 seconds on Home, the
 * Sessions list and the group page, so members see a new session without
 * refreshing. Reply (JSON):
 *   { ok, sessions: [ { session_id, status, title, group_name, started_by, url } ],
 *     member_count }   (member_count only with ?group_id=, else null)
 * = the waiting / swiping sessions of every group I am in.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

if (!is_logged_in()) {
    json_response(['ok' => false, 'error' => 'Please log in again.'], 401);
}

$me = current_user_id();
$sql = "SELECT s.session_id, s.status, s.title, g.group_name, u.full_name AS started_by
        FROM swipe_sessions s
        JOIN friend_groups g ON g.group_id = s.group_id
        JOIN group_members m ON m.group_id = s.group_id AND m.user_id = ?
        JOIN users u ON u.user_id = s.created_by
        WHERE s.status IN ('lobby', 'swiping')";
$params = [$me];

$groupId = filter_var(get('group_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($groupId !== false) {
    $sql .= ' AND s.group_id = ?';
    $params[] = $groupId;
}
$stmt = db()->prepare($sql . ' ORDER BY s.session_id');
$stmt->execute($params);

$sessions = [];
foreach ($stmt->fetchAll() as $s) {
    $sessions[] = [
        'session_id' => (int) $s['session_id'],
        'status'     => $s['status'],
        'title'      => $s['title'],
        'group_name' => $s['group_name'],
        'started_by' => $s['started_by'],
        'url'        => url('session/lobby.php?id=' . (int) $s['session_id']),
    ];
}

// On the group page also send the member count, so a new member shows up live.
$memberCount = null;
if ($groupId !== false) {
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM group_members WHERE group_id = ?
         AND EXISTS (SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?)'
    );
    $stmt->execute([$groupId, $groupId, $me]);
    $memberCount = (int) $stmt->fetchColumn();
}

json_response(['ok' => true, 'sessions' => $sessions, 'member_count' => $memberCount]);
