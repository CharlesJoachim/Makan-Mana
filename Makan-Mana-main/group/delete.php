<?php
/*
 * group/delete.php?id=3 - Module A2 (Jasper): delete a group  (CRUD: Delete)
 * -------------------------------------------------------------------------
 * OWNER ONLY.
 *   GET  -> shows a "Are you sure?" page with what will be deleted
 *   POST -> (with CSRF token) deletes the group
 *
 * The foreign keys use ON DELETE CASCADE, so PostgreSQL also deletes the
 * group's members, swipe sessions, participants and swipes automatically.
 * Visit reviews are kept (their session_id is just set to NULL).
 *
 * Tables: friend_groups (DELETE) -> group_members, swipe_sessions ... (cascade)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$myId = current_user_id();

// ---- 1. Validate the id ----
$rawId = is_post() ? post('group_id') : get('id');
$groupId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($groupId === false) {
    flash('error', 'Group not found.');
    redirect('group/index.php');
}

// ---- 2. Load the group + check ownership ----
$stmt = db()->prepare('SELECT group_id, group_name, owner_id FROM friend_groups WHERE group_id = ?');
$stmt->execute([$groupId]);
$group = $stmt->fetch();
if (!$group) {
    flash('error', 'Group not found.');
    redirect('group/index.php');
}
if ((int) $group['owner_id'] !== $myId) {
    flash('error', 'Only the group owner can delete this group.');
    redirect('group/view.php?id=' . $groupId);
}

// ---- 3. POST = really delete ----
if (is_post()) {
    verify_csrf();
    $stmt = db()->prepare('DELETE FROM friend_groups WHERE group_id = ? AND owner_id = ?');
    $stmt->execute([$groupId, $myId]);
    flash('success', 'Group "' . $group['group_name'] . '" was deleted.');
    redirect('group/index.php');
}

// ---- 4. GET = show the confirmation page ----
$stmt = db()->prepare(
    'SELECT (SELECT COUNT(*) FROM group_members  WHERE group_id = ?) AS member_count,
            (SELECT COUNT(*) FROM swipe_sessions WHERE group_id = ?) AS session_count'
);
$stmt->execute([$groupId, $groupId]);
$counts = $stmt->fetch();

$pageTitle = 'Delete group?';
$eyebrow = $group['group_name'];
$backUrl = 'group/edit.php?id=' . $groupId;
$extraCss = ['assets/css/group.css'];
require __DIR__ . '/../includes/header.php';
?>

<div class="card card--peach">
    <p>You are about to delete <strong><?= e($group['group_name']) ?></strong>.</p>
    <p class="muted">
        This removes <?= (int) $counts['member_count'] ?> member(s) and
        <?= (int) $counts['session_count'] ?> swipe session(s) of this group. This cannot be undone.
    </p>
</div>

<form method="post" class="button-row">
    <?= csrf_field() ?>
    <input type="hidden" name="group_id" value="<?= (int) $groupId ?>">
    <a class="btn btn--secondary" href="<?= e(url('group/view.php?id=' . $groupId)) ?>">Cancel</a>
    <button type="submit" class="btn btn--danger">Yes, delete</button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
