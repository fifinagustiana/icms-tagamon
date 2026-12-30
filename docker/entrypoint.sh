#!/bin/sh
set -e

PORT="${PORT:-8080}"

# Bind Apache to Railway's dynamic PORT
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure runtime writable directories exist
mkdir -p /var/www/html/storage/app/private/documents \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Wait for MySQL readiness if DB_HOST is set
if [ -n "${DB_HOST}" ]; then
    echo "Waiting for MySQL at ${DB_HOST}:${DB_PORT:-3306}..."
    php -r '
        $host = getenv("DB_HOST");
        $port = getenv("DB_PORT") ?: 3306;
        $db   = getenv("DB_DATABASE");
        $user = getenv("DB_USERNAME");
        $pass = getenv("DB_PASSWORD");
        $max  = 30;
        for ($i = 1; $i <= $max; $i++) {
            try {
                new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 2]);
                fwrite(STDOUT, "MySQL connection ready.\n");
                exit(0);
            } catch (Throwable $e) {
                fwrite(STDOUT, "Waiting for MySQL ({$i}/{$max}): " . $e->getMessage() . "\n");
                sleep(2);
            }
        }
        fwrite(STDERR, "Warning: MySQL did not become ready in time, continuing...\n");
    '
fi

cd /var/www/html

php artisan package:discover --ansi || true
php artisan storage:link || true

# Run schema migrations safely
php artisan migrate --force

# Always ensure streamlined 4-role permissions, 1-step approval workflows, and 4 demo accounts stay synced
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=EnterpriseDemoUserSeeder --force

# Seed initial ICMS demo dataset only when database has no projects yet (or when RUN_SEED=true)
if [ "${RUN_SEED}" = "true" ] || [ "$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); try { echo App\Models\Proyek::count(); } catch (Throwable $e) { echo "0"; }')" = "0" ]; then
    echo "Seeding initial ICMS data..."
    php artisan db:seed --force
fi

# Cache config, routes, and views for production performance
php artisan config:clear || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
