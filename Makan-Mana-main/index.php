<?php
/*
 * index.php - entry point. Logged in -> home, otherwise -> login page.
 */
require_once __DIR__ . '/includes/bootstrap.php';

redirect(is_logged_in() ? 'home.php' : 'auth/login.php');
