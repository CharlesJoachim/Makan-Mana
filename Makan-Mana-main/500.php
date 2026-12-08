<?php
/*
 * 500.php - friendly "something went wrong" page.
 * ----------------------------------------------
 * Shown by the error handlers in includes/bootstrap.php (uncaught exception
 * or PHP fatal error) and by Apache (ErrorDocument 500).
 *
 * It must work even when the app is broken (database down, a bug in a
 * helper), so it does NOT load bootstrap.php, the session or the database.
 * When included by the handler, $errorDetail may hold the real message
 * (only set while APP_DEBUG=1).
 */
if (!headers_sent()) {
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
}
$base        = defined('BASE_URL') ? BASE_URL : '';
$errorDetail = $errorDetail ?? null;
$h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>Something went wrong | Makan Mana?</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= $h($base . '/assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= $h($base . '/assets/css/ui.css') ?>">
</head>
<body>
<div class="app">
    <header class="topbar">
        <span class="topbar__eyebrow">Makan Mana?</span>
    </header>
    <main class="page">
        <section class="error-page">
            <div class="error-page__icon" aria-hidden="true">🍳</div>
            <p class="error-page__code">Error 500</p>
            <h1 class="error-page__title">Something got burnt</h1>
            <p class="error-page__text">
                Our kitchen hit a problem. Please try again in a moment &mdash; your data is safe.
            </p>
            <div class="stack">
                <button type="button" class="btn btn--accent btn--block" onclick="location.reload()">Try again</button>
                <a class="btn btn--secondary btn--block" href="<?= $h($base . '/index.php') ?>">Back to home</a>
            </div>
            <?php if ($errorDetail !== null && $errorDetail !== ''): ?>
                <pre class="error-page__detail"><?= $h($errorDetail) ?></pre>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>
