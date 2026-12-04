# syntax=docker/dockerfile:1
FROM php:8.3-fpm-alpine

# PHP extensions: gd (avatar re-encoding) and opcache (pdo_sqlite ships with the base image)
RUN apk add --no-cache libpng libjpeg-turbo libwebp freetype \
 && apk add --no-cache --virtual .build-deps libpng-dev libjpeg-turbo-dev libwebp-dev freetype-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" gd opcache \
 && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html

# Install dependencies first so this layer is cached between code changes
COPY composer.json composer.lock* ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
# PHP-FPM runs as www-data: every file must be readable by it, whatever permissions
# the files had on the host, and only the writable folders belong to it.
RUN composer dump-autoload --optimize \
 && chmod -R u+rwX,go+rX . \
 && chown -R www-data:www-data storage bootstrap/cache database

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]
