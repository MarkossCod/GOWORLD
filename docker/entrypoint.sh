#!/bin/sh
# Roda a cada deploy no Render: porta, migrações pendentes e caches do Laravel.
set -e

# O Render avisa a porta pela variável PORT
PORT="${PORT:-8080}"
sed -i "s/Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Só aplica migrações novas (nunca apaga dados; migrate:fresh/reset NÃO são usados aqui)
php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
