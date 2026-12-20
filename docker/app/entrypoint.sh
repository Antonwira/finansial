#!/bin/sh
# ============================================================
# FinansialKu - Entrypoint container app
# Menyiapkan aplikasi setiap kali container start:
# 1. Pastikan .env tersedia (menggunakan nilai env dari Docker)
# 2. Generate APP_KEY bila belum ada
# 3. Jalankan migrasi database (idempotent)
# 4. Jalankan seeder (IDEMPOTENT: semua seeder harus pakai firstOrCreate)
# 5. Lanjutkan ke command asli container (php-fpm)
# ============================================================
set -e

cd /var/www

# --- 1. Pastikan .env ada di dalam container ---
if [ ! -f .env ]; then
    cp .env.example .env
    echo "[entrypoint] .env dibuat dari .env.example"
fi

# --- 2. Generate APP_KEY bila masih kosong ---
# Nilai env dari Docker (misal DB_*) TIDAK akan ditimpa oleh .env
# karena Laravel memakai Dotenv immutable.
if ! grep -q "^APP_KEY=base64:" .env; then
    php artisan key:generate --force
    echo "[entrypoint] APP_KEY berhasil digenerate"
fi

# --- 3. Migrasi (aman dijalankan berulang) ---
php artisan migrate --force

# --- 4. Seeder (dibuat idempotent di kode backend: firstOrCreate) ---
php artisan db:seed --force

echo "[entrypoint] Inisialisasi selesai. Menjalankan: $*"
exec "$@"