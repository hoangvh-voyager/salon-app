#!/bin/sh
# Runs before every container of the image. The web container (the default
# command) also migrates the database; queue and scheduler containers only
# warm the caches.
set -e

cd /var/www/html

if [ -z "$APP_KEY" ]; then
    if [ "$1" = "apache2-foreground" ]; then
        echo "APP_KEY is empty. Generate one with:" >&2
        echo "  docker compose -f docker/compose.yaml run --rm app php artisan key:generate --show" >&2
        echo "and put it in docker/.env." >&2
        exit 1
    fi

    # One-off commands such as key:generate run without caches.
    exec docker-php-entrypoint "$@"
fi

if [ "$1" = "apache2-foreground" ]; then
    php artisan storage:link --force > /dev/null 2>&1 || true

    if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
        php artisan migrate --force --no-interaction
    fi
fi

php artisan optimize --no-interaction > /dev/null

# Caches written as root above must stay writable for Apache (www-data).
chown -R www-data:www-data storage bootstrap/cache 2> /dev/null || true

exec docker-php-entrypoint "$@"
