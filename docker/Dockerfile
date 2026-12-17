# syntax=docker/dockerfile:1
### Интерфейс: статическая сборка Nuxt ###
FROM node:24-alpine AS frontend
WORKDIR /app
COPY frontend/package.json frontend/package-lock.json ./
RUN --mount=type=cache,target=/root/.npm npm ci --no-audit --no-fund
COPY frontend ./
RUN npx nuxt generate

### RoadRunner ###
FROM ghcr.io/roadrunner-server/roadrunner:2025.1 AS roadrunner

### PHP: готовые пакеты Alpine, чтобы не собирать grpc из исходников ###
FROM alpine:3.22 AS php
RUN apk add --no-cache php84 php84-phar php84-openssl php84-curl php84-iconv php84-mbstring php84-tokenizer \
        php84-ctype php84-dom php84-xml php84-xmlwriter php84-simplexml php84-fileinfo php84-session \
        php84-pdo_pgsql php84-intl php84-sockets php84-pcntl php84-posix php84-bcmath php84-opcache php84-pecl-grpc \
        icu-data-full unzip \
    && ln -sf /usr/bin/php84 /usr/local/bin/php
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=roadrunner /usr/bin/rr /usr/local/bin/rr
WORKDIR /app

### Приложение ###
FROM php AS app
COPY api/composer.json api/composer.lock ./
RUN --mount=type=cache,target=/tmp/cache COMPOSER_CACHE_DIR=/tmp/cache composer install --no-scripts --no-autoloader --prefer-dist --no-progress
COPY api ./
RUN composer dump-autoload --optimize && mkdir -p runtime && chmod -R a+rwX runtime
COPY --from=frontend /app/.output/public ./public
EXPOSE 8080
CMD ["sh", "-c", "php app.php migrate --force && php app.php demo:seed && exec rr serve -c .rr.yaml"]
