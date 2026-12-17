<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

require_once BASE_PATH . '/database/seed.php';

use Faro\Database;

function schema_statements(): array
{
    $sql = (string) file_get_contents(BASE_PATH . '/database/schema.sql');
    $parts = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];
    return array_values(array_filter(array_map('trim', $parts), static fn ($s) => $s !== ''));
}

function run_migrate(): void
{
    $pdo = Database::pdo();
    foreach (schema_statements() as $statement) {
        $pdo->exec($statement);
    }
    echo "Schema created.\n";
}

function remove_path(string $path): void
{
    if (is_dir($path)) {
        foreach (scandir($path) ?: [] as $item) {
            if ($item === '.' || $item === '..' || $item === '.gitkeep') {
                continue;
            }
            remove_path($path . '/' . $item);
        }
        @rmdir($path);
        return;
    }
    @unlink($path);
}

function clean_generated(): void
{
    remove_path(config('uploads_dir') . '/imports');
    remove_path(config('uploads_dir') . '/products');
    remove_path(config('storage_dir') . '/imports');
    foreach ([
        config('uploads_dir') . '/imports',
        config('uploads_dir') . '/products',
        config('storage_dir') . '/imports',
    ] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }
    if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
        @chown(config('uploads_dir') . '/imports', 'www-data');
        @chown(config('uploads_dir') . '/products', 'www-data');
        @chown(config('storage_dir') . '/imports', 'www-data');
    }
}

function run_reset(): void
{
    run_migrate();
    seed_database(db());
    clean_generated();
    echo "Database reset with seed data.\n";
}

$command = $argv[1] ?? 'help';
try {
    switch ($command) {
        case 'migrate':
            run_migrate();
            break;
        case 'seed':
            seed_database(db());
            clean_generated();
            echo "Seed data inserted.\n";
            break;
        case 'reset':
            run_reset();
            break;
        case 'status':
            $pdo = db();
            printf(
                "Profile: %s | products: %d | users: %d | orders: %d\n",
                config('profile'),
                (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
                (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
                (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn()
            );
            break;
        default:
            echo "Usage: php bin/console.php [migrate|seed|reset|status]\n";
            echo "  reset   Drops the schema, recreates it and loads the seed data.\n";
            echo "  migrate Only creates the schema (drops existing tables).\n";
            echo "  seed    Inserts the seed data into an empty schema.\n";
            echo "  status  Shows the active profile and record counts.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
