# syntax=docker/dockerfile:1
# ============================================================
# FinansialKu - Dockerfile (multi-stage)
# Stage 1 : composer  -> menginstall dependency PHP ke ./vendor
# Stage 2 : php-fpm   -> image runtime Laravel yang ringan
# ============================================================

# ---------- Stage 1: Dependency (composer) ----------
FROM composer:2 AS vendor

WORKDIR /srv/app

# composer.lock mungkin belum ada saat pertama kali -> gunakan glob
COPY src/composer.json src/composer.lock* ./

RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction

# ---------- Stage 2: Runtime (PHP 8.3 FPM) ----------
FROM php:8.3-fpm

# Ekstensi & tool yang dibutuhkan Laravel + MySQL
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip ca-certificates \
    && docker-php-ext-install pdo_mysql bcmath \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www

# Salin vendor (hasil Stage 1) lalu seluruh source aplikasi
COPY --from=vendor /srv/app/vendor ./vendor
COPY src/ ./

# Permissions storage & bootstrap/cache untuk www-data (user php-fpm)
RUN mkdir -p storage bootstrap/cache \
    && chown -R www-data:www-data /var/www \
    && chmod -R ug+rwx storage bootstrap/cache

# Entrypoint: inisialisasi .env, APP_KEY, migrasi, seeder -> lalu jalankan php-fpm
COPY docker/app/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]