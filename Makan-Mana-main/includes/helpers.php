<?php
/*
 * includes/helpers.php
 * --------------------
 * Small functions used on almost every page.
 */

/** Escape text before printing it in HTML (prevents XSS). Use: <?= e($name) ?> */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Build a link inside the app. url('group/view.php?id=3') -> /makan-mana/group/view.php?id=3 */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Full absolute URL (with http://host) - used for invite links / QR codes. */
function absolute_url(string $path = ''): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . url($path);
}

/** Send the browser to another page and stop the script. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** True when the current request is a form submission (POST). */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Read a trimmed text value from $_POST (or '' if missing). */
function post(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}

/** Read a value from the query string, e.g. get('id'). */
function get(string $key): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : '';
}

/** Re-fill a form field after a failed submit: value="<?= old('email') ?>" */
function old(string $key, string $default = ''): string
{
    return e(isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : $default);
}

/** For AJAX endpoints (e.g. match polling): print JSON and stop. */
function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/** Show a food spot price range number (1-3) as text, e.g. 2 -> "$$ (RM10-25)". */
function price_label(int $range): string
{
    $labels = [1 => '$ (under RM10)', 2 => '$$ (RM10-25)', 3 => '$$$ (above RM25)'];
    return $labels[$range] ?? '-';
}

/** First letter(s) of a name, used when a user has no avatar photo. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
}
