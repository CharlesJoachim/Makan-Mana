<?php
/*
 * includes/nav.php  (presentation tier)
 * -------------------------------------
 * Main navigation. footer.php includes this file only for logged-in users.
 *
 *  - Bottom tab bar (mobile-first, like a phone app) with 6 tabs:
 *    Home, Groups, Food Spots, Sessions, Reviews, Profile.
 *  - Admins also get a small "Admin" bar just above the tabs with
 *    shortcuts to manage food spots and dishes (role check: is_admin()).
 *
 * The tab that belongs to the current page is highlighted (class "is-active").
 * Styles: assets/css/home.css (section "Navigation").
 */

// Each tab: [link, label, icon (HTML emoji code), folders that count as "this tab"].
// e.g. dish/ and foodspot/ pages both highlight the "Food Spots" tab.
$tabs = [
    ['home.php',           'Home',       '&#127968;', ['home.php']],              // house
    ['group/index.php',    'Groups',     '&#128101;', ['group/']],                // people
    ['foodspot/index.php', 'Food Spots', '&#127836;', ['foodspot/', 'dish/']],    // noodles
    ['session/index.php',  'Sessions',   '&#128293;', ['session/', 'wheel/']],    // fire
    ['review/index.php',   'Reviews',    '&#11088;',  ['review/']],               // star
    ['profile/index.php',  'Profile',    '&#128100;', ['profile/']],              // person
];

// Admin-only shortcuts: [link, label].
$adminLinks = [
    ['foodspot/index.php',  'Manage food spots'],
    ['foodspot/create.php', '+ Add spot'],
    ['dish/index.php',      'Manage dishes'],
];

// Path of the page being shown, e.g. "/makan-mana/group/view.php".
$currentPath = $_SERVER['SCRIPT_NAME'] ?? '';

/** True if the current page is inside one of the given folders (or is that file). */
function nav_is_active(string $currentPath, array $folders): bool
{
    foreach ($folders as $folder) {
        // Look for "/group/" or "/home.php" inside the current path.
        if (strpos($currentPath, '/' . $folder) !== false) {
            return true;
        }
    }
    return false;
}
?>
<!-- Navigation styles live in home.css (shared by every page that shows the nav). -->
<link rel="stylesheet" href="<?= e(url('assets/css/home.css')) ?>">

<?php if (is_admin()): ?>
    <nav class="admin-bar" aria-label="Admin">
        <span class="admin-bar__label">Admin</span>
        <?php foreach ($adminLinks as [$path, $label]): ?>
            <a class="admin-bar__link" href="<?= e(url($path)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>

<nav class="bottom-nav bottom-nav--six" aria-label="Main">
    <?php foreach ($tabs as [$path, $label, $icon, $folders]): ?>
        <?php $active = nav_is_active($currentPath, $folders); ?>
        <a href="<?= e(url($path)) ?>"
           class="bottom-nav__item<?= $active ? ' is-active' : '' ?>"
           <?= $active ? 'aria-current="page"' : '' ?>>
            <span class="bottom-nav__icon" aria-hidden="true"><?= $icon ?></span>
            <span class="bottom-nav__label"><?= e($label) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
