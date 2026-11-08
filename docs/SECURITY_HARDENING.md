# Perbaikan keamanan — 8 November 2026

## Perubahan

- API hanya menerima super admin, tutor, dan orang tua. Peran lain ditolak saat login maupun saat memakai token lama. Akses tagihan, rapor, dan absensi menggunakan otorisasi siswa yang sama dengan PDF web: orang tua hanya anaknya, tutor hanya siswa yang diajar.
- Password/peran yang berubah otomatis mencabut token API, sesi database, dan remember token. Token baru mempunyai expiry; batas global 30 hari juga berlaku pada token lama. `SANCTUM_EXPIRATION` dapat diatur dalam menit, minimum satu menit.
- Login API dibatasi lima permintaan per akun/IP dan 20 per IP dalam 15 menit; respons pembatasan mempertahankan header `Retry-After`. Gunakan cache database atau Redis bersama antar-instance.
- Materi memakai allowlist MIME/ekstensi dan ukuran maksimum 12 MB. Semua FileUpload memakai ekstensi berdasarkan isi berkas, bukan ekstensi nama kiriman pengguna.
- Materi, foto absensi, surat izin/dokter, dan bukti transfer GOTAPS yang baru disimpan pada disk lokal privat. Komponen unggahan privat menolak path yang bukan lampiran asli record atau hasil unggahan baru, termasuk ketika meminta URL preview. Rute disk privat memakai `/private-storage`, terpisah dari symlink dan aturan blokir `/storage`.
- Foto absensi diberikan sebagai URL bertanda tangan yang berlaku lima menit, setelah API memeriksa izin. Siapa pun yang memegang URL tersebut dapat membukanya selama masa berlakunya; jangan membagikannya. Lampiran Filament privat juga memakai temporary URL lima menit.
- Service worker versi 2 menghapus cache halaman lama dan hanya menyimpan aset publik yang masuk allowlist. Navigasi offline menampilkan halaman offline umum, bukan salinan halaman siswa. Formulir yang sudah terbuka masih dapat memakai antrean offline yang ada.
- Respons aplikasi, termasuk error, memakai `no-store`, `nosniff`, perlindungan framing, referrer policy, dan CSP yang membatasi object, base URI, framing, serta tujuan formulir. CSP ini belum merupakan pembatasan script yang menyeluruh; kompatibilitas Filament/Alpine tetap dipertahankan. HSTS ditambahkan pada respons HTTPS di production. Cookie sesi Secure menjadi default production.
- Proxy tidak lagi dipercaya secara otomatis. `TRUSTED_PROXIES` harus berisi ingress yang benar.
- Apache Docker menolak ekstensi executable pada `/storage`, dan menutup akses URL publik untuk empat kategori lampiran sensitif di atas, termasuk salinan lama sebelum migrasi.
- Expo memakai SecureStore 14.2.4 yang sesuai SDK 53. Token lama dalam AsyncStorage dihapus; pengguna harus login kembali setelah memperbarui aplikasi. Versi web menyimpan token hanya di memori dan meminta login kembali setelah reload. Build produksi menolak konfigurasi API tanpa HTTPS.
- Laravel diperbarui ke 12.71.0, Livewire 3.8.11, Dompdf 3.1.6, serta patch dependency Guzzle, CommonMark, Flysystem, dan Symfony. Filament tetap seri 3 dan Expo tetap SDK 53.
- Lifecycle script dependency npm diblokir melalui `.npmrc` pada root dan mobile. Build proyek tetap dijalankan secara eksplisit melalui `npm run build`/Expo. Jangan mengaktifkan semua install script tanpa meninjau sumber paketnya.
- Seeder akun contoh menolak environment production. PPDB memeriksa ulang kode dengan row lock di dalam transaksi sebelum digunakan.

## Penerapan pada server yang sudah berisi data

Perubahan source lokal belum merupakan deployment ke server. Backup database serta direktori storage sebelum migrasi, dan uji rilis di staging.

1. Pasang dependency berdasarkan lockfile baru. `composer install --no-dev --no-interaction` memakai hook Laravel/Filament proyek yang sudah ada; `npm ci` dan `npm run build` membangun aset web. Dockerfile sudah menangani build aset dan konfigurasi Apache baru.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`, `SESSION_DRIVER=database`, dan `SESSION_SECURE_COOKIE=true`. Set `TRUSTED_PROXIES` ke IP/CIDR ingress. `*` hanya tepat bila backend benar-benar terisolasi di belakang ingress yang menyaring header Forwarded. Gunakan store cache database/Redis yang sama untuk seluruh instance.
3. Tinjau lampiran lama, kemudian pindahkan melalui perintah di bawah. Tidak perlu mengubah path pada database; hanya disk penyimpanannya yang berubah. Default perintah hanya pratinjau. `--apply` menyalin berkas yang dirujuk record, memverifikasi lokasi dan checksum, lalu menghapus salinan publik. Perbedaan isi tujuan, path tidak valid, atau file hilang menghasilkan exit code gagal dan tidak menghapus sumber tersebut. Perintah dapat dijalankan ulang. Jangan membuka kembali direktori publik untuk mengatasi lampiran lama yang belum dipindahkan.

```sh
php artisan security:privatize-uploads
php artisan security:privatize-uploads --apply
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
```

4. Pastikan disk privat persisten antar-deployment dan disertakan dalam backup. Pada host non-Docker, terapkan aturan setara `docker/upload-security.conf`: tolak eksekusi skrip unggahan dan akses publik direktori sensitif. Larangan Apache di Docker tidak otomatis berlaku pada Nginx atau `artisan serve`.
5. Saat membangun mobile, isi `EXPO_PUBLIC_API_BASE_URL=https://domain-anda/api` sesuai `mobile/.env.example`, lalu buat ulang aplikasi native karena SecureStore menambah modul/plugin native. Bundle JS Android berhasil diekspor secara lokal; APK/IPA, Keychain/Keystore, dan perangkat fisik belum diuji.
6. Setelah pengguna online, service worker baru akan menggantikan versi lama dan membersihkan cache halaman lama. Perangkat yang sepenuhnya offline belum bisa menerima pembaruan ini. Audit antrean IndexedDB/retensi draft tetap merupakan pekerjaan operasional lanjutan.
7. Ganti atau hapus kredensial akun demo bila pernah dipasang pada produksi; penolakan seeder baru tidak menghapus akun yang sudah ada. Periksa konfigurasi HTTPS, proxy, header, login, izin siswa, dan tautan lampiran pada deployment sebenarnya.

