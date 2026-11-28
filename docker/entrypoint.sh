#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"

# Bind Apache dynamically to Render's assigned PORT
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Default APP_URL to Render's public URL if not explicitly provided
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

# Ensure writable storage and public/storage symlink
mkdir -p \
    /var/www/html/storage/app/public/ticket-attachments \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

php artisan storage:link --force --no-interaction || true

# Cache configuration, routes, and Blade views for production performance
php artisan config:clear --no-interaction || true
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

# Run migrations with retry to tolerate serverless DB cold wake-up (e.g. TiDB Cloud Starter)
echo "[entrypoint] Running database migrations..."
attempt=1
until php artisan migrate --force --no-interaction; do
    if [ "$attempt" -ge 5 ]; then
        echo "[entrypoint] Migration failed after ${attempt} attempts." >&2
        exit 1
    fi
    echo "[entrypoint] Database not ready yet (attempt ${attempt}/5), retrying in 4s..."
    attempt=$((attempt + 1))
    sleep 4
done

# Seed initial Ditjen Kuathan units & accounts on first boot only when users table is empty
if [ "${SEED_ON_BOOT:-false}" = "true" ]; then
    USER_COUNT=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\User::count();
    ')

    if [ "${USER_COUNT}" = "0" ]; then
        echo "[entrypoint] Empty users table detected; seeding initial Ditjen Kuathan data..."
        php artisan db:seed --force --no-interaction
    else
        echo "[entrypoint] Existing users detected (${USER_COUNT}); skipping initial seed."
    fi
fi

echo "[entrypoint] Starting Apache on port ${PORT}..."
exec apache2-foreground
