<?php
/*
 * group/create.php - Module A2 (Jasper): new friend group  (CRUD: Create)
 * ----------------------------------------------------------------------
 * 1. Validate the group name (required, 3-60 characters).
 * 2. Generate a unique 6-character invite code like "CNM225".
 * 3. Save the group AND add the creator as the first member (owner),
 *    inside one transaction so we never get a group without its owner.
 *
 * Tables: friend_groups (INSERT), group_members (INSERT)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

/**
 * Make a random invite code: 3 letters + 3 digits, e.g. "CNM225".
 * Letters I and O and digits 0 and 1 are left out because they are easy
 * to mix up when a friend reads the code aloud.
 * The same function is used in group/edit.php ("Regenerate code").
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
        // Try again if another group already uses this code.
        // (The UNIQUE constraint on invite_code is the final safety net.)
        $check = db()->prepare('SELECT 1 FROM friend_groups WHERE invite_code = ?');
        $check->execute([$code]);
    } while ($check->fetchColumn());
    return $code;
}

$errors = [];

if (is_post()) {
    verify_csrf();

    // ---- Validation (server side) ----
    $name = post('group_name');
    validate_required($errors, 'group_name', $name, 'Group name');
    validate_length($errors, 'group_name', $name, 'Group name', 3, 60);

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();

        // Save the group. RETURNING gives us the new group_id (PostgreSQL).
        $stmt = $pdo->prepare(
            'INSERT INTO friend_groups (group_name, invite_code, owner_id) VALUES (?, ?, ?) RETURNING group_id'
        );
        $stmt->execute([$name, generate_invite_code(), current_user_id()]);
        $groupId = (int) $stmt->fetchColumn();

        // The owner is also a normal member row.
        $stmt = $pdo->prepare('INSERT INTO group_members (group_id, user_id) VALUES (?, ?)');
        $stmt->execute([$groupId, current_user_id()]);

        $pdo->commit();

        flash('success', 'Group created! Share the invite code with your friends.');
        redirect('group/view.php?id=' . $groupId);
    }
}

$pageTitle = 'New group';
$eyebrow = 'Friend groups';
$backUrl = 'group/index.php';
$extraCss = ['assets/css/group.css'];
require __DIR__ . '/../includes/header.php';
?>

<p class="lead">Give your makan gang a name. You will get an invite code to share.</p>

<form method="post" class="stack" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="group_name">Group name</label>
        <input class="input" id="group_name" name="group_name" maxlength="60" required
               placeholder="e.g. Weekend Lunch Gang" value="<?= old('group_name') ?>">
        <?= field_error($errors, 'group_name') ?>
    </div>
    <button type="submit" class="btn btn--accent btn--block">Create group</button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
