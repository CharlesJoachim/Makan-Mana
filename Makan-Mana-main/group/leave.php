<?php
/*
 * group/leave.php - Module A2 (Jasper): leave a group  (CRUD: Delete - membership)
 * -------------------------------------------------------------------------------
 * POST only (form on group/view.php), with CSRF token and group_id.
 * Deletes MY row from group_members.
 * The owner cannot leave (the group would have no owner) - they can delete
 * the group instead.
 *
 * Tables: group_members (DELETE)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

// Changing data is only allowed with POST (a link/GET must never delete anything).
if (!is_post()) {
    redirect('group/index.php');
}
verify_csrf();

$myId = current_user_id();

// ---- 1. Validate the id ----
$groupId = filter_var(post('group_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($groupId === false) {
    flash('error', 'Group not found.');
    redirect('group/index.php');
}

// ---- 2. Load the group (only if I am a member) ----
$stmt = db()->prepare(
    'SELECT g.group_name, g.owner_id
     FROM friend_groups g
     JOIN group_members m ON m.group_id = g.group_id AND m.user_id = ?
     WHERE g.group_id = ?'
);
$stmt->execute([$myId, $groupId]);
$group = $stmt->fetch();
if (!$group) {
    flash('error', 'You are not a member of that group.');
    redirect('group/index.php');
}

// ---- 3. The owner may not leave ----
if ((int) $group['owner_id'] === $myId) {
    flash('error', 'You own this group, so you cannot leave it. You can delete the group instead.');
    redirect('group/view.php?id=' . $groupId);
}

// ---- 4. Leave ----
$stmt = db()->prepare('DELETE FROM group_members WHERE group_id = ? AND user_id = ?');
$stmt->execute([$groupId, $myId]);

flash('success', 'You left "' . $group['group_name'] . '".');
redirect('group/index.php');
