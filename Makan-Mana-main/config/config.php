<?php
/*
 * config/config.php
 * -----------------
 * Loads settings (mainly the database login) from an env file so that
 * passwords are never written inside the PHP code or committed to git.
 *
 * Where the env file is looked for (first one found wins):
 *   1. The MAKANMANA_ENV_FILE environment variable (handy for testing)
 *   2. ENV_FILE defined in config/config.local.php (copy the .example file)
 *   3. <project root>/.env.supabase
 */

// Absolute path of the project root folder (one level above /config).
define('APP_ROOT', dirname(__DIR__));
define('APP_NAME', 'Makan Mana?');

// Optional per-computer overrides (this file is ignored by git).
if (file_exists(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

/**
 * Read a simple KEY=VALUE env file into an array.
 * Lines starting with # are comments. Quotes around values are removed.
 */
function load_env_file(string $path): array
{
    $values = [];
    if (!is_readable($path)) {
        return $values;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim(preg_replace('/^export\s+/', '', $key));
        $value = trim($value);
        // Remove matching surrounding quotes: "value" or 'value'
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $values[$key] = $value;
    }
    return $values;
}

// Work out which env file to use.
$envFile = getenv('MAKANMANA_ENV_FILE') ?: (defined('ENV_FILE') ? ENV_FILE : APP_ROOT . '/.env.supabase');
define('ENV_FILE_USED', $envFile);

// All settings are stored in this global array. Use env('KEY') to read one.
$GLOBALS['APP_ENV'] = load_env_file($envFile);

/** Get a setting from the env file, else from a real environment variable, else $default. */
function env(string $key, $default = null)
{
    $value = $GLOBALS['APP_ENV'][$key] ?? '';
    if ($value === '') {
        $value = (string) getenv($key);
    }
    return $value === '' ? $default : $value;
}

/*
 * BASE_URL = the URL path where the project lives, e.g.
 *   ""            when using  php -S 0.0.0.0:8000   inside the project folder
 *   "/makan-mana" when the folder is  C:\xampp\htdocs\makan-mana
 * It is detected automatically; set APP_BASE_URL in the env file to override.
 */
function detect_base_url(): string
{
    if (env('APP_BASE_URL') !== null) {
        return rtrim(env('APP_BASE_URL'), '/');
    }
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(APP_ROOT);
    if ($docRoot === false || $appRoot === false) {
        return '';
    }
    $docRoot = str_replace('\\', '/', $docRoot);
    $appRoot = str_replace('\\', '/', $appRoot);
    if (stripos($appRoot, $docRoot) !== 0) {
        return '';
    }
    return rtrim(substr($appRoot, strlen($docRoot)), '/');
}
define('BASE_URL', detect_base_url());

// Malaysia time for all date() calls.
date_default_timezone_set('Asia/Kuala_Lumpur');
