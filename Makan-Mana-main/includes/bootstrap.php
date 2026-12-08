<?php
/*
 * includes/bootstrap.php
 * ----------------------
 * The FIRST line of every page:
 *     require_once __DIR__ . '/../includes/bootstrap.php';   (pages in a module folder)
 *     require_once __DIR__ . '/includes/bootstrap.php';      (pages in the root folder)
 *
 * It loads the config, starts the session and loads every helper,
 * so each page can use db(), e(), url(), flash(), csrf_field(), require_login() ...
 */

require_once __DIR__ . '/../config/config.php';

/* ---------- Error pages: friendly 500 page (see 500.php) ---------- */

// Keep the page in a buffer so a half-printed page can be swapped for the 500 page.
ob_start();

/**
 * Throw away anything already printed and show the friendly 500 page
 * (or a small JSON error for AJAX calls such as lobby.js / swipe.js).
 * $detail (the real error) is only shown while APP_DEBUG=1.
 */
function show_error_page(string $detail = ''): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $isAjax = ($_POST['ajax'] ?? '') === '1'
        || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
        || strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false;
    $message = 'Something went wrong. Please try again in a moment.';

    if ($isAjax) {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json');
        }
        echo json_encode(['ok' => false, 'message' => $message]);
        return;
    }
    $errorDetail = env('APP_DEBUG', '1') === '1' ? $detail : null;
    require APP_ROOT . '/500.php';
}

// PHP fatal errors (out of memory, calling a missing function...) cannot be
// caught with try/catch; this runs at the very end of the request instead.
register_shutdown_function(function () {
    $error = error_get_last();
    $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    if ($error !== null && in_array($error['type'], $fatal, true)) {
        show_error_page($error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
    }
});

/*
 * If any error is not caught (e.g. the database is down), show the friendly
 * 500 page instead of a scary PHP error. The real message is shown while
 * APP_DEBUG=1 (default, useful during development) and written to the PHP
 * error log.
 */
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    show_error_page($e->getMessage());
});

/*
 * Session setup (login state lives in $_SESSION).
 *  - HttpOnly: JavaScript cannot read the cookie (an XSS bug cannot steal it).
 *  - SameSite=Lax: other websites cannot send it with their form POSTs.
 *  - Secure: only sent over HTTPS. On Render, HTTPS ends at Render's proxy and
 *    Apache sees plain HTTP, so we also trust the X-Forwarded-Proto header.
 *    (Faking that header on plain HTTP only stops your own cookie being sent.)
 *  - strict_mode: PHP refuses session ids it did not create (no fixation).
 *  - Idle timeout: see SESSION_IDLE_SECONDS and enforce_session_idle_timeout().
 */
define('SESSION_IDLE_SECONDS', 60 * 60); // log out after 60 minutes without any request

$isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
// Keep session files at least as long as the idle timeout (PHP's default is only 24 min).
ini_set('session.gc_maxlifetime', (string) (SESSION_IDLE_SECONDS + 300));
session_set_cookie_params([
    'lifetime' => 0,          // until the browser closes
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/auth.php';

enforce_session_idle_timeout();
