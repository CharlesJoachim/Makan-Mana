<?php
/*
 * includes/db.php
 * ---------------
 * Data tier connection: one shared PDO object for Supabase PostgreSQL.
 *
 * Usage in any page:
 *     $stmt = db()->prepare('SELECT * FROM food_spots WHERE spot_id = ?');
 *     $stmt->execute([$id]);
 *     $spot = $stmt->fetch();
 *
 * ALWAYS use prepare() + execute() with ? placeholders for user input
 * (this prevents SQL injection). Never paste $_POST values into SQL.
 *
 * PostgreSQL tip: to get the new id after an INSERT use RETURNING, e.g.
 *     INSERT INTO cuisines (name) VALUES (?) RETURNING cuisine_id
 *     $newId = $stmt->fetchColumn();
 */

/**
 * Work out host/port/db/user/password from the env file.
 * Supports SUPABASE_DB_URL (a full connection string) and/or the separate
 * DB_HOST / DB_PORT / DB_NAME / DB_USER / SUPABASE_DB_PASSWORD keys.
 * If both are given, the separate keys win. Example: keep the direct URL
 * but add these two lines to use the IPv4 Session pooler instead:
 *     DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com
 *     DB_USER=postgres.<project-ref>
 */
function db_settings(): array
{
    $settings = [
        'host'     => null,
        'port'     => '5432',
        'dbname'   => 'postgres',
        'user'     => null,
        'password' => env('SUPABASE_DB_PASSWORD', env('DB_PASSWORD')),
    ];

    // postgresql://USER:PASSWORD@HOST:PORT/DBNAME  (the last "@" splits password and host)
    $url = env('SUPABASE_DB_URL', env('DATABASE_URL'));
    if ($url !== null && preg_match('#^postgres(?:ql)?://([^:/]+):(.*)@([^@:/]+)(?::(\d+))?/([^?]+)#', $url, $m)) {
        $settings['user']   = rawurldecode($m[1]);
        $password           = rawurldecode($m[2]);
        $settings['host']   = $m[3];
        $settings['port']   = $m[4] !== '' ? $m[4] : '5432';
        $settings['dbname'] = $m[5];
        // If the URL still contains the placeholder, use the separate password key.
        if ($password !== '' && stripos($password, 'YOUR-PASSWORD') === false) {
            $settings['password'] = $password;
        }
    }

    // Separate keys override the URL (handy to switch to the pooler).
    $settings['host']   = env('DB_HOST', $settings['host']);
    $settings['port']   = env('DB_PORT', $settings['port']);
    $settings['dbname'] = env('DB_NAME', $settings['dbname']);
    $settings['user']   = env('DB_USER', $settings['user']);
    return $settings;
}

/** Return the shared PDO connection (it is created the first time). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    if (!extension_loaded('pdo_pgsql')) {
        throw new RuntimeException('PHP extension pdo_pgsql is not enabled. See README: enable extension=pdo_pgsql in php.ini.');
    }

    $s = db_settings();
    if (empty($s['host']) || empty($s['user']) || $s['password'] === null) {
        throw new RuntimeException('Database settings missing. Create .env.supabase (see .env.example). Looked in: ' . ENV_FILE_USED);
    }

    // sslmode=require: Supabase only accepts encrypted connections.
    // (DB_SSLMODE=disable is only for a local test database without SSL.)
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s;sslmode=%s;connect_timeout=10',
        $s['host'], $s['port'], $s['dbname'], env('DB_SSLMODE', 'require'));

    $pdo = new PDO($dsn, $s['user'], $s['password'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw errors instead of failing silently
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows come back as ['column' => value]
    ]);
    $pdo->exec("SET TIME ZONE 'Asia/Kuala_Lumpur'");
    return $pdo;
}
