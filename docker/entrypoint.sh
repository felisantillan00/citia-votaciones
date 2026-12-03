#!/bin/sh
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "ERROR: falta la variable APP_KEY. Generá una con:  php artisan key:generate --show"
    exit 1
fi

# En el contenedor los datos tienen que ir a una base externa: un archivo SQLite
# dentro de la imagen se pierde en cada despliegue.
case "$DB_CONNECTION" in
    mysql|mariadb|pgsql) ;;
    *)
        echo "ERROR: falta configurar la base de datos (DB_CONNECTION vale '${DB_CONNECTION:-vacío}')."
        echo "Cargá DB_CONNECTION=mysql y las variables DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME y DB_PASSWORD."
        exit 1
        ;;
esac
if [ -z "$DB_HOST" ] || [ -z "$DB_DATABASE" ] || [ -z "$DB_USERNAME" ]; then
    echo "ERROR: faltan variables de la base: DB_HOST, DB_DATABASE o DB_USERNAME están vacías."
    exit 1
fi

# Railway (y otros hostings) indican el puerto en $PORT. Con Docker Compose queda en 80.
PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:clear >/dev/null

# Espera a que la base acepte conexiones reintentando las migraciones (hasta ~2 minutos).
i=0
until php artisan migrate --force; do
    i=$((i+1))
    if [ "$i" -ge 40 ]; then
        echo "ERROR: no se pudo conectar a la base de datos. Revisá las variables DB_*."
        exit 1
    fi
    echo "Base de datos no disponible todavía, reintentando ($i)..."
    sleep 3
done

php artisan db:seed --force          # crea el admin inicial sólo si no existe

# Con SEED_DEMO=true carga la convocatoria de prueba (sólo si todavía no hay ninguna).
if [ "$SEED_DEMO" = "true" ]; then
    php artisan db:seed --class=DemoSeeder --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

echo "CITIA Votaciones escuchando en el puerto ${PORT}"
exec "$@"
