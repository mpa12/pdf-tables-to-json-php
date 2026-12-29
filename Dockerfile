FROM php:8.3-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libonig-dev libxml2-dev util-linux \
    && docker-php-ext-install -j"$(nproc)" dom mbstring xml xmlwriter posix \
    && rm -rf /var/lib/apt/lists/*

RUN pecl install xdebug-3.5.0 && pecl clear-cache

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

ENV COMPOSER_HOME=/tmp/composer
WORKDIR /app

CMD ["composer", "test"]
