<?php
/*
 * database/migrate.php  -  set up the Supabase database from the command line.
 *
 *   php database/migrate.php              run new migrations (database/migrations/*.sql)
 *   php database/migrate.php --seed       ...and then new seed files (database/seeds/*.sql)
 *   php database/migrate.php --status     test the connection and count rows per table
 *   php database/migrate.php --fresh --yes  DELETE all app tables, then migrate + seed again
 *
 * Each .sql file runs inside a transaction (all or nothing) and is recorded
 * in the schema_migrations table, so it never runs twice.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this from the command line: php database/migrate.php');
}

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/db.php';

$args = array_slice($argv, 1);
$has = fn(string $flag) => in_array($flag, $args, true);

// Tables in "drop" order (children first). Used by --fresh and --status.
$appTables = [
    'visit_reviews', 'swipes', 'session_participants', 'swipe_sessions',
    'signature_dishes', 'opening_hours', 'food_spot_dietary', 'food_spots', 'cuisines',
    'group_members', 'friend_groups', 'user_dietary', 'dietary_options', 'users',
];

try {
    $pdo = db();
    echo 'Connected to ' . db_settings()['host'] . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Connection failed: ' . $e->getMessage() . "\n");
    exit(1);
}

// --status: show row counts and stop.
if ($has('--status')) {
    foreach (array_reverse($appTables) as $table) {
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            printf("  %-22s %5d rows\n", $table, $count);
        } catch (PDOException $e) {
            printf("  %-22s (missing)\n", $table);
        }
    }
    exit(0);
}

// --fresh: drop everything first (only with --yes, to avoid accidents).
if ($has('--fresh')) {
    if (!$has('--yes')) {
        fwrite(STDERR, "--fresh deletes ALL data. Run again with --fresh --yes to confirm.\n");
        exit(1);
    }
    echo "Dropping all app tables...\n";
    $pdo->exec('DROP VIEW IF EXISTS food_spot_ratings');
    foreach ($appTables as $table) {
        $pdo->exec("DROP TABLE IF EXISTS $table CASCADE");
    }
    $pdo->exec('DROP TABLE IF EXISTS schema_migrations');
    $pdo->exec('DROP FUNCTION IF EXISTS set_updated_at() CASCADE');
}

// Table that remembers which files have already been run.
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    filename    VARCHAR(200) PRIMARY KEY,
    applied_at  TIMESTAMPTZ  NOT NULL DEFAULT now()
)');
$pdo->exec('ALTER TABLE schema_migrations ENABLE ROW LEVEL SECURITY');

/** Run every not-yet-applied .sql file in a folder, in name order. */
function run_folder(PDO $pdo, string $folder): void
{
    $files = glob(__DIR__ . "/$folder/*.sql");
    sort($files);
    foreach ($files as $path) {
        $name = $folder . '/' . basename($path);
        $check = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE filename = ?');
        $check->execute([$name]);
        if ($check->fetchColumn()) {
            echo "  skip  $name (already applied)\n";
            continue;
        }
        $pdo->beginTransaction();
        try {
            $pdo->exec(file_get_contents($path)); // a whole file of SQL statements
            $pdo->prepare('INSERT INTO schema_migrations (filename) VALUES (?)')->execute([$name]);
            $pdo->commit();
            echo "  done  $name\n";
        } catch (Throwable $e) {
            $pdo->rollBack();
            fwrite(STDERR, "  FAILED $name: " . $e->getMessage() . "\n");
            exit(1);
        }
    }
}

echo "Migrations:\n";
run_folder($pdo, 'migrations');

if ($has('--seed') || $has('--fresh')) {
    echo "Seeds:\n";
    run_folder($pdo, 'seeds');
}

echo "Finished.\n";
