#!/bin/sh
set -e

# Laravel writes its caches here; in the container they are empty tmpfs mounts.
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

if [ "$1" = "php-fpm" ]; then
    # First start: create the database and load the starting data.
    # Later starts: apply any new migrations.
    if [ ! -s "$DB_DATABASE" ]; then
        echo "Creating the database at $DB_DATABASE"
        touch "$DB_DATABASE"
        php artisan migrate --seed --force
    else
        php artisan migrate --force
    fi
fi

# Settings come from the environment at run time, so cache them now.
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
