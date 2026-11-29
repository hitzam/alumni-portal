#!/bin/sh
# Builds dist/alumni-portal.zip for cPanel (no SSH):
#   - production Composer install (no dev packages, optimised autoloader)
#   - pre-built front-end assets in public/build
#   - no .env, tests, node_modules, local uploads or logs
# Run through `make package` (assets are built first).
set -e

cd /var/www/html

if [ ! -f public/build/manifest.json ]; then
    echo "public/build is missing. Run 'make assets' first." >&2
    exit 1
fi

BUILD=/tmp/alumni-portal
rm -rf "$BUILD" && mkdir -p "$BUILD" dist

tar --exclude=./.git --exclude=./.env --exclude=./node_modules --exclude=./vendor \
    --exclude=./tests --exclude=./dist --exclude=./public/hot --exclude=./public/uploads \
    --exclude='./storage/logs/*' --exclude='./storage/framework/cache/data/*' \
    --exclude='./storage/framework/sessions/*' --exclude='./storage/framework/views/*' \
    --exclude='./database/*.sqlite' --exclude=./docker --exclude=./docker-compose.yml \
    --exclude=./.phpunit.cache --exclude=./.phpunit.result.cache \
    -cf - . | tar -xf - -C "$BUILD"

cd "$BUILD"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist
php artisan filament:assets >/dev/null
mkdir -p public/uploads storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views

rm -f /var/www/html/dist/alumni-portal.zip
zip -qr /var/www/html/dist/alumni-portal.zip . -x '*.DS_Store'

echo "Wrote dist/alumni-portal.zip ($(du -h /var/www/html/dist/alumni-portal.zip | cut -f1))"
