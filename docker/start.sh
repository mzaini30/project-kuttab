#!/usr/bin/env bash
set -e

# Pastikan hanya satu MPM (mod_php butuh mpm_prefork). Jalankan di container nyata.
echo "[start] MPM enabled sebelum: $(ls /etc/apache2/mods-enabled/ | grep -i mpm | tr '\n' ' ')"
a2dismod mpm_event mpm_worker >/dev/null 2>&1 || true
a2enmod mpm_prefork >/dev/null 2>&1 || true
echo "[start] MPM enabled sesudah: $(ls /etc/apache2/mods-enabled/ | grep -i mpm | tr '\n' ' ')"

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

# Pemicu Laravel Scheduler — container ini tidak punya cron sistem, jadi
# jadwal (generate SPP bulanan, reminder WA tagihan, dst. di routes/console.php)
# tidak akan pernah jalan tanpa loop ini. Berjalan di background, satu proses
# per menit, berdampingan dengan Apache di container yang sama.
(
    while true; do
        php artisan schedule:run >> /dev/null 2>&1
        sleep 60
    done
) &

exec apache2-foreground
