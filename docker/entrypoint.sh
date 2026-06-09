#!/usr/bin/env sh
set -e

wait_for() {
    host="$1"
    port="$2"
    name="$3"

    until nc -z "$host" "$port"; do
        echo "Waiting for $name at $host:$port..."
        sleep 1
    done
}

if [ -n "${DB_HOST:-}" ]; then
    wait_for "$DB_HOST" "${DB_PORT:-5432}" "PostgreSQL"
fi

if [ -n "${REDIS_HOST:-}" ]; then
    wait_for "$REDIS_HOST" "${REDIS_PORT:-6379}" "Redis"
fi

if [ -n "${RABBITMQ_HOST:-}" ]; then
    wait_for "$RABBITMQ_HOST" "${RABBITMQ_PORT:-5672}" "RabbitMQ"
fi

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

if [ -n "${APP_KEY:-}" ] && [ -f .env ]; then
    sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY}|" .env
fi

php artisan config:clear --no-interaction >/dev/null || true
php artisan route:clear --no-interaction >/dev/null || true

exec "$@"
