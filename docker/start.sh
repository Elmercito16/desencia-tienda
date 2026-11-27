#!/bin/sh
# Arranque en Render: prepara Laravel con las variables del panel de Render y enciende Apache.
set -e

# Render indica el puerto en $PORT (10000 por defecto)
PORT="${PORT:-10000}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Guarda configuración, rutas y vistas ya listas (más rápido en cada visita)
php artisan optimize

# Aplica migraciones nuevas, si las hay (la base es la de Supabase)
php artisan migrate --force

# Enlace /storage por si algún archivo se guarda en el servidor
php artisan storage:link 2>/dev/null || true

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
