<?php
/*
 * includes/header.php  (presentation tier - top of every page)
 * -----------------------------------------------------------
 * Set these variables BEFORE including this file:
 *     $pageTitle   = 'Weekend Lunch Gang';   // browser tab + big heading (optional heading)
 *     $eyebrow     = 'Your group';           // small grey text in the top bar (optional)
 *     $backUrl     = 'group/index.php';      // shows a "<" back arrow (optional)
 *     $showHeading = false;                  // hide the big <h1> if the page prints its own
 *     $extraCss    = ['assets/css/map.css']; // extra stylesheets (optional)
 * Then:
 *     require __DIR__ . '/../includes/header.php';
 *     ... page HTML ...
 *     require __DIR__ . '/../includes/footer.php';
 */
$pageTitle   = $pageTitle ?? APP_NAME;
$eyebrow     = $eyebrow ?? '';
$backUrl     = $backUrl ?? null;
$showHeading = $showHeading ?? true;
$extraCss    = $extraCss ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f07b3f">
    <!-- Installable app (PWA): manifest + icons + iOS home-screen tags -->
    <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
    <link rel="icon" href="<?= e(url('assets/icons/favicon-32.png')) ?>" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="<?= e(url('assets/icons/apple-touch-icon.png')) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Makan Mana">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <script src="<?= e(url('assets/js/pwa.js')) ?>" data-sw="<?= e(url('sw.js')) ?>" data-scope="<?= e(url('')) ?>" defer></script>
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
    <?php foreach ($extraCss as $css): ?>
        <link rel="stylesheet" href="<?= e(url($css)) ?>">
    <?php endforeach; ?>
</head>
<body>
<div class="app">
    <header class="topbar">
        <?php if ($backUrl): ?>
            <a class="topbar__back" href="<?= e(url($backUrl)) ?>" aria-label="Back">&#8249;</a>
        <?php endif; ?>
        <span class="topbar__eyebrow"><?= e($eyebrow !== '' ? $eyebrow : APP_NAME) ?></span>
        <?php if (is_logged_in()): ?>
            <form class="topbar__logout" method="post" action="<?= e(url('auth/logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="link-button">Log out</button>
            </form>
        <?php endif; ?>
    </header>

    <main class="page">
        <?php foreach (get_flashes() as $flash): ?>
            <div class="flash flash--<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>

        <?php if ($showHeading): ?>
            <h1 class="page-title"><?= e($pageTitle) ?></h1>
        <?php endif; ?>
