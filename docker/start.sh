#!/usr/bin/env bash
set -e

# Railway menyuntikkan $PORT. Buat Apache mendengarkan di port tersebut.
PORT="${PORT:-8080}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Tautan storage publik (untuk foto absensi, dsb.)
php artisan storage:link || true

# Cache konfigurasi & route untuk performa produksi
php artisan config:cache
php artisan route:cache

# Jalankan migrasi database (aman diulang tiap deploy)
php artisan migrate --force || true

exec apache2-foreground
