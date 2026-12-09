# syntax=docker/dockerfile:1.7

# ==============================================================================
# Stage 1: Composer dependencies (production only)
# ==============================================================================
FROM composer:2.8 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts


# ==============================================================================
# Stage 2: Build frontend assets (Vite + React/Inertia + Tailwind)
# ==============================================================================
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build


# ==============================================================================
# Stage 3: Production runtime (PHP 8.4-FPM + Nginx, non-root user)
# ==============================================================================
FROM php:8.4-fpm-alpine AS production

WORKDIR /var/www/html

# Runtime dependencies + build tools (build deps dihapus setelah compile ekstensi)
RUN apk add --no-cache \
        nginx \
        supervisor \
        curl \
        postgresql-libs \
        libpng \
        libjpeg-turbo \
        freetype \
        libzip \
        icu-libs \
        oniguruma \
        libxml2 \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        postgresql-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libzip-dev \
        icu-dev \
        oniguruma-dev \
        libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        gd \
        exif \
        zip \
        intl \
        bcmath \
        opcache \
        pcntl \
    && apk del .build-deps \
    && rm -rf /var/cache/apk/* /tmp/*

# Non-root user untuk menjalankan aplikasi
RUN addgroup -g 1000 -S appuser \
    && adduser -u 1000 -S -G appuser appuser

# Salin konfigurasi PHP, PHP-FPM, Nginx, Supervisor, dan entrypoint
COPY docker/php/php-prod.ini /usr/local/etc/php/conf.d/99-production.ini
COPY docker/php/zz-docker.conf /usr/local/etc/php-fpm.d/zz-docker.conf
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

# Salin source aplikasi, vendor, dan hasil build Vite
COPY --chown=appuser:appuser . .
COPY --from=vendor --chown=appuser:appuser /app/vendor ./vendor
COPY --from=assets --chown=appuser:appuser /app/public/build ./public/build

# Siapkan direktori writable & symlink storage dengan kepemilikan appuser
RUN rm -f public/hot public/storage \
    && mkdir -p \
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
        /tmp/nginx_scgi_temp \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage \
    && php artisan package:discover --ansi \
    && chown -R appuser:appuser \
        storage \
        bootstrap/cache \
        public/storage \
        /var/lib/nginx \
        /var/log/nginx \
        /tmp/nginx_*

USER appuser

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
