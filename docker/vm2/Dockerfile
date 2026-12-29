# Step 1: download the PHP libraries
FROM composer:2 AS libraries
WORKDIR /app
COPY private/composer.json private/composer.lock ./
RUN composer install --no-dev --no-interaction --optimize-autoloader --ignore-platform-reqs

# Step 2: the backend itself
FROM php:8.2-fpm-alpine
RUN docker-php-ext-install pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /var/www/html
COPY api ./api
COPY --from=libraries /app/vendor ./private/vendor
