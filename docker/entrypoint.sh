#!/bin/sh
set -e

echo "Faro Store [${APP_PROFILE:-vulnerable}] — waiting for the database..."
tries=0
until php -r 'try { new PDO("mysql:host=" . getenv("DB_HOST") . ";port=" . getenv("DB_PORT") . ";dbname=" . getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); } catch (Throwable $e) { exit(1); }' 2>/dev/null; do
    tries=$((tries + 1))
    if [ "$tries" -gt 60 ]; then
        echo "The database did not respond in time." >&2
        exit 1
    fi
    sleep 2
done

needs_seed=0
if ! php -r 'try { $pdo = new PDO("mysql:host=" . getenv("DB_HOST") . ";port=" . getenv("DB_PORT") . ";dbname=" . getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); $n = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(); exit($n > 0 ? 0 : 1); } catch (Throwable $e) { exit(1); }' 2>/dev/null; then
    needs_seed=1
fi

if [ "$needs_seed" = "1" ]; then
    echo "Initializing schema and seed data..."
    php bin/console.php reset
fi

mkdir -p /var/www/html/public/uploads/imports /var/www/html/public/uploads/products /var/www/html/storage/imports
chown -R www-data:www-data /var/www/html/public/uploads /var/www/html/storage

exec apache2-foreground
