#!/bin/sh
# Prepares a bind-mounted checkout on first start, then runs the given command.
set -e

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.docker .env
    echo "Created .env from .env.docker"
fi

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist --no-progress
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public/uploads

exec "$@"
