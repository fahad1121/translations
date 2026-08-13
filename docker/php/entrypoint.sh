#!/bin/sh
set -e

# Convenience for this take-home/demo setup: wait for MySQL, then make sure
# the schema is up to date before serving requests. A real multi-replica
# production deployment would run migrations as a separate release step
# instead of from every container's entrypoint.
if [ "$DB_CONNECTION" = "mysql" ]; then
    echo "Waiting for MySQL at ${DB_HOST:-mysql}:${DB_PORT:-3306}..."
    until php -r "new PDO('mysql:host=${DB_HOST:-mysql};port=${DB_PORT:-3306}', '${DB_USERNAME:-root}', '${DB_PASSWORD:-}');" 2>/dev/null; do
        sleep 1
    done
fi

if [ ! -f /var/www/html/.env ]; then
    cp /var/www/html/.env.example /var/www/html/.env
    php artisan key:generate --force
fi

php artisan migrate --force

exec "$@"
