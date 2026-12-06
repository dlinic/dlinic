#!/usr/bin/env bash
set -euo pipefail

# Production deployment script for Dlinic
# Recommended PHP OPcache settings on production php.ini:
#   zend_extension=opcache
#   opcache.enable=1
#   opcache.validate_timestamps=0
#   opcache.memory_consumption=256
#   opcache.interned_strings_buffer=16
#   opcache.max_accelerated_files=20000
#   opcache.jit=tracing
#   opcache.jit_buffer_size=128M

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
cd "$APP_DIR"

composer install --no-dev --optimize-autoloader --no-interaction
npm ci --omit=dev
npm run build

php artisan migrate --force
php artisan route:trans:clear
php artisan optimize:clear
php artisan config:cache
php artisan event:cache
php artisan view:cache
php artisan route:trans:cache
php artisan queue:restart
php artisan horizon:terminate 2>/dev/null || true
