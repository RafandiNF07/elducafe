#!/bin/sh
set -eu

# Migration dijalankan sebelum trafik diterima.
php artisan migrate --force

# Cache dibangun saat runtime agar memakai environment App Service.
php artisan config:cache
php artisan view:cache

exec frankenphp run --config /etc/caddy/Caddyfile
