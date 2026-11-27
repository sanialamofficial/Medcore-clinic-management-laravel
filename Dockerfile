# Stage 1: Build Vue.js 3 + Bootstrap 5 assets
FROM node:20-alpine AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# Stage 2: PHP 8.2 + Apache + PostgreSQL driver
FROM php:8.2-apache
RUN apt-get update && apt-get install -y libpq-dev unzip git \
    && docker-php-ext-install pdo pdo_pgsql \
    && a2enmod rewrite && sed -i "s/AllowOverride None/AllowOverride All/g" /etc/apache2/apache2.conf \
    && rm -rf /var/lib/apt/lists/*

# Point Apache document root to Laravel's /public folder
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=frontend /app/public/build ./public/build

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Listen on Render's dynamic $PORT, run migrations + seed once, and start Apache
CMD bash -c "sed -i 's/80/'\${PORT:-80}'/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf \
    && php artisan migrate --force \
    && php artisan db:seed --force || true \
    && apache2-foreground"