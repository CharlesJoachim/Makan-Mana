<?php
/*
 * profile/edit.php - Module A1 (Jasper): UPDATE my profile.
 * ---------------------------------------------------------
 * This page has TWO forms. A hidden input called "form" tells us which one was sent:
 *   form=details   -> name, email, bio, avatar photo and dietary needs (chips)
 *   form=password  -> change password (the current password must be correct)
 *
 * Tables written: users, user_dietary
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/profile_functions.php';
require_login();

$userId = current_user_id();
$user = profile_find_user($userId);
$dietaryOptions = profile_dietary_options();
$validDietaryIds = array_map('intval', array_column($dietaryOptions, 'dietary_id'));

$errors = [];
$formSent = '';                                // which form was submitted ('' = none)
$checkedIds = profile_user_dietary_ids($userId); // chips ticked when the page is shown

if (is_post()) {
    verify_csrf();
    $formSent = post('form');

    // =================================================================
    // FORM 1: profile details + avatar + dietary needs
    // =================================================================
    if ($formSent === 'details') {
        // 1. Read the form
        $fullName     = post('full_name');
        $email        = strtolower(post('email'));
        $bio          = post('bio');
        $removeAvatar = post('remove_avatar') === '1';

        // dietary[] is a list of ticked chip ids. Keep only whole numbers.
        $postedDietary = isset($_POST['dietary']) && is_array($_POST['dietary']) ? $_POST['dietary'] : [];
        $checkedIds = [];
        foreach ($postedDietary as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT);
            if ($id !== false) {
                $checkedIds[] = $id;
            }
        }
        $checkedIds = array_values(array_unique($checkedIds));

        // 2. Validate
        validate_required($errors, 'full_name', $fullName, 'Name');
        validate_length($errors, 'full_name', $fullName, 'Name', 2, 80);
        validate_required($errors, 'email', $email, 'Email');
        validate_length($errors, 'email', $email, 'Email', 3, 120);
        validate_email($errors, 'email', $email);
        if (mb_strlen($bio) > 160) { // bio is optional, but at most 160 characters
            $errors['bio'] = 'Bio must be 160 characters or fewer.';
        }
        // Every ticked chip must be a real dietary option (someone could edit the HTML).
        if (count($checkedIds) !== count($postedDietary) || array_diff($checkedIds, $validDietaryIds)) {
            $errors['dietary'] = 'Please choose dietary needs from the list.';
        }

        // 3. The new email must not belong to ANOTHER account.
        if (!isset($errors['email'])) {
            $stmt = db()->prepare('SELECT 1 FROM users WHERE LOWER(email) = ? AND user_id <> ?');
            $stmt->execute([$email, $userId]);
            if ($stmt->fetchColumn()) {
                $errors['email'] = 'This email is already used by another account.';
            }
        }

        // 4. Save the photo only when everything else is valid (no orphan files).
        $newAvatar = null;
        if (!$errors) {
            $newAvatar = save_uploaded_image('avatar', 'avatars', $errors);
        }

        // 5. Work out the avatar to store: new photo > removed (NULL) > keep the old one.
        $oldAvatar = $user['avatar_path'];
        if ($newAvatar !== null) {
            $avatarPath = $newAvatar;
        } elseif ($removeAvatar) {
            $avatarPath = null;
        } else {
            $avatarPath = $oldAvatar;
        }

        // 6. Save everything in ONE transaction: all of it is saved, or none of it.
        if (!$errors) {
            $pdo = db();
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    'UPDATE users SET full_name = ?, email = ?, bio = ?, avatar_path = ? WHERE user_id = ?'
                );
                $stmt->execute([$fullName, $email, $bio !== '' ? $bio : null, $avatarPath, $userId]);

                // Dietary needs: remove the old ticks, then insert one row per ticked chip.
                $pdo->prepare('DELETE FROM user_dietary WHERE user_id = ?')->execute([$userId]);
                $insert = $pdo->prepare('INSERT INTO user_dietary (user_id, dietary_id) VALUES (?, ?)');
                foreach ($checkedIds as $dietaryId) {
                    $insert->execute([$userId, $dietaryId]);
                }

                $pdo->commit();
            } catch (PDOException $ex) {
                $pdo->rollBack();
                delete_uploaded_image($newAvatar); // the new photo is not used, remove it
                // 23505 = unique violation: someone took this email a moment ago.
                if ($ex->getCode() === '23505') {
                    $errors['email'] = 'This email is already used by another account.';
                } else {
                    throw $ex; // unexpected database error -> error page
                }
            }
        } else {
            delete_uploaded_image($newAvatar);
        }

        // 7. Success: delete the old photo file if it was replaced or removed.
        if (!$errors) {
            if ($oldAvatar !== $avatarPath) {
                delete_uploaded_image($oldAvatar);
            }
            flash('success', 'Profile updated.');
            redirect('profile/index.php');
        }
    }

    // =================================================================
    // FORM 2: change password
    // =================================================================
    elseif ($formSent === 'password') {
        // Passwords are NOT trimmed: spaces are allowed characters.
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $new     = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

        validate_required($errors, 'current_password', $current, 'Current password');
        validate_required($errors, 'new_password', $new, 'New password');
        validate_length($errors, 'new_password', $new, 'New password', 8, 72); // bcrypt limit = 72
        if (!isset($errors['new_password']) && $new !== $confirm) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        // The current password must be correct (stops someone using an unlocked phone).
        if (!isset($errors['current_password'])) {
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE user_id = ?');
            $stmt->execute([$userId]);
            if (!password_verify($current, (string) $stmt->fetchColumn())) {
                $errors['current_password'] = 'Current password is wrong.';
            }
        }
        if (!$errors && $new === $current) {
            $errors['new_password'] = 'New password must be different from the current one.';
        }

        if (!$errors) {
            $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            session_regenerate_id(true); // fresh session id after a password change
            flash('success', 'Password changed.');
            redirect('profile/index.php');
        }
    }

    // Any other value of "form" means the request was tampered with.
    else {
        http_response_code(400);
        exit('Unknown form.');
    }
}

// Value to show in a details field: what was just typed (after an error) or the saved value.
function details_value(string $key, ?string $saved, string $formSent): string
{
    return $formSent === 'details' ? old($key) : e($saved ?? '');
}

$pageTitle = 'Edit profile';
$eyebrow   = 'Profile';
$backUrl   = 'profile/index.php';
$extraCss  = ['assets/css/profile.css'];
$extraJs   = ['assets/js/profile.js'];
require __DIR__ . '/../includes/header.php';
?>

<!-- ============ FORM 1: details, avatar, dietary needs ============ -->
<form method="post" enctype="multipart/form-data" class="stack" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="form" value="details">

    <!-- Avatar: current photo/initials + file picker (preview by assets/js/profile.js) -->
    <div class="field profile-avatar-field">
        <span id="avatar-preview"><?= profile_avatar_html($user, 'avatar--xl') ?></span>
        <div>
            <label for="avatar">Profile photo <span class="muted">(JPG, PNG or WEBP, max 2 MB)</span></label>
            <input class="input" type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp">
            <?= field_error($errors, 'avatar') ?>
            <?php if (!empty($user['avatar_path'])): ?>
                <label class="profile-checkbox">
                    <input type="checkbox" name="remove_avatar" value="1"> Remove my photo
                </label>
            <?php endif; ?>
        </div>
    </div>

    <div class="field">
        <label for="full_name">Name</label>
        <input class="input" id="full_name" name="full_name" maxlength="80" autocomplete="name" required
               value="<?= details_value('full_name', $user['full_name'], $formSent) ?>">
        <?= field_error($errors, 'full_name') ?>
    </div>

    <div class="field">
        <label for="email">Email</label>
        <input class="input" type="email" id="email" name="email" maxlength="120" autocomplete="email" required
               value="<?= details_value('email', $user['email'], $formSent) ?>">
        <?= field_error($errors, 'email') ?>
    </div>

    <div class="field">
        <label for="bio">Bio <span class="muted">(optional, max 160 characters)</span></label>
        <textarea class="input" id="bio" name="bio" rows="3" maxlength="160"><?= details_value('bio', $user['bio'], $formSent) ?></textarea>
        <?= field_error($errors, 'bio') ?>
    </div>

    <!-- Dietary needs: same chip pattern as demo/lobby.php -->
    <div class="field" id="dietary">
        <label>Dietary needs</label>
        <div class="chip-group">
            <?php foreach ($dietaryOptions as $option): ?>
                <label class="chip">
                    <input type="checkbox" name="dietary[]" value="<?= (int) $option['dietary_id'] ?>"
                        <?= in_array((int) $option['dietary_id'], $checkedIds, true) ? 'checked' : '' ?>>
                    <span><?= e($option['label']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <?= field_error($errors, 'dietary') ?>
        <p class="muted">Your choices are shared with your groups.</p>
    </div>

    <button type="submit" class="btn btn--primary btn--block">Save profile</button>
</form>

<!-- ============ FORM 2: change password ============ -->
<form method="post" class="stack card profile-password" id="password" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="form" value="password">
    <h2>Change password</h2>

    <div class="field">
        <label for="current_password">Current password</label>
        <input class="input" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        <?= field_error($errors, 'current_password') ?>
    </div>

    <div class="field">
        <label for="new_password">New password <span class="muted">(at least 8 characters)</span></label>
        <input class="input" type="password" id="new_password" name="new_password" autocomplete="new-password" required>
        <?= field_error($errors, 'new_password') ?>
    </div>

    <div class="field">
        <label for="confirm_password">Confirm new password</label>
        <input class="input" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
        <?= field_error($errors, 'confirm_password') ?>
    </div>

    <button type="submit" class="btn btn--secondary btn--block">Change password</button>
</form>

<p class="text-center"><a class="muted" href="<?= e(url('profile/delete.php')) ?>">Delete my account</a></p>

<?php require __DIR__ . '/../includes/footer.php'; ?>
