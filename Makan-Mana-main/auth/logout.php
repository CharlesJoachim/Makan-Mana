<?php
/*
 * auth/logout.php - log out (POST only, with CSRF token, so a link on
 * another website cannot log the user out).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if (!is_post()) {
    redirect('home.php');
}
verify_csrf();

logout_user();
flash('info', 'You have logged out. See you at the next makan!');
redirect('auth/login.php');
