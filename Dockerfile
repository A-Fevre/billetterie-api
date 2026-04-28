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

LABEL maintainer="Fevre Adrien <itskiruapc@gmail.com>" \
      org.opencontainers.image.title="billetterie-api" \
      org.opencontainers.image.description="API REST de gestion de billetterie" \
      org.opencontainers.image.source="https://github.com/A-Fevre/billetterie-api"

RUN apk add --no-cache \
    postgresql-client \
    libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql opcache \
    && rm -rf /var/cache/apk/*

WORKDIR /var/www/html

COPY composer*.json ./
COPY --from=deps /app/vendor ./vendor
COPY . .

RUN addgroup -S appgroup && adduser -S appuser -G appgroup \
    && chown -R appuser:appgroup /var/www/html/storage /var/www/html/bootstrap/cache

COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

USER appuser

EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD php-fpm -t || exit 1

ENTRYPOINT ["/entrypoint.sh"]
CMD ["php-fpm"]
