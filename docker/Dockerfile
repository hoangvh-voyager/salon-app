# Image to run Salon App on any machine with Docker: Apache + PHP 8.4,
# Composer packages without dev tools, and the built frontend.
# Used by docker/compose.yaml. The development setup is Sail (compose.yaml
# at the repo root); this one is for staging and production.

# 1. PHP packages, without dev dependencies.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# 2. Frontend. Wayfinder reads the database schema while Vite builds, so
# this stage has PHP and Node, and migrates a throwaway SQLite database.
FROM node:22-bookworm-slim AS node
FROM php:8.4-cli-bookworm AS assets
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
WORKDIR /app
COPY --from=vendor /app /app
RUN cp .env.example .env \
    && php artisan key:generate --no-interaction \
    && touch database/database.sqlite \
    && php artisan migrate --force --no-interaction \
    && npm ci --no-audit --no-fund \
    && npm run build

# 3. What runs: Apache with mod_php.
FROM php:8.4-apache-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl opcache pcntl \
    && apt-get purge -y --auto-remove libicu-dev \
    && apt-get install -y --no-install-recommends libicu72 \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-salon.ini"
COPY docker/entrypoint.sh /usr/local/bin/salon-entrypoint

WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app /var/www/html
COPY --from=assets --chown=www-data:www-data /app/public/build /var/www/html/public/build

RUN chmod +x /usr/local/bin/salon-entrypoint \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["salon-entrypoint"]
CMD ["apache2-foreground"]
