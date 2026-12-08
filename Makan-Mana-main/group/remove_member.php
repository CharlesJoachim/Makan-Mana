<?php
/*
 * group/remove_member.php - Module A2 (Jasper): remove a member  (CRUD: Delete - membership)
 * ----------------------------------------------------------------------------------------
 * OWNER ONLY. POST only (form on group/edit.php) with CSRF token,
 * group_id and user_id (the member to remove).
 * The owner cannot remove themselves.
 *
 * Tables: friend_groups (owner check), group_members (DELETE)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

if (!is_post()) {
    redirect('group/index.php');
}
verify_csrf();

$myId = current_user_id();

// ---- 1. Validate both ids ----
$intOptions = ['options' => ['min_range' => 1]];
$groupId = filter_var(post('group_id'), FILTER_VALIDATE_INT, $intOptions);
$userId  = filter_var(post('user_id'), FILTER_VALIDATE_INT, $intOptions);
if ($groupId === false || $userId === false) {
    flash('error', 'Invalid request.');
    redirect('group/index.php');
}

// ---- 2. Only the owner may remove members ----
$stmt = db()->prepare('SELECT owner_id FROM friend_groups WHERE group_id = ?');
$stmt->execute([$groupId]);
$ownerId = $stmt->fetchColumn();
if ($ownerId === false) {
    flash('error', 'Group not found.');
    redirect('group/index.php');
}
if ((int) $ownerId !== $myId) {
    flash('error', 'Only the group owner can remove members.');
    redirect('group/view.php?id=' . $groupId);
}
if ($userId === $myId) {
    flash('error', 'You cannot remove yourself. Delete the group instead.');
    redirect('group/edit.php?id=' . $groupId);
}

// ---- 3. Remove (RETURNING tells us whether a row was really deleted) ----
$stmt = db()->prepare(
    'DELETE FROM group_members m
     USING users u
     WHERE m.group_id = ? AND m.user_id = ? AND u.user_id = m.user_id
     RETURNING u.full_name'
);
$stmt->execute([$groupId, $userId]);
$removedName = $stmt->fetchColumn();

if ($removedName === false) {
    flash('error', 'That person is not a member of this group.');
} else {
    flash('success', $removedName . ' was removed from the group.');
}
redirect('group/edit.php?id=' . $groupId);
