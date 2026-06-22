#!/bin/sh
set -e

echo "=== Laravel Container Startup ==="

# Create required directories
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# Fix permissions
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true

# Run migrations
echo "Running migrations..."
php artisan migrate --force

# Generate key only if APP_KEY is NOT set in environment
if [ -z "$APP_KEY" ]; then
    echo "Generating APP_KEY..."
    php artisan key:generate
fi

echo "=== Starting server ==="
exec "$@"