# syntax=docker/dockerfile:1.6
# Production image: PHP-FPM + nginx under supervisord, role chosen by the
# container arg (web / queue / scheduler / migrate / seed / artisan).
# Build context: backend/

# ----------------------------------------------------------------------------
# Stage 1: PHP dependencies
# ----------------------------------------------------------------------------
FROM composer:2 AS composer-build
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-progress \
        --no-interaction \
        --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# ----------------------------------------------------------------------------
# Stage 2: Runtime
# ----------------------------------------------------------------------------
FROM php:8.3-fpm-alpine AS runtime

RUN apk add --no-cache \
        bash nginx supervisor tzdata gettext \
        icu-libs libpq libpng libjpeg-turbo libwebp freetype libzip \
        postgresql-client \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS postgresql-dev icu-dev libpng-dev libjpeg-turbo-dev \
        libwebp-dev freetype-dev libzip-dev linux-headers \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql pgsql opcache intl bcmath gd zip exif pcntl sockets \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear /var/cache/apk/*

COPY docker/php.ini        /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php-fpm.conf   /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/nginx.conf     /etc/nginx/nginx.conf.template
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh  /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY --from=composer-build /app /var/www/html

RUN chmod +x /usr/local/bin/entrypoint \
    && mkdir -p \
        storage/app/public \
        storage/framework/sessions \
        storage/framework/views \
        storage/framework/cache/data \
        storage/logs \
        bootstrap/cache \
        /var/log/supervisor /var/lib/nginx/tmp \
    && chown -R www-data:www-data storage bootstrap/cache /var/lib/nginx /var/log/supervisor \
    && php artisan package:discover --ansi

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["web"]
