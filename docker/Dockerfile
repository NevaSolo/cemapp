# Image de production de l'application CEM (Laravel 10).
#
# PHP 8.2.36 : corrige PHP2Shell (CVE-2026-109618 / CVE-2026-109619, corrigées à partir de 8.2.35).
# La construction échoue si la version de PHP est inférieure à 8.2.35.

ARG PHP_IMAGE=php:8.2.36-fpm-alpine

# ---------- Dépendances PHP (Composer) : étape de construction, non livrée ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# L'image Composer a son propre PHP (plus récent) : la version cible (8.2.36) est contrôlée dans l'étape suivante.
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-req=php --ignore-platform-req=ext-*

# ---------- Application (PHP-FPM) ----------
FROM ${PHP_IMAGE} AS app

RUN php -r 'exit(version_compare(PHP_VERSION, "8.2.35", ">=") ? 0 : 1);' \
    || (echo "PHP $(php -r 'echo PHP_VERSION;') est vulnérable à PHP2Shell : utilisez 8.2.35 ou plus récent." && exit 1)

RUN apk add --no-cache icu-libs libzip libpng libjpeg-turbo libwebp freetype mysql-client \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS icu-dev libzip-dev libpng-dev libjpeg-turbo-dev libwebp-dev freetype-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip intl exif bcmath opcache \
 && apk del .build

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-cem.ini

WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-interaction \
 && rm /usr/bin/composer \
 && mkdir -p storage/app/clients storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# ---------- Serveur web (Nginx) : fichiers publics uniquement ----------
FROM nginx:1.28-alpine AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY public /var/www/html/public
