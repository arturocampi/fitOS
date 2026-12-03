FROM php:8.3-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libonig-dev libzip-dev libxml2-dev libsqlite3-dev unzip git \
    && docker-php-ext-install pdo_pgsql pdo_sqlite mbstring zip dom xml xmlwriter pcntl \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends poppler-utils tesseract-ocr tesseract-ocr-spa \
    && rm -rf /var/lib/apt/lists/*
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev \
    && docker-php-ext-configure gd --with-jpeg && docker-php-ext-install gd \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --optimize && touch .env.testing \
    && mkdir -p storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views \
    && chown www-data:www-data .env.testing \
    && chown -R www-data:www-data storage bootstrap/cache
COPY docker/php.ini /usr/local/etc/php/conf.d/fitos.ini
USER www-data
EXPOSE 8000
CMD ["sh", "docker/start.sh"]
