FROM dunglas/frankenphp:1-php8.4

RUN install-php-extensions \
    pcntl \
    pdo_pgsql \
    pgsql \
    intl \
    zip \
    bcmath \
    mbstring \
    exif \
    gd \
    opcache \
    redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node.js 22 untuk build aset Vite
COPY --from=node:22-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

RUN useradd --create-home --shell /bin/bash --uid 1000 itdel \
    && mkdir -p /app /opt/s1if-web /data/caddy /config/caddy \
    && chown -R itdel:itdel /app /opt/s1if-web /data /config /home/itdel

ENV COMPOSER_ALLOW_SUPERUSER=1
ENV COMPOSER_HOME=/home/itdel/.composer

WORKDIR /opt/s1if-web

# Layer cache: install package dulu (hanya berubah jika composer.json/lock berubah)
COPY --chown=itdel:itdel composer.json composer.lock* ./

USER itdel

RUN --mount=type=cache,target=/home/itdel/.composer/cache,uid=1000,gid=1000 \
    composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts \
        --no-autoloader

# Install Node dependencies
COPY --chown=itdel:itdel package.json package-lock.json ./
RUN npm ci

USER root

# Salin sisa kode aplikasi
COPY --chown=itdel:itdel . .

USER itdel

RUN --mount=type=cache,target=/home/itdel/.composer/cache,uid=1000,gid=1000 \
    composer dump-autoload --optimize --no-scripts \
    && npm run build \
    && rm -rf node_modules \
    && mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache

USER root

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

USER itdel

WORKDIR /app

EXPOSE 8000

VOLUME ["/app"]

ENTRYPOINT ["entrypoint.sh"]
