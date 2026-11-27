#!/bin/sh
# Démarrage du conteneur : attend la base, applique les migrations (service "app" uniquement),
# met en cache la configuration, puis lance la commande (php-fpm ou planificateur).
set -e

cd /var/www/html

echo "Attente de la base de données..."
i=0
until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Throwable $e) { exit(1); }'; do
    i=$((i + 1))
    [ "$i" -ge 60 ] && echo "Base de données injoignable." && exit 1
    sleep 2
done

php artisan config:cache
php artisan route:cache
php artisan view:cache

if [ "${RUN_MIGRATIONS:-0}" = "1" ]; then
    php artisan migrate --force
fi

chown -R www-data:www-data storage bootstrap/cache

exec "$@"
