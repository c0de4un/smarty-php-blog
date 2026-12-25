# PHP 8.1
FROM php:8.1-fpm

RUN apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# pdo_mysql — доступ к MySQL, zip нужен Composer
RUN docker-php-ext-install -j$(nproc) \
    pdo_mysql \
    zip

# Redis через PECL: в проде и в твоём стеке это phpredis, не Predis
RUN pecl install redis \
    && docker-php-ext-enable redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
# На Windows файл может приехать с CRLF — без этого entrypoint не стартует
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
