#!/bin/sh
# Script de arranque del contenedor "app".
# Es seguro ejecutarlo en cada reinicio: NUNCA borra datos.
set -e
cd /var/www/html

# 1) Crear .env a partir del ejemplo si no existe.
[ -f .env ] || cp .env.example .env

# 2) Generar claves solo si están vacías (APP_KEY y secreto JWT).
#    Si vienen como variables de entorno desde compose, se respetan.
if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force
fi
if [ -z "$JWT_SECRET" ] && ! grep -q '^JWT_SECRET=.\+' .env; then
  php artisan jwt:secret --force
fi

# 3) Esperar a que MySQL acepte conexiones.
echo "Esperando la base de datos en ${DB_HOST}:${DB_PORT}..."
i=0
until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); } catch (Exception $e) { exit(1); }'; do
  i=$((i+1)); [ "$i" -ge 60 ] && echo "La base de datos no respondió." && exit 1
  sleep 2
done

# 4) Migraciones (solo aplica las pendientes) y seeder idempotente.
php artisan migrate --force
php artisan db:seed --force

php artisan config:cache
php artisan route:cache

chown -R www-data:www-data storage bootstrap/cache .env

# 5) Puerto de Apache: 80 por defecto; plataformas como Railway definen $PORT.
APP_PORT_INTERNO="${PORT:-80}"
sed -ri "s/^Listen [0-9]+/Listen ${APP_PORT_INTERNO}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT_INTERNO}>/" /etc/apache2/sites-available/000-default.conf

exec "$@"
