# syntax=docker/dockerfile:1.7

FROM node:24-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM php:8.4-cli-bookworm AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd intl mbstring zip \
    && rm -rf /var/lib/apt/lists/*
COPY composer.json composer.lock ./
COPY artisan ./
COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY modules ./modules
COPY public ./public
COPY resources ./resources
COPY routes ./routes
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

FROM php:8.4-fpm-bookworm AS runtime

ENV APP_ENV=production \
    APP_DEBUG=false \
    ZASHPOS_ROLE=web \
    ZASHPOS_OPTIMIZE=true

RUN apt-get update && apt-get install -y --no-install-recommends \
        nginx \
        supervisor \
        ca-certificates \
        curl \
        git \
        unzip \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_mysql \
        xml \
        zip \
    && rm -rf /var/lib/apt/lists/* \
    && update-ca-certificates

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zashpos.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/nginx/default.conf /etc/nginx/sites-available/default
COPY docker/supervisor/web.conf /opt/zashpos/supervisor/web.conf
COPY docker/supervisor/realtime.conf /opt/zashpos/supervisor/realtime.conf
COPY docker/entrypoint.sh /usr/local/bin/zashpos-entrypoint
COPY docker/setup.sh /usr/local/bin/zashpos-setup

RUN sed -i 's/\r$//' /usr/local/bin/zashpos-entrypoint /usr/local/bin/zashpos-setup /etc/nginx/sites-available/default \
    && chmod 0755 /usr/local/bin/zashpos-entrypoint /usr/local/bin/zashpos-setup \
    && rm -f /etc/nginx/sites-enabled/default /etc/supervisor/conf.d/*.conf \
    && ln -s /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default \
    && sed -i 's#/run/nginx.pid#/tmp/nginx.pid#' /etc/nginx/nginx.conf \
    && mkdir -p /var/lib/nginx /var/log/nginx /tmp \
    && chown -R www-data:www-data /var/lib/nginx /var/log/nginx

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build
COPY . .

RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        storage/temporary-files/modules \
        storage/snapshots \
        bootstrap/cache \
        public \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
       php artisan package:discover --ansi \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
       php artisan ns:translate --symlink --force --no-interaction \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
       php artisan modules:symlink --no-interaction \
    && mkdir -p /opt/zashpos/bundled-modules \
    && cp -a /var/www/html/modules/. /opt/zashpos/bundled-modules/ \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && rm -f .env

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
    CMD if [ "${ZASHPOS_ROLE:-web}" = "realtime" ]; then php -r 'exit(@fsockopen("127.0.0.1", 8080) ? 0 : 1);'; elif [ "${ZASHPOS_ROLE:-web}" = "web" ]; then curl -fsS http://127.0.0.1:8080/up >/dev/null; else exit 0; fi

ENTRYPOINT ["/usr/local/bin/zashpos-entrypoint"]
