#!/bin/sh
# Démarrage de l'image de production : API et back-office (Apache), avec les
# tâches planifiées en arrière-plan. Une autre commande peut être passée, par
# exemple « php artisan queue:work » ; les tâches planifiées ne sont alors pas
# lancées.
set -e

cd /var/www/html

# Apache : PHP exige le MPM « prefork », seul. Sur Railway, le module mpm_event
# de l'image de base réapparaît au lancement du conteneur et Apache refuse de
# démarrer (AH00534 : More than one MPM loaded).
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || a2enmod -q mpm_prefork

# Photos des garages : volume persistant que l'hébergeur monte au démarrage,
# au nom de root (Railway). Apache les écrit sous l'utilisateur www-data.
mkdir -p storage/app/public
chown -R www-data:www-data storage/app/public

# Configuration, routes, vues et événements mis en cache avec les variables
# de l'hébergeur, puis rendus à www-data.
php artisan optimize
chown -R www-data:www-data bootstrap/cache storage/framework

# Tâches planifiées (routes/console.php), dans le même conteneur que l'API et
# relancées si elles s'arrêtent. « || true » : avec « set -e », un arrêt en
# erreur terminerait la boucle.
if [ "$1" = "apache2-foreground" ]; then
    (
        while true; do
            php artisan schedule:work || true
            sleep 5
        done
    ) &
fi

exec docker-php-entrypoint "$@"
