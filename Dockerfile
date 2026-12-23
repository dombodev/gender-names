FROM php:8.5-apache

# unzip is for Composer; curl and mbstring are already part of the base image
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY _apache/apache_default.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# Before the code, so a code change doesn't install the packages again
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist

COPY . .
