#!/bin/sh
set -eu

cd /var/www/html

# Pastikan direktori writable & symlink storage tersedia
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    /tmp/nginx_client_temp \
    /tmp/nginx_proxy_temp \
    /tmp/nginx_fastcgi_temp \
    /tmp/nginx_uwsgi_temp \
    /tmp/nginx_scgi_temp

if [ ! -L public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] Menunggu database siap..."
    ATTEMPTS=0
    until php -r '
        $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST") ?: "db", getenv("DB_PORT") ?: "5432", getenv("DB_DATABASE") ?: "prodi_informatika");
        try { new PDO($dsn, getenv("DB_USERNAME") ?: "postgres", getenv("DB_PASSWORD") ?: ""); exit(0); }
        catch (Throwable $e) { exit(1); }
    '; do
        ATTEMPTS=$((ATTEMPTS + 1))
        if [ "$ATTEMPTS" -ge 30 ]; then
            echo "[entrypoint] Database tidak merespons setelah 30 percobaan." >&2
            exit 1
        fi
        sleep 2
    done

    echo "[entrypoint] Menjalankan migrasi database..."
    php artisan migrate --force --no-interaction
fi

if [ "${RUN_OPTIMIZE:-false}" = "true" ] && [ -n "${APP_KEY:-}" ]; then
    echo "[entrypoint] Membangun cache konfigurasi, route, dan view..."
    php artisan config:cache --no-interaction
    php artisan route:cache --no-interaction
    php artisan view:cache --no-interaction
fi

exec "$@"
