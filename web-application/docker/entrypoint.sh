#!/bin/sh
set -eu

mkdir -p \
  storage/app/private \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs

if [ "${APP_ENV:-production}" = "production" ]; then
  php artisan config:cache
fi

exec "$@"
