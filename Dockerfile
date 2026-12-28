# Hosting Omakase Insight di Vercel (database MySQL di Railway). Server membaca PORT, bawaan 80.

# 1) Build CSS dan JS (public/build tidak ikut di-commit)
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# 2) Paket PHP tanpa paket dev. Versi PHP dicek di tahap 3, bukan di image composer.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# 3) PHP 8.4 + FrankenPHP (composer.lock butuh PHP 8.4.1 ke atas)
FROM dunglas/frankenphp:1-php8.4-bookworm
RUN docker-php-ext-install pdo_mysql && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /app
COPY --from=vendor /app ./
COPY --from=assets /app/public/build ./public/build
RUN php artisan package:discover --ansi && php artisan view:cache && chmod -R 777 storage bootstrap/cache

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr XDG_CONFIG_HOME=/tmp/caddy-config XDG_DATA_HOME=/tmp/caddy-data
CMD ["sh", "-c", "php artisan optimize; SERVER_NAME=:${PORT:-80} exec frankenphp run --config /etc/caddy/Caddyfile"]
