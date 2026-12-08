<?php
/*
 * profile/profile_functions.php
 * -----------------------------
 * Small helper functions shared by the Module A1 (User Profile) pages:
 * index.php, edit.php, delete.php and users.php.
 * This file only DEFINES functions - it prints nothing by itself.
 *
 * Tables used: users, dietary_options, user_dietary, group_members, visit_reviews
 */

/** Load one user row (without the password hash) or null if the id does not exist. */
function profile_find_user(int $userId): ?array
{
    $stmt = db()->prepare(
        'SELECT user_id, full_name, email, role, avatar_path, bio, created_at
         FROM users WHERE user_id = ?'
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

/** All dietary options for the chips, in the same order as the Figma design. */
function profile_dietary_options(): array
{
    return db()->query('SELECT dietary_id, code, label FROM dietary_options ORDER BY sort_order')->fetchAll();
}

/** The dietary_id numbers this user has ticked, e.g. [2, 4]. */
function profile_user_dietary_ids(int $userId): array
{
    $stmt = db()->prepare('SELECT dietary_id FROM user_dietary WHERE user_id = ?');
    $stmt->execute([$userId]);
    // PDO::FETCH_COLUMN gives a simple list instead of rows; cast each value to int.
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** The dietary labels this user has ticked, e.g. ['Vegetarian', 'No beef']. */
function profile_user_dietary_labels(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT d.label
         FROM user_dietary ud
         JOIN dietary_options d ON d.dietary_id = ud.dietary_id
         WHERE ud.user_id = ?
         ORDER BY d.sort_order'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/** How many groups the user is a member of. */
function profile_group_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM group_members WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/** How many visit reviews the user has written. */
function profile_review_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM visit_reviews WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * HTML for a user's avatar: their photo, or their initials in a peach circle.
 * $extraClass lets a page make it bigger, e.g. 'avatar--xl' (see assets/css/profile.css).
 */
function profile_avatar_html(array $user, string $extraClass = ''): string
{
    $class = trim('avatar ' . $extraClass);
    if (!empty($user['avatar_path'])) {
        return '<img class="' . e($class) . '" src="' . e(url($user['avatar_path'])) . '" alt="'
            . e($user['full_name']) . '">';
    }
    return '<span class="' . e($class . ' avatar--initials') . '" aria-hidden="true">'
        . e(initials($user['full_name'])) . '</span>';
}