## Verifikasi

Perintah pemeriksaan:

```sh
php artisan test --compact
php vendor/bin/pint --test --dirty
composer validate --strict
composer audit --locked
npm run test:security
npm run build
cd mobile
npm run test:security
npx expo export --platform android --output-dir .security-export
npm audit --package-lock-only
```

Tes mencakup penolakan peran tanpa izin, pembatasan data siswa, pencabutan token otomatis, expiry, throttle, unggahan berekstensi PHP, penyimpanan privat, penolakan pemalsuan path lampiran, expiry URL foto, migrasi file beserta checksum, cache PWA, dan penyimpanan token native/web. Tes sebelumnya tetap dipertahankan.

Hasil: **416 tes suite menyeluruh lulus (1.132 assertion)**, diikuti **14 tes fokus lulus (72 assertion)** setelah penyempurnaan rute privat, CSP, dan konfigurasi proxy. Kedua kelompok saling tumpang tindih dan tidak dijumlahkan sebagai tes unik. Tiga tes service worker dan dua tes penyimpanan token mobile lulus. Pint, `git diff --check`, validasi Composer, serta pemasangan ulang `npm ci --ignore-scripts` pada kedua proyek berhasil. Peringatan metadata doc-comment PHPUnit dan VM Modules Node berasal dari tooling pengujian.

Build web dan ekspor bundle Android berhasil. Smoke test HTTP lokal mendapatkan 200 untuk login `/m`, `/admin`, `/guru`, dan `/ortu`, serta 401 untuk `/api/profile` tanpa autentikasi; respons memuat header keamanan dan `no-store`. Browser automation tidak tersedia karena host koneksi browser tidak aktif. Docker/Apache tidak dapat dijalankan karena Docker tidak tersedia di lingkungan ini; aturan server perlu diuji di staging.

## Advisory mobile yang masih tersisa

Setelah patch, audit Composer dan npm root tidak melaporkan advisory. Audit mobile masih melaporkan **17 paket: 1 high, 15 moderate, 1 low; tidak ada critical**. Angka ini mencakup propagasi dependency induk dan bukan 17 exploit terpisah.

- **High `image-size` 1.2.1** dipakai Metro pada komputer build untuk membaca aset lokal, bukan untuk menerima unggahan melalui API atau memproses gambar jaringan pada aplikasi native. Versi perbaikan 2.0.3 mengubah bentuk API CommonJS yang dipakai Metro SDK 53, sehingga tidak dipaksakan lewat override. Sampai SDK/Metro yang kompatibel dapat diperbarui, hanya bangun dari repository/aset yang dipercaya dan jangan membuka bundler pada jaringan publik. Ini pembatasan jangkauan, bukan patch terhadap paket rentan. Peninjauan ulang: **8 Desember 2026**, atau lebih awal bila menerima aset yang tidak dipercaya.
- **Moderate** terkait glob/minimatch, UUID dan rantai Expo CLI/config/prebuild; **low** terkait deepmerge. Jalur ini terutama pengembangan/build. Jangan mengolah project/config tak dipercaya atau mengekspos dev server ke internet. Upgrade mayor otomatis yang ditawarkan audit menuju Expo 58 tidak diterapkan karena `mobile/AGENTS.md` mematok SDK 53. Peninjauan ulang: **8 Desember 2026**, dengan pengujian migrasi SDK terpisah.
- PostCSS dalam rantai Metro ditimpa ke seri 8.5 yang sudah ditambal melalui `overrides`; bundle Android digunakan untuk memeriksa kompatibilitas override tersebut.

Pemeriksaan native SecureStore memakai mock batas OS; keberhasilan unit test tidak menggantikan pengujian pada Android/iOS nyata. Audit dependency adalah snapshot advisory pada tanggal pemeriksaan, bukan jaminan tidak ada kerentanan lain.

## Rujukan implementasi

- [Migrasi resmi Laravel 11 ke 12](https://laravel.com/docs/12.x/upgrade).
- [Pencabutan dan expiry token Sanctum](https://laravel.com/docs/12.x/sanctum).
- [Disk privat, nama, dan validasi unggahan Filament 3](https://filamentphp.com/docs/3.x/forms/fields/file-upload).
- [Dokumentasi SecureStore dalam sumber Expo SDK 53](https://github.com/expo/expo/blob/sdk-53/docs/pages/versions/v53.0.0/sdk/securestore.mdx).
- [Advisory parsing JXL/HEIF image-size](https://github.com/advisories/GHSA-5p2g-fcmc-qvqq) dan [ICNS](https://github.com/advisories/GHSA-w3rx-r6r6-pgpr).
