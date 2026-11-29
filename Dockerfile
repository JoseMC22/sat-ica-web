# ===========================================
# Multi-stage Dockerfile for Laravel 11
# ===========================================

# ---- BASE STAGE ----
FROM php:8.3-fpm-alpine AS base

# Install system dependencies
RUN apk add --no-cache \
    bash \
    curl \
    git \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    libzip-dev \
    zip \
    unzip \
    oniguruma-dev \
    icu-dev \
    libxml2-dev \
    postgresql-dev \
    linux-headers \
    autoconf \
    g++ \
    make \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
    bcmath \
    ctype \
    curl \
    dom \
    fileinfo \
    filter \
    gd \
    hash \
    iconv \
    intl \
    json \
    mbstring \
    mysqlnd \
    opcache \
    pdo \
    pdo_mysql \
    phar \
    posix \
    session \
    simplexml \
    tokenizer \
    xml \
    xmlreader \
    xmlwriter \
    zip \
    && pecl install redis imagick \
    && docker-php-ext-enable redis imagick \
    && apk del linux-headers autoconf g++ make

# Configure PHP
RUN echo "memory_limit=256M" > /usr/local/etc/php/conf.d/memory.ini \
    && echo "max_execution_time=120" >> /usr/local/etc/php/conf.d/memory.ini \
    && echo "post_max_size=50M" >> /usr/local/etc/php/conf.d/memory.ini \
    && echo "upload_max_filesize=50M" >> /usr/local/etc/php/conf.d/memory.ini \
    && echo "max_input_vars=3000" >> /usr/local/etc/php/conf.d/memory.ini \
    && echo "expose_php=Off" >> /usr/local/etc/php/conf.d/security.ini \
    && echo "display_errors=Off" >> /usr/local/etc/php/conf.d/security.ini \
    && echo "log_errors=On" >> /usr/local/etc/php/conf.d/security.ini \
    && echo "error_log=/var/log/php/error.log" >> /usr/local/etc/php/conf.d/security.ini

# Install Composer
COPY --from=composer:2.6 /usr/bin/composer /usr/bin/composer

# Create non-root user
RUN addgroup -g 1000 -S www-data \
    && adduser -u 1000 -S www-data -G www-data \
    && mkdir -p /var/www/html /var/log/php \
    && chown -R www-data:www-data /var/www/html /var/log/php

WORKDIR /var/www/html

# ---- DEVELOPMENT STAGE ----
FROM base AS development

USER www-data

# Install Node.js for asset building
USER root
RUN apk add --no-cache nodejs npm
USER www-data

# Default command
CMD ["php-fpm"]

# ---- BUILD STAGE ----
FROM base AS build

# Copy application code
COPY --chown=www-data:www-data . /var/www/html

# Install Composer dependencies (production)
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Install Node.js and build assets
USER root
RUN apk add --no-cache nodejs npm
USER www-data
RUN npm ci --production && npm run build

# Clear caches
RUN php artisan config:clear && php artisan route:clear && php artisan view:clear && php artisan cache:clear

# ---- PRODUCTION STAGE ----
FROM base AS production

# Copy built application from build stage
COPY --from=build --chown=www-data:www-data /var/www/html /var/www/html

# Copy production PHP config
COPY docker/php/production.ini /usr/local/etc/php/conf.d/production.ini

# Create storage link
RUN php artisan storage:link

# Optimize for production
RUN php artisan config:cache \
    && php artisan route:cache \
    && php artisan view:cache \
    && php artisan event:cache \
    && php artisan filament:optimize 2>/dev/null || true

USER www-data

EXPOSE 9000

CMD ["php-fpm"]