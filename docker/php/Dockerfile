FROM php:8.4-fpm-alpine

ARG UID=1000
ARG GID=1000

RUN apk add --no-cache icu-dev libpq-dev libzip-dev libpng-dev libjpeg-turbo-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl pcntl opcache zip gd \
    && { getent group ${GID} >/dev/null || addgroup -g ${GID} app; } \
    && adduser -D -u ${UID} -G "$(getent group ${GID} | cut -d: -f1)" app

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/app.ini

RUN sed -i "s/^user = .*/user = app/; s/^group = .*/group = $(id -gn app)/" /usr/local/etc/php-fpm.d/www.conf

WORKDIR /srv/backend
