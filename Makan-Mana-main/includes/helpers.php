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

/**
 * A food emoji for a spot that has no photo, picked from its name and cuisine
 * (e.g. "Pizza Hut" -> pizza, "KFC" -> chicken). Keep in step with
 * spotEmoji() in assets/js/swipe.js.
 */
function spot_emoji(string $name, string $cuisine = ''): string
{
    $byName = [
        '/roti|mamak|kandar|malabar/i'       => "\u{1FAD3}", // flatbread (roti canai)
        '/pizza|domino/i'                    => "\u{1F355}", // pizza
        '/kfc|chicken|marrybrown|texas/i'    => "\u{1F357}", // chicken leg
        '/mcdonald|burger/i'                 => "\u{1F354}", // burger
        '/sushi|japan/i'                     => "\u{1F363}", // sushi
        '/tealive|mixue|boba|bubble|tea\b/i' => "\u{1F9CB}", // bubble tea
        '/steamboat|hotpot/i'                => "\u{1F372}", // hot pot
        '/coffee|kopi|cafe/i'                => "\u{2615}",  // coffee
        '/cake|recipe/i'                     => "\u{1F370}", // cake
    ];
    foreach ($byName as $pattern => $emoji) {
        if (preg_match($pattern, $name)) {
            return $emoji;
        }
    }
    $byCuisine = [
        'Malay' => "\u{1F35B}", 'Chinese' => "\u{1F35C}", 'Indian / Mamak' => "\u{1F35B}",
        'Fast Food' => "\u{1F354}", 'Japanese' => "\u{1F363}", 'Thai' => "\u{1F35C}",
        'Cafe' => "\u{2615}", 'Dessert & Drinks' => "\u{1F367}",
    ];
    return $byCuisine[$cuisine] ?? "\u{1F35C}"; // default: noodle bowl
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
