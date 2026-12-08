<?php
/*
 * profile/index.php - Module A1 (Jasper): READ a user profile.
 * ------------------------------------------------------------
 * profile/index.php               -> my own profile
 * profile/index.php?user_id=5     -> admin only: view any user's profile
 *
 * Shows: avatar, name, email, bio, dietary needs (chips),
 *        number of groups and number of reviews.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/profile_functions.php';
require_login();

$me = current_user();
$userId = (int) $me['user_id']; // by default show my own profile

// 1. Did someone ask for another user's profile?
$requestedId = get('user_id');
if ($requestedId !== '') {
    // The id must be a positive whole number.
    $requestedId = filter_var($requestedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($requestedId === false) {
        http_response_code(400);
        exit('Invalid user id.');
    }
    // Only admins may look at other people's profiles.
    if ($requestedId !== $userId && !is_admin()) {
        http_response_code(403);
        exit('Sorry, you can only view your own profile.');
    }
    $userId = $requestedId;
}

// 2. Load the user (404 if the id does not exist, e.g. account deleted).
$user = profile_find_user($userId);
if ($user === null) {
    http_response_code(404);
    exit('User not found.');
}
$isMine = ((int) $user['user_id'] === (int) $me['user_id']);

// 3. Load the extra information shown on the page.
$dietaryLabels = profile_user_dietary_labels($userId);
$groupCount    = profile_group_count($userId);
$reviewCount   = profile_review_count($userId);

// 4. Page
$pageTitle   = $isMine ? 'My profile' : $user['full_name'];
$eyebrow     = $isMine ? 'Profile' : 'Admin: user profile';
$backUrl     = $isMine ? 'home.php' : 'profile/users.php';
$showHeading = false; // the profile card prints its own heading
$extraCss    = ['assets/css/profile.css'];
require __DIR__ . '/../includes/header.php';
?>

<!-- Avatar, name, email, bio -->
<section class="card card--peach profile-hero">
    <?= profile_avatar_html($user, 'avatar--xl') ?>
    <h1 class="profile-hero__name"><?= e($user['full_name']) ?></h1>
    <p class="profile-hero__email"><?= e($user['email']) ?></p>
    <?php if ($user['role'] === 'admin'): ?>
        <span class="pill pill--choosing">Admin</span>
    <?php endif; ?>
    <?php if (!empty($user['bio'])): ?>
        <p class="profile-hero__bio"><?= e($user['bio']) ?></p>
    <?php endif; ?>
    <p class="muted profile-hero__since">
        Member since <?= e(date('j M Y', strtotime($user['created_at']))) ?>
    </p>
</section>

<!-- Counts: groups and reviews -->
<?php
// [number, singular word, plural word, link to my own list]
$stats = [
    [$groupCount,  'Group',  'Groups',  'group/index.php'],
    [$reviewCount, 'Review', 'Reviews', 'review/index.php'],
];
?>
<div class="grid-2 profile-stats">
    <?php foreach ($stats as [$number, $one, $many, $link]): ?>
        <?php if ($isMine): ?>
            <!-- My own profile: the tile links to my groups / my reviews -->
            <a class="card tile profile-stat" href="<?= e(url($link)) ?>">
        <?php else: ?>
            <!-- Admin viewing someone else: those lists are "mine", so no link -->
            <div class="card tile profile-stat">
        <?php endif; ?>
            <span class="profile-stat__number"><?= $number ?></span>
            <span class="muted"><?= $number === 1 ? $one : $many ?></span>
        <?= $isMine ? '</a>' : '</div>' ?>
    <?php endforeach; ?>
</div>

<!-- Dietary needs (read-only chips, same look as the selected chips in the lobby) -->
<div class="section-head">
    <h2>Dietary needs</h2>
    <?php if ($isMine): ?>
        <a class="muted" href="<?= e(url('profile/edit.php#dietary')) ?>">Change</a>
    <?php endif; ?>
</div>
<?php if ($dietaryLabels): ?>
    <div class="chip-group">
        <?php foreach ($dietaryLabels as $label): ?>
            <span class="chip chip--static"><span><?= e($label) ?></span></span>
        <?php endforeach; ?>
    </div>
    <p class="muted">These are shown to your group in the swipe lobby.</p>
<?php else: ?>
    <p class="muted">No dietary needs.</p>
<?php endif; ?>

<!-- Actions -->
<?php if ($isMine): ?>
    <div class="stack profile-actions">
        <a class="btn btn--primary btn--block" href="<?= e(url('profile/edit.php')) ?>">Edit profile</a>
        <a class="btn btn--secondary btn--block" href="<?= e(url('profile/edit.php#password')) ?>">Change password</a>
        <?php if (is_admin()): ?>
            <a class="btn btn--secondary btn--block" href="<?= e(url('profile/users.php')) ?>">Admin: all users</a>
        <?php endif; ?>
        <a class="btn btn--danger btn--block" href="<?= e(url('profile/delete.php')) ?>">Delete my account</a>
    </div>
<?php else: ?>
    <a class="btn btn--secondary btn--block" href="<?= e(url('profile/users.php')) ?>">Back to all users</a>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
