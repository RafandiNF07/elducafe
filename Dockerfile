# syntax=docker/dockerfile:1

FROM node:26-bookworm-slim AS assets
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM dunglas/frankenphp:php8.5-bookworm AS runtime
WORKDIR /app
ENV APP_ENV=production \
    APP_DEBUG=false \
    SERVER_NAME=:8080 \
    TZ=Asia/Jakarta

RUN install-php-extensions \
    pdo_pgsql intl opcache mbstring xml ctype fileinfo tokenizer zip sodium

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev --no-interaction --prefer-dist \
    --optimize-autoloader --no-scripts

COPY . .
COPY --from=assets /app/public/build ./public/build
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN echo "expose_php=Off" > /usr/local/etc/php/conf.d/99-hardening.ini \
 && mkdir -p /config /data \
 && php artisan package:discover --ansi \
 && chmod +x /usr/local/bin/entrypoint.sh \
 && chown -R www-data:www-data storage bootstrap/cache /config /data

USER www-data
EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
