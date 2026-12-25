#!/bin/sh
set -e

cd /var/www/html

# Smarty пишет compiled templates и cache сюда, не в public/
mkdir -p var/templates_c var/cache
chmod -R 775 var || true

# Ставим зависимости при каждом старте: volume с хоста может быть без vendor/
if [ -f composer.json ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

exec "$@"
