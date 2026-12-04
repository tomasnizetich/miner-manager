#!/bin/sh
set -e
cd /var/www/html

# The SQLite database lives in a named volume (database/data)
mkdir -p database/data storage/app/private storage/app/public
[ -f database/data/database.sqlite ] || touch database/data/database.sqlite
chown -R www-data:www-data database/data storage

if [ ! -f .env ]; then
    cp .env.example .env
    echo "DB_DATABASE=/var/www/html/database/data/database.sqlite" >> .env
    php artisan key:generate --force
fi

php artisan migrate --force

# Demo data the first time only (demo@example.com / password)
if [ ! -f database/data/.seeded ]; then
    php artisan db:seed --force
    touch database/data/.seeded
fi

touch /tmp/app-ready
exec "$@"
