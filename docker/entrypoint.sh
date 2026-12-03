#!/bin/sh
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "ERROR: falta APP_KEY en el .env. Generá una con:"
    echo "  docker compose run --rm --no-deps app php artisan key:generate --show"
    exit 1
fi

if [ "$DB_CONNECTION" = "mysql" ]; then
    echo "Esperando a la base de datos ${DB_HOST}:${DB_PORT:-3306}..."
    i=0
    until mysqladmin ping -h"$DB_HOST" -P"${DB_PORT:-3306}" -u"$DB_USERNAME" -p"$DB_PASSWORD" --silent 2>/dev/null; do
        i=$((i+1)); [ $i -gt 60 ] && echo "La base no responde." && exit 1
        sleep 2
    done
fi

php artisan config:clear
php artisan migrate --force
php artisan db:seed --force          # crea el admin inicial sólo si no existe
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
