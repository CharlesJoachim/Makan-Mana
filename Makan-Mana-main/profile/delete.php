<?php
/*
 * profile/delete.php - Module A1 (Jasper): DELETE my own account.
 * ---------------------------------------------------------------
 * GET  -> explain what will happen and ask for the password
 * POST -> (CSRF + password + ticked "I understand") delete the account, then log out
 *
 * What happens to my data (foreign keys in database/migrations/001_schema.sql):
 *   - user_dietary, group_members, session_participants, swipes, visit_reviews
 *       -> deleted automatically (ON DELETE CASCADE)
 *   - food_spots.created_by, swipe_sessions.created_by
 *       -> set to NULL automatically (the spots / sessions stay for everybody else)
 *   - friend_groups I OWN would also be CASCADE-deleted, which would delete the
 *     group for all my friends. To be fair to them we first HAND OVER each group
 *     to the member who joined earliest. Only groups where I am the only member
 *     are deleted.
 *   - The last admin account cannot be deleted (someone must manage food spots).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/profile_functions.php';
require_login();

$userId = current_user_id();
$user = profile_find_user($userId);

/**
 * Groups I own, plus the member who would take over each one
 * (new_owner_id is NULL when nobody else is in the group).
 */
function owned_groups_with_successor(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT g.group_id, g.group_name,
                (SELECT m.user_id FROM group_members m
                 WHERE m.group_id = g.group_id AND m.user_id <> g.owner_id
                 ORDER BY m.joined_at, m.user_id
                 LIMIT 1) AS new_owner_id
         FROM friend_groups g
         WHERE g.owner_id = ?
         ORDER BY g.group_name'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/** True when this user is an admin and no other admin exists. */
function is_last_admin(array $user): bool
{
    if ($user['role'] !== 'admin') {
        return false;
    }
    $count = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    return $count <= 1;
}

$errors = [];

if (is_post()) {
    verify_csrf();

    // 1. Read + validate the form
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    validate_required($errors, 'password', $password, 'Password');
    if (post('confirm') !== '1') {
        $errors['confirm'] = 'Please tick the box to confirm.';
    }
    if (!isset($errors['password'])) {
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE user_id = ?');
        $stmt->execute([$userId]);
        if (!password_verify($password, (string) $stmt->fetchColumn())) {
            $errors['password'] = 'Password is wrong.';
        }
    }
    if (is_last_admin($user)) {
        $errors['confirm'] = 'You are the last admin, so this account cannot be deleted.';
    }

    // 2. Delete inside a transaction (hand over groups first, then delete the user).
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $handOver = $pdo->prepare('UPDATE friend_groups SET owner_id = ? WHERE group_id = ?');
            foreach (owned_groups_with_successor($userId) as $group) {
                if ($group['new_owner_id'] !== null) {
                    $handOver->execute([$group['new_owner_id'], $group['group_id']]);
                }
                // else: I am the only member -> the group is deleted by the CASCADE below
            }

            // The foreign keys do the rest (see the comment at the top of this file).
            $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$userId]);
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex; // show the error page; nothing was deleted
        }

        // 3. Remove the avatar file, log out and say goodbye.
        delete_uploaded_image($user['avatar_path']);
        logout_user();
        flash('info', 'Your account has been deleted. Thanks for eating with Makan Mana!');
        redirect('auth/login.php');
    }
}

// ---- Data for the "what will happen" summary ----
$ownedGroups  = owned_groups_with_successor($userId);
$handedOver   = array_filter($ownedGroups, fn($g) => $g['new_owner_id'] !== null);
$deletedGroups = array_filter($ownedGroups, fn($g) => $g['new_owner_id'] === null);
$groupCount   = profile_group_count($userId);
$reviewCount  = profile_review_count($userId);
$lastAdmin    = is_last_admin($user);

$pageTitle = 'Delete account';
$eyebrow   = 'Profile';
$backUrl   = 'profile/index.php';
$extraCss  = ['assets/css/profile.css'];
$extraJs   = ['assets/js/profile.js'];
require __DIR__ . '/../includes/header.php';
?>

<section class="card card--peach">
    <p><strong>This cannot be undone.</strong> Deleting your account will:</p>
    <ul class="profile-consequences">
        <li>remove you from <?= $groupCount ?> group<?= $groupCount === 1 ? '' : 's' ?> and all swipe sessions,</li>
        <li>delete your <?= $reviewCount ?> review<?= $reviewCount === 1 ? '' : 's' ?>, your swipes and your dietary needs,</li>
        <?php if ($handedOver): ?>
            <li>hand over the group<?= count($handedOver) === 1 ? '' : 's' ?>
                <strong><?= e(implode(', ', array_column($handedOver, 'group_name'))) ?></strong>
                to the member who joined first,</li>
        <?php endif; ?>
        <?php if ($deletedGroups): ?>
            <li>delete the group<?= count($deletedGroups) === 1 ? '' : 's' ?>
                <strong><?= e(implode(', ', array_column($deletedGroups, 'group_name'))) ?></strong>
                (you are the only member),</li>
        <?php endif; ?>
        <li>keep any food spots you added (they stay for everyone).</li>
    </ul>
</section>

<?php if ($lastAdmin): ?>
    <div class="flash flash--error">You are the last admin, so this account cannot be deleted.</div>
    <a class="btn btn--secondary btn--block" href="<?= e(url('profile/index.php')) ?>">Back to my profile</a>
<?php else: ?>
    <form method="post" class="stack" id="delete-form" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="password">Type your password to confirm</label>
            <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
            <?= field_error($errors, 'password') ?>
        </div>

        <div class="field">
            <label class="profile-checkbox">
                <input type="checkbox" name="confirm" value="1"> I understand my account will be deleted forever
            </label>
            <?= field_error($errors, 'confirm') ?>
        </div>

        <div class="button-row">
            <a class="btn btn--secondary" href="<?= e(url('profile/index.php')) ?>">Cancel</a>
            <button type="submit" class="btn btn--danger">Delete account</button>
        </div>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
