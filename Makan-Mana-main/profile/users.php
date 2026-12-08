<?php
/*
 * profile/users.php - Module A1 (Jasper): ADMIN list of all users.
 * ----------------------------------------------------------------
 * Admin only. Shows every account with its group and review counts,
 * with an optional search box (?q=) on name or email.
 * Tap a row to open profile/index.php?user_id=<id>.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/profile_functions.php';
require_admin();

// Search text (optional). Limit the length so nobody sends a huge string.
$search = mb_substr(get('q'), 0, 80);

// ILIKE = case-insensitive LIKE (PostgreSQL). The % signs mean "anything before/after".
// Escape % and _ typed by the user so they are searched as normal characters.
$pattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

$stmt = db()->prepare(
    'SELECT u.user_id, u.full_name, u.email, u.role, u.avatar_path,
            (SELECT COUNT(*) FROM group_members m WHERE m.user_id = u.user_id) AS group_count,
            (SELECT COUNT(*) FROM visit_reviews r WHERE r.user_id = u.user_id) AS review_count
     FROM users u
     WHERE u.full_name ILIKE ? OR u.email ILIKE ?
     ORDER BY u.full_name, u.user_id'
);
$stmt->execute([$pattern, $pattern]);
$users = $stmt->fetchAll();

$pageTitle = 'All users';
$eyebrow   = 'Admin';
$backUrl   = 'profile/index.php';
$extraCss  = ['assets/css/profile.css'];
require __DIR__ . '/../includes/header.php';
?>

<form method="get" class="profile-search">
    <label for="q" class="muted">Search by name or email</label>
    <div class="profile-search__row">
        <input class="input" type="search" id="q" name="q" value="<?= e($search) ?>" maxlength="80">
        <button type="submit" class="btn btn--secondary">Search</button>
    </div>
</form>

<p class="muted"><?= count($users) ?> user<?= count($users) === 1 ? '' : 's' ?></p>

<?php if (!$users): ?>
    <p class="muted">No users match "<?= e($search) ?>".</p>
<?php else: ?>
    <ul class="list">
        <?php foreach ($users as $u): ?>
            <li>
                <a class="list-row" href="<?= e(url('profile/index.php?user_id=' . (int) $u['user_id'])) ?>">
                    <?= profile_avatar_html($u) ?>
                    <span class="member-row__text">
                        <strong><?= e($u['full_name']) ?></strong>
                        <span class="muted">
                            <?= e($u['email']) ?> &middot;
                            <?= (int) $u['group_count'] ?> groups &middot; <?= (int) $u['review_count'] ?> reviews
                        </span>
                    </span>
                    <?php if ($u['role'] === 'admin'): ?>
                        <span class="pill pill--choosing">Admin</span>
                    <?php endif; ?>
                    <span class="list-row__chevron" aria-hidden="true">&#8250;</span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
