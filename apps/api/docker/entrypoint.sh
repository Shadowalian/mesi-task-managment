#!/bin/sh
set -e

cd /app

if [ -z "$APP_KEY" ]; then
  echo "APP_KEY is required"
  exit 1
fi

if [ -n "$DATABASE_URL" ]; then
  export DB_CONNECTION=pgsql
  export DB_URL="$DATABASE_URL"
elif [ -n "$DB_URL" ]; then
  export DB_CONNECTION="${DB_CONNECTION:-pgsql}"
elif [ "$DB_CONNECTION" = "pgsql" ]; then
  true
else
  export DB_CONNECTION=sqlite
  export DB_DATABASE="${DB_DATABASE:-/app/database/database.sqlite}"
  touch "$DB_DATABASE"
fi

export SESSION_DRIVER="${SESSION_DRIVER:-file}"
export CACHE_STORE="${CACHE_STORE:-file}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"
export FILESYSTEM_DISK="${FILESYSTEM_DISK:-local}"
export BROADCAST_CONNECTION="${BROADCAST_CONNECTION:-log}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"

php artisan package:discover --ansi || true
php artisan optimize:clear
php artisan migrate --force
php artisan db:seed --class=RoleAndPermissionSeeder --force
php artisan app:ensure-central-branch

# Cache config/routes/events/views AFTER the env exports above so the cached
# config bakes them in. Without this every request re-parses all config files,
# re-registers every route and re-discovers listeners.
php artisan optimize

PORT="${PORT:-8000}"

# Several worker processes so requests are served concurrently instead of
# queueing behind each other (the built-in server is single-threaded otherwise).
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-8}"

# Railway free plan sleeps idle containers. Periodic Postgres traffic counts as
# outbound activity and keeps the API + database from going cold.
if [ "${KEEPALIVE_ENABLED:-1}" != "0" ]; then
  php /app/docker/keepalive.php &
fi

# Laravel's server.php uses getcwd()/index.php — cwd must be public/ (same as
# `php artisan serve`). Using `-t public` while cwd stays /app fatals every request.
cd /app/public
exec php -S "0.0.0.0:${PORT}" \
  /app/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php