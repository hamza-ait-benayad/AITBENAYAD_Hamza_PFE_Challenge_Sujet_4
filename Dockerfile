FROM php:8.4-apache AS php-base
RUN docker-php-ext-install pdo_mysql
WORKDIR /var/www/mediatheque

FROM php-base AS build
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-autoloader
COPY . .
RUN composer dump-autoload --no-dev --optimize

FROM php-base
COPY --from=build /var/www/mediatheque /var/www/mediatheque
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN chmod +x docker/start.sh \
    && mkdir -p var /var/lib/mediatheque \
    && ln -s /var/lib/mediatheque/runtime.env .env.local
CMD ["./docker/start.sh"]
