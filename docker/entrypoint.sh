#!/bin/sh

set -e
cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

mkdir -p /var/www/data
touch /var/www/data/database.sqlite
chown -R www-data:www-data /var/www/data storage bootstrap/cache

php artisan migrate --force

exec "$@"