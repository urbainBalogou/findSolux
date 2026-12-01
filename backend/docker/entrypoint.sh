#!/bin/sh
# Démarrage de l'image de production : API (Apache), file d'attente ou tâches
# planifiées, selon la commande passée (Railway : « Start Command »).
set -e

cd /var/www/html

# Photos des garages : volume persistant que l'hébergeur monte au démarrage,
# au nom de root (Railway). Apache les écrit sous l'utilisateur www-data.
mkdir -p storage/app/public
chown -R www-data:www-data storage/app/public

# Configuration, routes, vues et événements mis en cache avec les variables
# de l'hébergeur, puis rendus à www-data.
php artisan optimize
chown -R www-data:www-data bootstrap/cache storage/framework

exec docker-php-entrypoint "$@"
