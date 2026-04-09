# ─── Stage 1 : dependencies ───────────────────────────────────────────────────
FROM composer:2 AS deps

WORKDIR /app

COPY composer*.json ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --optimize-autoloader \
    --prefer-dist

# ─── Stage 2 : runtime ────────────────────────────────────────────────────────
FROM php:8.4-fpm-alpine AS runtime

RUN apk add --no-cache \
    postgresql-client \
    libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql opcache \
    && rm -rf /var/cache/apk/*

WORKDIR /var/www/html

COPY composer*.json ./
COPY --from=deps /app/vendor ./vendor
COPY . .

RUN cp .env.example .env \
    && php artisan config:cache \
    && php artisan route:cache \
    && php artisan view:cache \
    && rm .env

RUN addgroup -S appgroup && adduser -S appuser -G appgroup \
    && chown -R appuser:appgroup /var/www/html/storage /var/www/html/bootstrap/cache

USER appuser

EXPOSE 9000

CMD ["php-fpm"]
