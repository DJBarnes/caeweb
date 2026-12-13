# syntax=docker/dockerfile:1

# ---- base: PHP-FPM on Alpine ------------------------------------------------
FROM php:8.4-fpm-alpine AS base

# fcgi provides cgi-fcgi, used by the health check.
RUN apk add --no-cache fcgi \
    && docker-php-ext-install opcache \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /var/www/html

# ---- build: Composer dependencies --------------------------------------------
FROM base AS build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi

# ---- test: adds dev dependencies and runs the test suite --------------------
FROM build AS test
RUN composer install --prefer-dist --no-interaction --no-scripts \
    && php artisan package:discover --ansi
CMD ["php", "vendor/bin/phpunit"]

# ---- app: the PHP runtime image (the default target) ------------------------
FROM base AS app

ENV APP_NAME="CAE Web" \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/caeweb.sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync

# The code belongs to root, so the app can read it but not change it.
# The database lives in /data, a volume the app user owns.
COPY --from=build /var/www/html /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod -R a+rX /var/www/html \
    && mkdir /data && chown www-data:www-data /data

USER www-data
ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]

# ---- web: nginx serving the static files and passing the rest to PHP --------
FROM nginx:1.30-alpine AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /var/www/html/public /var/www/html/public
