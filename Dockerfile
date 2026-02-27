ARG PHP_VERSION=8.4
FROM php:${PHP_VERSION}-cli-alpine

RUN apk add --no-cache $PHPIZE_DEPS \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && apk del ${PHPIZE_DEPS}

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app