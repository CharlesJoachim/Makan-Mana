<?php
/*
 * includes/auth.php
 * -----------------
 * Login state is kept in the PHP session: $_SESSION['user_id'].
 *
 * At the top of a page that needs login:   require_login();
 * At the top of an admin-only page:        require_admin();
 * Get the logged-in user's row:            $me = current_user();
 */

/** The logged-in user as an array (or null if nobody is logged in). */
function current_user(): ?array
{
    static $user = false; // cache: only query the database once per request
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['user_id'])) {
        $stmt = db()->prepare('SELECT user_id, full_name, email, role, avatar_path FROM users WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if ($user === null) {
            unset($_SESSION['user_id']); // account was deleted
        }
    }
    return $user;
}

function current_user_id(): ?int
{
    $user = current_user();
    return $user ? (int) $user['user_id'] : null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

/** Send guests to the login page (and come back here afterwards). */
function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? null;
        flash('info', 'Please log in first.');
        redirect('auth/login.php');
    }
}

/** Only admins may continue; everyone else gets "403 Forbidden". */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Sorry, only admins can open this page.');
    }
}

/** Mark the user as logged in. */
function login_user(int $userId): void
{
    session_regenerate_id(true); // new session id after login (stops session fixation)
    unset($_SESSION['csrf_token']); // and a fresh CSRF token for the logged-in session
    $_SESSION['user_id'] = $userId;
    $_SESSION['last_seen'] = time();
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/**
 * Called by bootstrap.php on every request: a logged-in user who has not
 * opened any page for SESSION_IDLE_SECONDS is logged out.
 * (Pages that poll in the background, like the swipe lobby, count as activity.)
 */
function enforce_session_idle_timeout(): void
{
    $now = time();
    $lastSeen = $_SESSION['last_seen'] ?? null;
    if (!empty($_SESSION['user_id']) && is_int($lastSeen) && $now - $lastSeen > SESSION_IDLE_SECONDS) {
        logout_user();
        flash('info', 'You were logged out after a while without activity. Please log in again.');
    }
    $_SESSION['last_seen'] = $now;
}

/* ------------------------------------------------------------------
 * Brute-force throttling for login / register.
 * ------------------------------------------------------------------
 * Failed attempts are counted in small files in the server's temp folder
 * (no database table needed, and clearing the browser cookie does not
 * reset the count). Each "bucket" is a key such as "login:email|ip" and
 * holds the times of recent failures. Example:
 *
 *     $key = 'login:' . $email . '|' . client_ip();
 *     if (throttle_blocked($key, 5, 900)) { ...show "try again later"... }
 *     ...on failure:  throttle_hit($key);
 *     ...on success:  throttle_clear($key);
 */

const THROTTLE_WINDOW = 15 * 60; // seconds (15 minutes)

/**
 * The visitor's IP address. On Render, Apache only sees Render's proxy
 * (a private address), so the real IP is taken from X-Forwarded-For.
 * We read it from the right (the entry added by the proxy, which the
 * visitor cannot fake) and skip private proxy addresses.
 */
function client_ip(): string
{
    $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $isPublic = function (string $ip): bool {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    };
    if ($isPublic($remote) || empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $remote; // no proxy in front (e.g. the Windows installer / localhost)
    }
    $hops = array_reverse(array_map('trim', explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])));
    foreach ($hops as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            break; // garbage: stop trusting the header here
        }
        if ($isPublic($ip)) {
            return $ip;
        }
    }
    return $remote;
}

/** File that stores one bucket (the key is hashed, so emails are not written to disk). */
function throttle_file(string $key): string
{
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'makanmana-throttle';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
}

/** Read + rewrite a bucket while holding a lock. $change gets the recent failure times. */
function throttle_update(string $key, ?callable $change): array
{
    $file = throttle_file($key);
    $fh = @fopen($file, 'c+');
    if ($fh === false) {
        return []; // temp folder not writable: never lock people out because of that
    }
    flock($fh, LOCK_EX);
    $times = json_decode((string) stream_get_contents($fh), true);
    $since = time() - THROTTLE_WINDOW;
    $times = array_values(array_filter(is_array($times) ? $times : [], function ($t) use ($since) {
        return is_int($t) && $t > $since;
    }));
    if ($change !== null) {
        $times = $change($times);
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($times));
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    if ($change !== null && !$times) {
        @unlink($file);
    }
    return $times;
}

/** True if this bucket already has $max failures inside the window. */
function throttle_blocked(string $key, int $max): bool
{
    return count(throttle_update($key, null)) >= $max;
}

/** Minutes until the bucket drops below $max failures again (for the error message). */
function throttle_minutes_left(string $key, int $max): int
{
    $times = throttle_update($key, null);
    if (count($times) < $max) {
        return 0;
    }
    sort($times);
    $freedAt = $times[count($times) - $max] + THROTTLE_WINDOW;
    return max(1, (int) ceil(($freedAt - time()) / 60));
}

/** Record one failed attempt. */
function throttle_hit(string $key): void
{
    throttle_update($key, function (array $times) {
        $times[] = time();
        return $times;
    });
}

/** Forget the failures (after a successful login). */
function throttle_clear(string $key): void
{
    throttle_update($key, function () {
        return [];
    });
}
