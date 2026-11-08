# Deployment Hostinger

Target deployment dipindahkan ke Hostinger. `railway.json` dan Dockerfile lama tetap tersedia sebagai konfigurasi alternatif; keduanya bukan petunjuk untuk menjalankan layanan pada shared hosting.

## Prasyarat dan direktori

- PHP CLI dan web minimal 8.2 dengan ekstensi yang diminta `composer check-platform-reqs --no-dev`; Composer 2 dan akses SSH.
- Tentukan domain, host/port SSH, username, lokasi aplikasi, serta jenis layanan (Web/Cloud Hosting atau VPS) sebelum menjalankan deployment.
- Document root harus menunjuk **hanya ke `public/`**, bukan root repository. `.env`, `vendor`, `database`, dan `storage/app/private` harus berada di luar direktori publik. Jangan mengunggah seluruh repository sebagai isi document root `public_html`.
- Simpan `.env`, database, dan storage pengguna secara persisten. Jangan menimpa atau menghapusnya ketika memperbarui source. Backup database dan storage sebelum migrasi.
- Pada Web/Cloud Hosting, periksa pengaturan PHP dan document root melalui hPanel. Jika document root perlu dipisah dari folder Laravel `public`, sesuaikan front controller, public path Laravel, aset build, dan symlink berdasarkan layout hosting yang sebenarnya; jangan menebak path server.
- Pada VPS, gunakan virtual host Apache/Nginx yang menunjuk ke `public/`. Nginx tidak membaca `.htaccess`, sehingga aturan penolakan `/storage` perlu diterapkan pada konfigurasinya.

## Rilis

Set `.env` produksi sesuai `docs/SECURITY_HARDENING.md`. Jangan membuat ulang `APP_KEY` pada instalasi yang sudah ada. `TRUSTED_PROXIES` dibiarkan kosong untuk koneksi langsung; isi hanya jika memang terdapat reverse proxy tepercaya.

Bangun aset di komputer build dengan `npm ci` lalu `npm run build`, atau di server bila Node tersedia. Deploy source commit yang sudah diuji beserta `public/build`; folder build memang tidak masuk Git. Aplikasi Expo tidak dijalankan sebagai proses di hosting Laravel.

Pada direktori aplikasi yang telah diverifikasi, pasang dependency dari lockfile dengan `composer install --no-dev --prefer-dist --no-interaction`. Periksa platform requirement, jalankan `php artisan migrate --force`, lalu migrasi file sensitif melalui perintah pratinjau dan `--apply` yang dijelaskan di panduan keamanan. Jangan memakai `migrate:fresh`, `db:wipe`, atau seeder demo pada produksi.

Pada instalasi Hostinger yang diperiksa, `proc_open` dinonaktifkan di PHP CLI. Composer dijalankan dengan override **khusus proses CLI**, tanpa mengubah konfigurasi PHP web:

```sh
php -d disable_functions= /usr/local/bin/composer install --no-dev --prefer-dist --no-scripts --no-plugins --no-interaction
```

Setelah itu jalankan hook proyek yang telah ditinjau secara eksplisit: `php artisan package:discover` dan `php artisan filament:upgrade`. Jika instalasi sebelumnya masih memasang paket development dan boot gagal karena provider development sudah dihapus, backup lalu hapus **hanya** manifest generated `bootstrap/cache/packages.php` dan `bootstrap/cache/services.php`, kemudian ulangi discovery. Jangan menghapus `.env`, storage, atau database untuk mengatasi cache provider.

Setelah itu jalankan `php artisan optimize:clear`, `php artisan storage:link`, `php artisan config:cache`, `php artisan route:cache`, dan `php artisan view:cache`. Atur izin tulis hanya pada `storage` dan `bootstrap/cache`, sesuai akun hosting; jangan memakai izin 777.

Jalankan scheduler melalui cron sekali per menit: `php /path/aplikasi/artisan schedule:run`. Pada shared hosting gunakan cron hPanel. Loop scheduler dalam `docker/start.sh` tidak dipakai di Hostinger non-Docker. Queue worker, jika digunakan, memerlukan pengaturan terpisah yang sesuai paket hosting.

## Pemeriksaan setelah deploy

- `/up` serta halaman login admin/guru/orang tua/PWA memberi respons sukses melalui HTTPS.
- `/api/profile` tanpa token memberi 401; login API terkena limiter ketika batas tercapai.
- `/storage/materials/...`, `/storage/attendances/...`, `/storage/perizinan/...`, dan `/storage/gotaps/bukti/...` ditolak, termasuk file lama yang masih ada.
- `/private-storage/...` tanpa signature ditolak; tautan valid yang diterbitkan untuk record berizin dapat dibuka dan berhenti berlaku setelah lima menit.
- `.env`, database, dan repository tidak dapat diambil melalui URL.
- Header keamanan aktif, service worker versi 2 terlayani tanpa cache permanen, dan halaman privat tidak tersedia lagi dari cache offline.
- Periksa error log sebelum menyatakan deployment selesai. Simpan commit rilis sebelumnya dan backup untuk rollback; pemindahan file privat perlu diperhitungkan agar rollback tidak membuka kembali akses publik.

Aturan Apache/LiteSpeed sudah disertakan dalam `public/.htaccess`. Aturan ini melengkapi middleware Laravel, karena file statis pada symlink storage tidak melewati middleware.

## Hasil rilis 8 November 2026

Rilis aplikasi `27d02d5` diterapkan ke Hostinger setelah 425 tes backend lulus. Backup database MySQL, storage aplikasi, folder publik, runtime lama, dan konfigurasi disimpan di luar document root sebelum pembaruan. Laravel aktif pada 12.71.0 dengan debug mati, cookie Secure aktif, dan expiry token 30 hari.

Pemeriksaan HTTPS langsung: health/login 200; API tanpa login 401; akses lampiran publik 403; storage privat tanpa signature 404; tautan privat valid 200 dengan isi terverifikasi dan CSP sandbox. Login API mencapai 429 pada permintaan keenam dengan `Retry-After: 900`. Service worker versi 2 dan aset produksi baru sudah terlayani. Berkas penanda pengujian privat telah dihapus.

Migrasi lampiran mencatat **Materi #4** yang berkasnya sudah tidak ditemukan pada kedua disk sebelum rilis. Record dipertahankan, tidak ada berkas pengganti yang dibuat; lampiran tersebut perlu diunggah ulang oleh pengelola. Catatan ini tidak berarti seluruh lampiran lama berhasil dimigrasikan.

Rujukan resmi Hostinger: [akses SSH](https://www.hostinger.com/support/files-management/ssh-connection-and-ssh-keys/), [document root](https://www.hostinger.com/support/1583494-what-is-the-path-to-your-website-s-root-home-directory-and-how-to-change-it-in-hostinger/), dan [Composer](https://www.hostinger.com/support/8727597-how-to-install-composer-locally-at-hostinger/).
