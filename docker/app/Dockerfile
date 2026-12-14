# Anysio hub: PHP + Apache (HTTPS) for local development only.
# PHP_VERSION comes from compose.yaml / .env and should match the live server.
ARG PHP_VERSION=8.4
FROM php:${PHP_VERSION}-apache

# install-php-extensions picks the right system libraries for each PHP version.
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql bcmath intl zip pcntl opcache \
    && apt-get update \
    && apt-get install -y --no-install-recommends unzip git ca-certificates \
    && a2enmod rewrite ssl headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Trust the local mkcert CA, so calls to https://anysio-pms.local (PMS) and the hub itself verify.
COPY docker/certs/mkcert-rootCA.crt /usr/local/share/ca-certificates/mkcert-rootCA.crt
RUN update-ca-certificates

COPY docker/app/php.ini /usr/local/etc/php/conf.d/zz-anysio.ini
COPY docker/app/vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
