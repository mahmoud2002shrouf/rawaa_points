#!/bin/sh
# Runs on every container start, before the main process. Any failure stops the container.
set -e

cd "$APP_BASE_DIR"

# Only the web container changes the database.
if [ "$RAWAA_BOOTSTRAP" = "true" ]; then
    php artisan migrate --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize

if [ "$RAWAA_BOOTSTRAP" = "true" ]; then
    php artisan rawaa:ensure-admin
fi
