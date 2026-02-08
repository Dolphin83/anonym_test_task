FROM php:8.5-cli-alpine3.23

ENV COMPOSER_VERSION=2.9.4
ENV XDEBUG_VERSION=3.5.0

RUN apk add --no-cache autoconf make g++ linux-headers postgresql-dev icu-dev \
    && pecl install xdebug-$XDEBUG_VERSION redis \
    && docker-php-ext-install pdo pdo_pgsql bcmath intl \
    && docker-php-ext-enable xdebug redis \
    && apk del autoconf make g++ linux-headers postgresql-dev icu-dev \
    && apk add --no-cache libpq icu-libs

RUN mv $PHP_INI_DIR/php.ini-development $PHP_INI_DIR/php.ini

COPY php-cli/conf.d/ $PHP_INI_DIR/conf.d/

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/bin --filename=composer --version=$COMPOSER_VERSION --quiet

ARG UID=1000
ARG GID=1000

RUN apk add --no-cache shadow && \
    groupmod -g "${GID}" www-data && \
    usermod -u "${UID}" www-data

WORKDIR /app

USER www-data
