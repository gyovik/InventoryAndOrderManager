# =============================================================================
# PHP-FPM image for the Laravel API (api/ folder)
#
# Used by the "api" service in docker-compose.yml. It only runs PHP code:
# Nginx (separate container) receives the HTTP requests and forwards the PHP
# ones to this container on port 9000 (FastCGI).
#
# The application code is NOT copied into the image. Compose mounts ./api to
# /var/www/html as a volume, so code changes show up without a rebuild.
# Rebuild the image only when this file changes:
#   docker compose build api
# =============================================================================

# Base image: official PHP 8.4 with FPM (Debian based).
# It already contains the extensions Laravel needs by default
# (ctype, fileinfo, mbstring, openssl, pdo, tokenizer, xml, curl).
FROM php:8.4-fpm

# System packages (installed with apt, not PHP packages):
#   git, unzip        - Composer uses them to download and unpack packages
#   libpq-dev         - PostgreSQL client library, needed to BUILD pdo_pgsql
#   postgresql-client - psql, pg_dump (handy for debugging inside the container)
#   libzip-dev        - needed to BUILD the zip extension
#   libicu-dev        - needed to BUILD the intl extension
# --no-install-recommends keeps the image small.
# The last rm deletes the apt package lists so they don't stay in the layer.
# Everything is in one RUN, so it creates one layer (and update + install
# can never get out of sync in the build cache).
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip \
        libpq-dev postgresql-client \
        libzip-dev libicu-dev \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions:
#   pdo_pgsql - PostgreSQL driver for Laravel (DB_CONNECTION=pgsql)
#   pcntl     - process control; required by Laravel Horizon and queue workers
#   zip       - used by Composer and by many packages
#   intl      - internationalisation (number/date formatting, used by Filament etc.)
#   bcmath    - exact decimal arithmetic (prices, stock calculations)
#   redis     - Redis client for cache and queue (REDIS_CLIENT=phpredis).
#               It is not bundled with PHP, so it comes from PECL and must be
#               enabled separately.
# -j"$(nproc)" compiles on all CPU cores.
RUN docker-php-ext-install -j"$(nproc)" pdo_pgsql pcntl zip intl bcmath \
    && pecl install redis \
    && docker-php-ext-enable redis

# Composer: copy the single executable from the official composer:2 image
# at build time. It is part of this image, nothing is downloaded at runtime.
# Use it inside the container:
#   docker compose exec api composer install
# (pin a version, e.g. composer:2.8, for reproducible builds)
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Working directory for all later commands, and for "docker compose exec".
# This is where Compose mounts ./api.
WORKDIR /var/www/html

# Not set here on purpose (the base image already handles them):
#   - EXPOSE / CMD: php:fpm listens on port 9000 and starts php-fpm by default.
#   - Laravel settings (QUEUE_CONNECTION, DB_HOST, REDIS_HOST ...): these belong
#     in api/.env or in the "environment:" section of docker-compose.yml,
#     not in the image.
#
# Known limitation: the container runs as root, so files created inside it
# (e.g. by "artisan make:...") are owned by root on the mounted folder.
# If this causes permission problems, add a user with your UID here.
