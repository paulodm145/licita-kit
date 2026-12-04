#!/bin/sh
# Prepara os caches do Laravel com as variáveis do container antes de iniciar o
# processo (php-fpm, queue:work ou schedule:work). Migrations ficam no deploy.sh,
# para não rodarem em paralelo quando vários containers sobem juntos.
set -e

mkdir -p storage/app/private storage/framework/cache storage/framework/sessions \
    storage/framework/views storage/logs

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

exec "$@"
