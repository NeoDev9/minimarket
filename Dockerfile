FROM serversideup/php:8.5-fpm-nginx-bookworm AS base

USER root
WORKDIR /var/www/html

RUN install-php-extensions gd bcmath pcntl

FROM base AS vendor

COPY composer.json composer.lock ./

RUN COMPOSER_ALLOW_SUPERUSER=1 composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

FROM node:24-bookworm-slim AS node-runtime

FROM base AS node-build

COPY --from=node-runtime /usr/local/bin/node /usr/local/bin/node
COPY --from=node-runtime /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm

RUN ln -sfn /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && node --version \
    && npm --version

COPY composer.json composer.lock ./

RUN COMPOSER_ALLOW_SUPERUSER=1 composer install \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

COPY package.json package-lock.json ./

RUN npm ci --include=dev

COPY . .

RUN mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-interaction

ARG VITE_APP_NAME="Laravel"
ENV VITE_APP_NAME=${VITE_APP_NAME}

RUN npm run build

FROM base AS production

COPY --chown=www-data:www-data . .

COPY --chown=www-data:www-data \
    --from=vendor \
    /var/www/html/vendor \
    ./vendor

COPY --chown=www-data:www-data \
    --from=node-build \
    /var/www/html/public/build \
    ./public/build

RUN mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/private \
    storage/app/public \
    bootstrap/cache \
    && chown -R www-data:www-data \
        storage \
        bootstrap/cache

USER www-data

RUN composer dump-autoload \
    --no-dev \
    --optimize \
    --no-interaction

EXPOSE 8080
