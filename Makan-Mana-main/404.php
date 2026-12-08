<?php
/*
 * 404.php - friendly "page not found" page.
 * ----------------------------------------
 * Apache shows it for any missing URL (ErrorDocument 404 in
 * deploy/apache-makanmana.conf). Pages can also show it themselves:
 *     require __DIR__ . '/../404.php'; exit;
 */
require_once __DIR__ . '/includes/bootstrap.php';

http_response_code(404);

$pageTitle   = 'Page not found';
$eyebrow     = 'Oops';
$showHeading = false;
require __DIR__ . '/includes/header.php';
?>

<section class="error-page">
    <div class="error-page__icon" aria-hidden="true">🥢</div>
    <p class="error-page__code">Error 404</p>
    <h1 class="error-page__title">This plate is empty</h1>
    <p class="error-page__text">
        We couldn't find that page. It may have been moved or deleted, or the link has a typo.
    </p>
    <div class="stack">
        <a class="btn btn--accent btn--block" href="<?= e(url(is_logged_in() ? 'home.php' : 'auth/login.php')) ?>">
            <?= is_logged_in() ? 'Back to home' : 'Go to login' ?>
        </a>
        <button type="button" class="btn btn--secondary btn--block" onclick="history.back()">Go back</button>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
