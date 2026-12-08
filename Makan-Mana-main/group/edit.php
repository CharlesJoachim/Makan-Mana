<?php
/*
 * group/edit.php?id=3 - Module A2 (Jasper): manage a group  (CRUD: Update)
 * -----------------------------------------------------------------------
 * OWNER ONLY. This page has two small forms (told apart by a hidden "action"):
 *   action=rename      -> change the group name
 *   action=regenerate  -> make a new invite code (old code / QR stops working)
 * It also lists the members with a "Remove" button (posts to remove_member.php)
 * and links to delete.php.
 *
 * Tables: friend_groups (UPDATE), group_members, users
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

/**
 * Random invite code: 3 letters + 3 digits, e.g. "CNM225"
 * (same rules as in group/create.php - no I, O, 0 or 1).
 */
function generate_invite_code(): string
{
    $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $digits = '23456789';
    do {
        $code = '';
        for ($i = 0; $i < 3; $i++) {
            $code .= $letters[random_int(0, strlen($letters) - 1)];
        }
        for ($i = 0; $i < 3; $i++) {
            $code .= $digits[random_int(0, strlen($digits) - 1)];
        }
        $check = db()->prepare('SELECT 1 FROM friend_groups WHERE invite_code = ?');
        $check->execute([$code]);
    } while ($check->fetchColumn()); // already taken -> try again
    return $code;
}

$myId = current_user_id();

// ---- 1. Validate the id (from the URL on GET, from the form on POST) ----
$rawId = is_post() ? post('group_id') : get('id');
$groupId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($groupId === false) {
    flash('error', 'Group not found.');
    redirect('group/index.php');
}

// ---- 2. Load the group and check that I am the OWNER ----
$stmt = db()->prepare('SELECT group_id, group_name, invite_code, owner_id FROM friend_groups WHERE group_id = ?');
$stmt->execute([$groupId]);
$group = $stmt->fetch();
if (!$group) {
    flash('error', 'Group not found.');
    redirect('group/index.php');
}
if ((int) $group['owner_id'] !== $myId) {
    flash('error', 'Only the group owner can edit this group.');
    redirect('group/view.php?id=' . $groupId);
}

$errors = [];

// ---- 3. Handle the forms ----
if (is_post()) {
    verify_csrf();
    $action = post('action');
    validate_in($errors, 'action', $action, 'action', ['rename', 'regenerate']);

    if ($action === 'rename') {
        $name = post('group_name');
        validate_required($errors, 'group_name', $name, 'Group name');
        validate_length($errors, 'group_name', $name, 'Group name', 3, 60);

        if (!$errors) {
            // "AND owner_id = ?" double-checks ownership inside the SQL too.
            $stmt = db()->prepare('UPDATE friend_groups SET group_name = ? WHERE group_id = ? AND owner_id = ?');
            $stmt->execute([$name, $groupId, $myId]);
            flash('success', 'Group renamed.');
            redirect('group/view.php?id=' . $groupId);
        }
    } elseif ($action === 'regenerate') {
        $stmt = db()->prepare('UPDATE friend_groups SET invite_code = ? WHERE group_id = ? AND owner_id = ?');
        $stmt->execute([generate_invite_code(), $groupId, $myId]);
        flash('success', 'New invite code created. The old code and QR no longer work.');
        redirect('group/edit.php?id=' . $groupId);
    } else {
        flash('error', 'Unknown action.');
        redirect('group/edit.php?id=' . $groupId);
    }
}

// ---- 4. Members (everyone except me, the owner) for the "Remove" list ----
$stmt = db()->prepare(
    'SELECT u.user_id, u.full_name, u.avatar_path, m.joined_at
     FROM group_members m
     JOIN users u ON u.user_id = m.user_id
     WHERE m.group_id = ? AND m.user_id <> ?
     ORDER BY m.joined_at'
);
$stmt->execute([$groupId, $myId]);
$members = $stmt->fetchAll();

$pageTitle = 'Edit group';
$eyebrow = $group['group_name'];
$backUrl = 'group/view.php?id=' . $groupId;
$extraCss = ['assets/css/group.css'];
require __DIR__ . '/../includes/header.php';
?>

<!-- Rename -->
<form method="post" class="stack" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="group_id" value="<?= (int) $groupId ?>">
    <input type="hidden" name="action" value="rename">
    <div class="field">
        <label for="group_name">Group name</label>
        <input class="input" id="group_name" name="group_name" maxlength="60" required
               value="<?= old('group_name', $group['group_name']) ?>">
        <?= field_error($errors, 'group_name') ?>
    </div>
    <button type="submit" class="btn btn--accent btn--block">Save name</button>
</form>

<!-- Regenerate invite code -->
<h2>Invite code</h2>
<section class="card card--peach invite-card">
    <div>
        <p class="invite-card__label">Current code</p>
        <p class="invite-card__code"><?= e($group['invite_code']) ?></p>
    </div>
    <form method="post" onsubmit="return confirm('Make a new code? The old code and QR will stop working.');">
        <?= csrf_field() ?>
        <input type="hidden" name="group_id" value="<?= (int) $groupId ?>">
        <input type="hidden" name="action" value="regenerate">
        <button type="submit" class="btn btn--secondary group-btn-sm">New code</button>
    </form>
</section>

<!-- Members (remove) -->
<div class="section-head">
    <h2>Members</h2>
    <span class="muted"><?= count($members) + 1 ?> incl. you</span>
</div>

<?php if (!$members): ?>
    <p class="muted">Nobody else has joined yet. Share the invite code!</p>
<?php else: ?>
    <ul class="list">
        <?php foreach ($members as $m): ?>
            <li class="member-row">
                <?php if ($m['avatar_path']): ?>
                    <img class="avatar" src="<?= e(url($m['avatar_path'])) ?>" alt="">
                <?php else: ?>
                    <span class="avatar avatar--initials" aria-hidden="true"><?= e(initials($m['full_name'])) ?></span>
                <?php endif; ?>
                <span class="member-row__text">
                    <strong><?= e($m['full_name']) ?></strong>
                    <span class="muted">Joined <?= e(date('j M Y', strtotime($m['joined_at']))) ?></span>
                </span>
                <?php
                // json_encode() makes the name a safe JavaScript string (handles quotes like "Ah'Meng"),
                // e() then makes it safe inside the HTML attribute.
                $confirmText = json_encode('Remove ' . $m['full_name'] . ' from the group?', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                ?>
                <form method="post" action="<?= e(url('group/remove_member.php')) ?>"
                      onsubmit="return confirm(<?= e($confirmText) ?>);">
                    <?= csrf_field() ?>
                    <input type="hidden" name="group_id" value="<?= (int) $groupId ?>">
                    <input type="hidden" name="user_id" value="<?= (int) $m['user_id'] ?>">
                    <button type="submit" class="btn btn--danger group-btn-sm">Remove</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<!-- Danger zone -->
<div class="group-actions">
    <a class="btn btn--danger btn--block" href="<?= e(url('group/delete.php?id=' . $groupId)) ?>">Delete group</a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
