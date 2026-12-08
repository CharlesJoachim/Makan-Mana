<?php
/*
 * auth/login.php - log in with email + password.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect('home.php');
}

$errors = [];

if (is_post()) {
    verify_csrf();

    $email    = strtolower(post('email'));
    $password = $_POST['password'] ?? '';

    validate_required($errors, 'email', $email, 'Email');
    validate_required($errors, 'password', $password, 'Password');

    // Brute-force limit: 5 wrong passwords per email + IP address in 15 minutes,
    // plus 20 per email from any IP (so changing IP does not help much).
    $pairKey  = 'login:' . $email . '|' . client_ip();
    $emailKey = 'login-email:' . $email;
    if (!$errors && (throttle_blocked($pairKey, 5) || throttle_blocked($emailKey, 20))) {
        http_response_code(429);
        $minutes = max(throttle_minutes_left($pairKey, 5), throttle_minutes_left($emailKey, 20));
        $errors['login'] = "Too many failed attempts. Please wait $minutes minute"
            . ($minutes === 1 ? '' : 's') . ' and try again.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT user_id, full_name, password_hash FROM users WHERE LOWER(email) = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Check against a dummy hash when the email is unknown, so both cases take
        // the same time. Same message for both (don't reveal which accounts exist).
        $hash = $user ? $user['password_hash'] : '$2y$10$JKTSt7TCVerrLsOmY0fpae84TmFCTlg/DZnCjetVi3cQuTfGe.N8W';
        if (!password_verify($password, $hash) || !$user) {
            throttle_hit($pairKey);
            throttle_hit($emailKey);
            $errors['login'] = 'Invalid email or password.';
        } else {
            throttle_clear($pairKey);
            throttle_clear($emailKey);
            login_user((int) $user['user_id']);
            flash('success', 'Welcome back, ' . $user['full_name'] . '!');

            // Go back to the page the user wanted before logging in (only our own paths).
            $next = $_SESSION['after_login'] ?? null;
            unset($_SESSION['after_login']);
            if (is_string($next)
                && strpos($next, BASE_URL . '/') === 0
                && strpos($next, '//') !== 0
                && strpbrk($next, "\\\r\n") === false) {
                header('Location: ' . $next);
                exit;
            }
            redirect('home.php');
        }
    }
}

$pageTitle = 'Log in';
$eyebrow = 'Makan Mana?';
require __DIR__ . '/../includes/header.php';
?>

<p class="lead">Can't decide where to eat? Swipe with your friends until it's a match.</p>

<form method="post" class="stack" novalidate>
    <?= csrf_field() ?>
    <?= field_error($errors, 'login') ?>

    <div class="field">
        <label for="email">Email</label>
        <input class="input" type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required>
        <?= field_error($errors, 'email') ?>
    </div>

    <div class="field">
        <label for="password">Password</label>
        <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
        <?= field_error($errors, 'password') ?>
    </div>

    <button type="submit" class="btn btn--primary btn--block">Log in</button>
    <p class="muted text-center">New here? <a href="<?= e(url('auth/register.php')) ?>">Create an account</a></p>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
