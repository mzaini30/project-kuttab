# ===== Sistem Homeschooling - image produksi (Laravel + Apache) =====

# --- Tahap 1: build aset front-end (Vite) ---
# public/build tidak ikut di-commit (.gitignore), jadi harus dibangun di sini.
# Tanpa tahap ini, @vite pada aplikasi mobile /m akan gagal di produksi.
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
RUN npm run build

# --- Tahap 2: image aplikasi ---
FROM php:8.2-apache

# Dependency sistem + ekstensi PHP yang dibutuhkan Laravel & DB
# GD wajib ada: dompdf memakainya untuk menyisipkan gambar PNG (logo pada kop
# rapot & sampul panduan). Tanpa GD seluruh cetakan ber-logo gagal 500.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libonig-dev libpq-dev libicu-dev \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql pdo_pgsql mbstring zip bcmath intl gd \
    && rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Arahkan document root Apache ke folder public/
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY docker/upload-security.conf /etc/apache2/conf-enabled/upload-security.conf

# Install dependency PHP (tanpa dev) — manfaatkan cache layer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Salin seluruh source lalu selesaikan autoloader
COPY . .
# Aset hasil build dari tahap sebelumnya (public/build/manifest.json + bundel).
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Skrip start: konfigurasi PORT, cache config, migrasi, lalu jalankan Apache
COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

CMD ["start.sh"]
