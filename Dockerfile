FROM php:8.4-cli-alpine

WORKDIR /var/www/html

RUN apk add --no-cache \
        git \
        linux-headers \
        netcat-openbsd \
        oniguruma-dev \
        postgresql-dev \
        unzip \
        $PHPIZE_DEPS \
    && docker-php-ext-install mbstring pcntl pdo_pgsql sockets \
    && pecl install redis \
    && docker-php-ext-enable redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --prefer-dist --no-interaction --no-scripts --no-autoloader

COPY . .

RUN composer dump-autoload --optimize \
    && chmod +x docker/entrypoint.sh \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["docker/entrypoint.sh"]

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
