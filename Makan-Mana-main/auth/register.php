<?php
/*
 * auth/register.php - create a new user account.
 * Flow: show form -> POST -> validate -> INSERT user -> log in -> go back to the
 * page that sent the user to log in ($_SESSION['after_login']) or home.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect('home.php');
}

$errors = [];

if (is_post()) {
    verify_csrf();

    // 1. Read the form
    $fullName = post('full_name');
    $email    = strtolower(post('email'));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // 2. Validate
    validate_required($errors, 'full_name', $fullName, 'Name');
    validate_length($errors, 'full_name', $fullName, 'Name', 2, 80);
    validate_required($errors, 'email', $email, 'Email');
    validate_email($errors, 'email', $email);
    validate_required($errors, 'password', $password, 'Password');
    validate_length($errors, 'password', $password, 'Password', 8, 72);
    if (!isset($errors['password']) && $password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // 3. Brute-force limit: 10 failed sign-ups per IP address in 15 minutes
    //    (stops scripts guessing which emails already have an account).
    $throttleKey = 'register:' . client_ip();
    if (throttle_blocked($throttleKey, 10)) {
        http_response_code(429);
        $minutes = throttle_minutes_left($throttleKey, 10);
        $errors = ['register' => "Too many attempts. Please wait $minutes minute"
            . ($minutes === 1 ? '' : 's') . ' and try again.'];
    }

    // 4. Email must not be used already
    if (!$errors) {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE LOWER(email) = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn()) {
            $errors['email'] = 'This email already has an account. Try logging in.';
        }
    }
    if ($errors && !isset($errors['register'])) {
        throttle_hit($throttleKey);
    }

    // 5. Save and log in (new accounts are always role "user")
    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?) RETURNING user_id'
        );
        $stmt->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT)]);
        login_user((int) $stmt->fetchColumn());
        flash('success', 'Welcome to Makan Mana, ' . $fullName . '!');

        // Same as auth/login.php: go back to the page the user wanted first
        // (e.g. group/join.php after scanning an invite QR). Only our own paths
        // are allowed, so nobody can send a new user off to another website.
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

$pageTitle = 'Create account';
$eyebrow = 'Join the gang';
require __DIR__ . '/../includes/header.php';
?>

<form method="post" class="stack" novalidate>
    <?= csrf_field() ?>
    <?= field_error($errors, 'register') ?>

    <div class="field">
        <label for="full_name">Name</label>
        <input class="input" id="full_name" name="full_name" value="<?= old('full_name') ?>" autocomplete="name" required>
        <?= field_error($errors, 'full_name') ?>
    </div>

    <div class="field">
        <label for="email">Email</label>
        <input class="input" type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required>
        <?= field_error($errors, 'email') ?>
    </div>

    <div class="field">
        <label for="password">Password <span class="muted">(at least 8 characters)</span></label>
        <input class="input" type="password" id="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
        <?= field_error($errors, 'password') ?>
    </div>

    <div class="field">
        <label for="confirm_password">Confirm password</label>
        <input class="input" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
        <?= field_error($errors, 'confirm_password') ?>
    </div>

    <button type="submit" class="btn btn--primary btn--block">Create account</button>
    <p class="muted text-center">Already have an account? <a href="<?= e(url('auth/login.php')) ?>">Log in</a></p>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
