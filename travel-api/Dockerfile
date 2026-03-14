FROM composer:2 AS composer_bin

FROM php:8.5-cli-alpine

RUN set -eux; \
    apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers postgresql-dev libsodium-dev bzip2-dev libzip-dev; \
    apk add --no-cache postgresql-libs bzip2 libzip git unzip zip bash; \
    docker-php-ext-install pdo_pgsql sockets sodium bz2 zip; \
    pecl install xdebug; \
    docker-php-ext-enable xdebug; \
    apk del .build-deps

COPY --from=composer_bin /usr/bin/composer /usr/bin/composer
COPY .docker/xdebug.ini /usr/local/etc/php/conf.d/99-xdebug.ini
