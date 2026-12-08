<?php
/*
 * includes/csrf.php
 * -----------------
 * CSRF protection: every POST form must carry a secret token that only
 * our own pages know. This stops other websites submitting forms as the user.
 *
 * In a form:        <?= csrf_field() ?>
 * When handling it: verify_csrf();   (stops the request if the token is wrong)
 * For fetch()/AJAX: send the token in a POST field named "csrf_token".
 */

/** Get (or create) this session's token. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to paste inside every <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/** Check the submitted token. Shows an error page if it does not match. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your form expired. Please go back, refresh the page and try again.');
    }
}
