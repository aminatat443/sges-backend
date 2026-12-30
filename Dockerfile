FROM php:8.2-apache AS php-base

ENV APACHE_DOCUMENT_ROOT=/var/www/html/sgess/backend/public

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 gd mbstring opcache pdo_pgsql \
    && a2enmod headers rewrite \
    && sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf \
    && printf '<Directory "%s">\n    Options FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
        "$APACHE_DOCUMENT_ROOT" > /etc/apache2/conf-available/sges-api.conf \
    && a2enconf sges-api \
    && printf 'expose_php=Off\nvariables_order=EGPCS\nopcache.enable=1\nopcache.validate_timestamps=0\n' \
        > /usr/local/etc/php/conf.d/sges-production.ini \
    && rm -rf /var/lib/apt/lists/*

FROM php-base AS dependencies

WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY . .

ENV COMPOSER_ALLOW_SUPERUSER=1

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

FROM php-base AS runtime

WORKDIR /var/www/html/sgess/backend
COPY --from=dependencies --chown=root:root /app/ .

RUN mkdir -p storage/logs storage/uploads storage/private storage/dpu storage/keys \
    && chown -R www-data:www-data storage \
    && chmod -R 750 storage

EXPOSE 80

CMD ["apache2-foreground"]
