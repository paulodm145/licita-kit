# Imagem de produção do licita-kit.
#
# Alvos:
#   app  PHP-FPM com o código, usado também pelo worker e pelo scheduler
#   web  Caddy servindo public/ e repassando o PHP para o app

# ---------------------------------------------------------------- dependências PHP
FROM composer:2 AS vendor
WORKDIR /var/www
COPY composer.json composer.lock ./
# A imagem do Composer não tem as extensões do app (intl, pgsql, redis). Elas são
# conferidas na imagem final, que é a que roda.
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist \
        --ignore-platform-req='ext-*'

# ---------------------------------------------------------------- assets
FROM node:22-bookworm-slim AS assets
WORKDIR /var/www
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY vite.config.js ./
# O plugin do Laravel lê arquivos do projeto para montar o manifest.
COPY public ./public
RUN npm run build

# ---------------------------------------------------------------- app (PHP-FPM)
FROM php:8.3-fpm-bookworm AS app

RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev \
        libpq-dev \
        libicu-dev \
        poppler-utils \
        unzip \
    && docker-php-ext-install pdo_pgsql pgsql zip intl opcache pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/production/php.ini "$PHP_INI_DIR/conf.d/zz-licita.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

COPY --from=vendor /var/www/vendor ./vendor
COPY . .
COPY --from=assets /var/www/public/build ./public/build

RUN composer check-platform-reqs --no-dev \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && mkdir -p storage/app/private storage/framework/cache storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/production/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

USER www-data

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# ---------------------------------------------------------------- web (Caddy)
FROM caddy:2-alpine AS web
COPY docker/production/Caddyfile /etc/caddy/Caddyfile
COPY --from=app /var/www/public /var/www/public
