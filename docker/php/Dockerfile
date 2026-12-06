FROM php:8.4-fpm-alpine

ARG HOST_UID=1000
ARG HOST_GID=1000

RUN apk add --no-cache git unzip icu-dev libzip-dev postgresql-dev \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" intl zip pdo_pgsql opcache \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN if ! getent group ${HOST_GID} >/dev/null; then addgroup -g ${HOST_GID} app; fi \
    && adduser -D -u ${HOST_UID} -G "$(getent group ${HOST_GID} | cut -d: -f1)" app

USER app
WORKDIR /var/www/html
