# Analisis aplikasi dan audit keamanan

Tanggal: 8 November 2026. Basis kode: commit `98f63e5` dan working tree lokal.

> Ini adalah catatan temuan sebelum perbaikan. Implementasi dan langkah penerapan perbaikannya dicatat dalam [SECURITY_HARDENING.md](SECURITY_HARDENING.md).

## Kesimpulan

Aplikasi sudah memiliki kontrol dasar yang baik, tetapi belum layak dinyatakan aman untuk produksi. Prioritas utama adalah unggahan berkas yang memungkinkan ekstensi PHP masuk ke penyimpanan publik, otorisasi API yang gagal menolak peran tanpa izin, dan token API yang tidak dicabut saat reset password. Aplikasi memproses data anak, nilai, absensi, dan pembayaran sehingga dampak kebocorannya signifikan.

Audit ini tidak mengubah kode aplikasi, konfigurasi, atau dependensi. Pengujian memakai SQLite in-memory dan penyimpanan palsu; tidak memakai data produksi. Berkas probe sementara berada di direktori temporary, bukan menjadi tes permanen proyek.

## Gambaran aplikasi dan batas kepercayaan

- Backend Laravel 11.54.0 dengan Filament 3.3.54 dan Livewire 3.8.2: panel admin, guru, dan orang tua.
- PWA guru `/m`: autentikasi sesi, formulir nilai/jurnal, service worker, dan antrean offline di IndexedDB.
- REST API `/api`: autentikasi token Sanctum, data siswa, jadwal, rapor, tagihan, dan unggahan absensi.
- Aplikasi Expo SDK 53 untuk orang tua memakai API dan menyimpan token di perangkat.
- PPDB: formulir publik yang dibuka dengan kode akses; integrasi Watzap untuk pengiriman pesan; ekspor PDF dan spreadsheet.
- Docker produksi menggunakan Apache/mod_php dan membuat symlink `public/storage` ke storage publik.

Batas kepercayaan utama: pengguna anonim ke login/PPDB, pengguna login ke data siswa, guru ke penyimpanan unggahan, sesi ke token API, serta server ke cache/perangkat dan layanan WhatsApp. Aset utama: kredensial, data identitas anak/wali, nilai, bukti pembayaran, dan integritas tindakan admin.

## Temuan berdasarkan prioritas

### SEC-01 — Kritis: unggahan Materi menerima ekstensi PHP pada disk publik

**Bukti:** `app/Filament/Resources/MaterialResource.php:84` mendefinisikan `FileUpload` tanpa allowlist jenis atau ekstensi. Default disk Filament adalah `public` (`vendor/filament/support/config/filament.php:44`). Implementasi yang terpasang membuat nama acak tetapi mempertahankan ekstensi asli (`vendor/filament/forms/src/Components/BaseFileUpload.php:183`).

**Verifikasi:** probe Livewire login sebagai tutor di panel guru, mengisi formulir Materi dengan `audit.php` berisi teks penanda tidak berbahaya, lalu memanggil `create`. Validasi berhasil, data materi tersimpan, path tetap berakhiran `.php`, dan berkas ada di disk publik palsu.

**Dampak:** akun guru dapat menyimpan berkas PHP di direktori yang dipublikasikan. `Dockerfile:15` memakai `php:8.2-apache`, dan `docker/start.sh:16` membuat symlink storage publik. Jika handler PHP berlaku pada direktori tersebut, akses URL berkas berpotensi menjalankan kode dengan hak proses web dan membuka akses ke konfigurasi/database. Penerimaan unggahan terbukti; eksekusi kode di container atau server produksi tidak diuji. Tingkat kritis didasarkan pada rangkaian konfigurasi deployment yang disediakan.

**Perbaikan:** batasi MIME, ekstensi, dan ukuran secara eksplisit; jangan izinkan konten aktif seperti PHP/HTML/SVG tanpa kebutuhan dan penanganan khusus. Simpan materi di disk privat dan unduh melalui controller berotorisasi. Pada web server, larang eksekusi skrip di seluruh direktori unggahan sebagai pertahanan tambahan. Nama acak saja tidak cukup.

### SEC-02 — Tinggi: otorisasi API membolehkan peran tanpa izin membaca data siswa

**Bukti:** `app/Http/Controllers/Api/StudentController.php:96` hanya memeriksa kepemilikan bila `isParent()` bernilai benar. Semua peran lain lolos, termasuk peran tambahan atau peran tak dikenal. `/api/login` juga menerbitkan token untuk setiap akun dengan kredensial benar, tanpa memeriksa izin penggunaan API. `ScheduleController.php:30` memiliki pola serupa: peran di luar parent/tutor mendapat query tanpa pembatasan.

**Verifikasi:** akun sintetis berperan `audit_no_permissions` berhasil login melalui `/api/login`, kemudian mengakses `/api/students/{id}/spp` untuk siswa yang tidak terkait. Respons HTTP 200 memuat ID siswa tersebut. Tidak ada proses pendaftaran publik atau pemilihan peran oleh penyerang yang diasumsikan; prasyaratnya adalah memiliki kredensial akun yang sudah ada dengan peran yang tidak semestinya mendapat akses.

**Dampak:** pembatasan menu/panel dapat dilewati lewat API. Pola otorisasi yang sama digunakan oleh endpoint tagihan, rapor, dan absensi. Tutor juga diizinkan membaca seluruh siswa di API, sedangkan akses rapor web dibatasi ke siswa yang diajar melalui `AuthorizesReportAccess`; perbedaan ini perlu diselaraskan dengan kebijakan lembaga.

**Perbaikan:** gunakan kebijakan otorisasi bersama di web dan API; tolak secara default. Super admin dapat diberi akses eksplisit, orang tua hanya anaknya, dan guru hanya siswa yang ditangani bila itu kebijakan yang dimaksud. Peran tambahan harus diperiksa berdasarkan izin, bukan dianggap setara admin. Tambahkan tes negatif untuk peran tambahan, tak dikenal, dan guru yang tidak mengajar siswa target.

### SEC-03 — Tinggi: reset password tidak mencabut token API

**Bukti:** aksi reset di `app/Filament/Resources/UserResource.php:190` memanggil `User::invalidateSessions()`. Metode di `app/Models/User.php:227` mengganti remember token dan menghapus sesi database, tetapi tidak menghapus token Sanctum. Komentarnya menyebut token tidak pernah diterbitkan, padahal `Api/AuthController.php:39` masih menerbitkannya. `config/sanctum.php:53` mengatur `expiration` ke `null`.

**Verifikasi:** buat token, ubah password, panggil `invalidateSessions()`, lalu gunakan token lama untuk `/api/profile`. Respons tetap HTTP 200 dan baris token masih ada. Probe menguji operasi yang sama dengan aksi reset, bukan klik tombol panel.

**Dampak:** pemegang token curian tetap dapat mengakses API setelah admin mencoba memutus akses melalui reset password. Tanpa expiry, token dapat tetap berlaku sampai dicabut secara eksplisit.

**Perbaikan:** cabut seluruh token pada reset password/pencabutan akses, terapkan umur token sesuai kebutuhan, dan samakan kebijakan sesi dengan API. Perubahan password melalui halaman EditUser juga perlu memakai alur pencabutan yang sama.

Dokumentasi resmi menjelaskan bahwa token Sanctum tidak kedaluwarsa secara default dan pencabutannya dilakukan melalui relasi token: [Laravel Sanctum](https://laravel.com/docs/11.x/sanctum#revoking-tokens).

### SEC-04 — Tinggi: login API tidak memiliki pembatasan percobaan di aplikasi

**Bukti:** `routes/api.php:16` mendaftarkan `/api/login` tanpa middleware throttle. `bootstrap/app.php` juga tidak mengaktifkan pembatasan API global. Login PWA `/m/login` sudah memakai `throttle:6,1`, tetapi perlindungan itu tidak berlaku pada login API yang memeriksa password akun yang sama.

**Verifikasi:** 15 permintaan login gagal berurutan dari sumber yang sama seluruhnya mendapat HTTP 422; tidak ada HTTP 429.

**Dampak:** endpoint menjadi jalur brute force/credential stuffing dan dapat membebani hashing password. WAF atau reverse proxy produksi mungkin menambahkan perlindungan, tetapi konfigurasi tersebut tidak tersedia untuk diperiksa.

**Perbaikan:** terapkan limiter berbasis IP dan identitas akun, gunakan store bersama antar-instance, serta tambahkan pengujian yang memastikan pembatasan benar-benar berlaku. Pertimbangkan dampak proxy tepercaya terhadap penentuan IP.

### SEC-05 — Tinggi: cache PWA mempertahankan halaman privat setelah logout

**Bukti:** `public/sw.js:84` memasukkan setiap navigasi sukses ke `erapot-page-v1`; kunci cache berdasarkan URL, tanpa identitas pengguna. Saat jaringan gagal, `public/sw.js:89` mengembalikan salinan tersebut. Permintaan POST logout dilewatkan tanpa pembersihan cache. Tidak ditemukan pembersihan cache logout di kode yang diperiksa. Service worker didaftarkan di `/sw.js` dan tidak membatasi cache navigasi ke halaman publik.

**Verifikasi:** simulasi Node terhadap kode service worker aktual menyimpan respons privat `/m/`, memproses POST logout, lalu membuat jaringan gagal. Navigasi ke URL yang sama mengembalikan halaman privat sebelumnya. Ini simulasi deterministik handler, bukan pengujian browser/perangkat nyata.

**Dampak:** pengguna berikutnya pada profil browser/perangkat yang sama dapat melihat halaman milik sesi sebelumnya saat offline. Karena worker berlingkup root, kondisi ini juga dapat memengaruhi halaman panel lain setelah worker mengendalikan browser.

**Perbaikan:** hentikan cache umum untuk respons berautentikasi. Jika kebutuhan offline dipertahankan, gunakan penyimpanan terbatas per pengguna dan mekanisme penghapusan eksplisit saat logout/pergantian akun/pencabutan akses. Uji skenario perangkat bersama. Header `no-store` saja tidak menggantikan perbaikan kode yang secara eksplisit memanggil Cache API.

### SEC-06 — Tinggi: dependensi rentan dan Laravel 11 telah melewati dukungan keamanan

Hasil pemeriksaan lockfile pada tanggal audit:

| Pemeriksaan | Hasil |
| --- | --- |
| `composer audit --locked --format=json` | 44 entri advisory pada 12 paket: 1 critical, 13 high, 15 medium, 4 low, 11 tanpa severity |
| `npm audit --package-lock-only --json` di root | 8 paket terdampak: 2 critical, 5 high, 1 moderate |
| Perintah npm yang sama di `mobile/` | 36 paket terdampak: 1 critical, 17 high, 17 moderate, 1 low |

Angka Composer adalah entri advisory, bukan 44 celah unik; ada entri duplikat untuk masalah Laravel. Angka npm menghitung paket, termasuk dependensi induk yang ikut ditandai, bukan jumlah exploit. Ketiga angka tidak boleh dijumlahkan menjadi jumlah celah aplikasi.

Paket Composer yang ditandai: dompdf/dompdf, guzzlehttp/guzzle, laravel/framework, league/commonmark, league/flysystem, livewire/livewire, symfony/html-sanitizer, symfony/http-foundation, symfony/http-kernel, symfony/mime, symfony/routing, dan symfony/yaml.

Penilaian jangkauan:

- Laravel 11.54.0 adalah dependency runtime; Laravel 11 berakhir dukungan keamanan pada **12 Maret 2026**, menurut [kebijakan dukungan resmi](https://laravel.com/docs/11.x/releases#support-policy). Rencanakan migrasi ke versi yang masih didukung dan kompatibel dengan Filament beserta PHP proyek.
- Advisory critical Laravel menyangkut `Illuminate\\Auth\\TokenGuard`. Konfigurasi yang diperiksa memakai session guard dan Sanctum, sehingga jalur eksploit spesifik itu **belum teridentifikasi aktif**. Jangan menyamakan temuan scanner tersebut dengan bypass login yang terbukti pada aplikasi. Lihat [advisory maintainer Laravel](https://github.com/laravel/framework/security/advisories/GHSA-f9x3-7vq9-cph6).
- Livewire 3.8.2 berada pada rentang terdampak [DOM XSS saat penanganan state](https://github.com/livewire/livewire/security/advisories/GHSA-g3hc-697w-wm82). Livewire digunakan panel; prasyarat exploit belum direproduksi. Advisory mencantumkan perbaikan seri 3 pada 3.8.3.
- Dompdf 3.1.5 dipakai ekspor PDF dan ditandai advisory pembacaan berkas/DoS melalui input tertentu. Jalur dari input pengguna menuju bentuk input berbahaya tersebut belum terbukti. Audit melaporkan rentang terdampak di bawah 3.1.6.
- Critical npm root berasal dari shell-quote dan propagasinya ke concurrently, terutama jalur tooling pengembangan. Ini bukan bukti endpoint produksi dapat menjalankan perintah. Vite juga merupakan tooling build/dev; jangan membuka dev server ke internet.
- Axios ditandai di root dan mobile. Sebagian advisory menyangkut adapter Node/HTTP2 sehingga tidak otomatis berlaku pada React Native. Kondisi tiap advisory harus diperiksa sebelum menentukan dampak aplikasi.
- Expo membawa banyak dependency tooling sebagai dependency biasa. Hasil mobile tidak otomatis berarti semuanya ada atau dapat dieksploitasi dalam binary ponsel. Beberapa saran npm memerlukan major upgrade Expo; proyek mematok SDK 53 sehingga upgrade perlu direncanakan dan diuji, bukan memakai `audit fix --force`.

**Perbaikan:** prioritaskan dependency runtime dan jalur yang dapat menerima input penyerang, lakukan upgrade terkontrol dengan pengujian kompatibilitas, lalu ulangi ketiga audit. Audit ini tidak mengubah lockfile atau memasang paket baru.

### SEC-07 — Sedang: foto absensi ditempatkan pada storage publik

**Bukti:** `Api/AttendanceController.php:65` menyimpan foto pada disk `public`; konfigurasi disk di `config/filesystems.php` dan symlink startup mengekspos berkas lewat `/storage`. `AttendanceResource.php` secara eksplisit mengeluarkan URL lampiran.

**Dampak:** siapa pun yang mendapatkan URL dapat mengakses foto tanpa pemeriksaan kepemilikan siswa. Nama acak mengurangi kemungkinan menebak URL, tetapi bukan otorisasi. Temuan didasarkan pada konfigurasi storage; tidak dilakukan pengambilan foto dari server produksi.

Surat dokter/izin di `StudentPermitResource.php:96` dan bukti transfer di `FosterContributionResource.php:81` juga memakai FileUpload tanpa disk privat eksplisit; dengan default Filament, perlu dipindahkan ke penyimpanan terlindungi.

**Perbaikan:** gunakan storage privat dan endpoint unduh yang memeriksa pengguna serta hubungan dengan siswa/transaksi, atau signed URL berumur pendek setelah otorisasi.

### SEC-08 — Sedang: token Expo disimpan di AsyncStorage

**Bukti:** `mobile/src/services/auth.js:18` menyimpan Bearer token melalui AsyncStorage, dan interceptor API membacanya pada setiap request.

**Dampak:** AsyncStorage tidak terenkripsi; token lebih mudah diambil bila penyimpanan aplikasi/perangkat terekspos. Ini membutuhkan akses ke perangkat/data aplikasi dan bukan berarti aplikasi lain otomatis dapat membacanya. Dampak diperbesar oleh token yang tidak kedaluwarsa serta tidak dicabut ketika password direset.

**Perbaikan:** gunakan fasilitas penyimpanan kredensial OS, misalnya Expo SecureStore yang sesuai SDK 53, dan pastikan token dihapus pada logout. Dokumentasi resmi [keamanan React Native](https://reactnative.dev/docs/security#async-storage) secara eksplisit tidak menganjurkan AsyncStorage untuk token.

## Risiko tambahan yang perlu diverifikasi

Temuan berikut belum dikategorikan sebagai exploit produksi yang terbukti:

- **Konfigurasi deployment:** `.env` lokal dan `.env.example` memakai `APP_DEBUG=true`/`APP_ENV=local`. Ini wajar untuk development, tetapi produksi harus memastikan debug mati, environment production, cookie Secure, dan HTTPS aktif. Nilai rahasia tidak dicetak atau disalin dalam laporan.
- **Header keamanan:** tidak ditemukan konfigurasi CSP, HSTS, X-Content-Type-Options, atau perlindungan framing pada middleware/Apache yang diperiksa. Reverse proxy produksi mungkin menambahkannya; perlu pemeriksaan respons pada deployment sebenarnya.
- **Proxy:** `bootstrap/app.php:29` mempercayai seluruh proxy. Ini hanya tepat bila aplikasi selalu berada di belakang ingress yang menyaring header forwarded dan tidak dapat diakses langsung. Tanpa jaminan tersebut, spoofing IP dapat memengaruhi limiter dan log audit.
- **Akun contoh:** `UserSeeder` membuat akun contoh dengan password yang diketahui publik; startup Docker tidak menjalankan seeder, sehingga keberadaan akun tersebut di produksi belum diketahui. Jangan menyebarkan akun contoh ke produksi.
- **Transport Expo:** `mobile/src/config.js` hanya berisi URL HTTP lokal/emulator. Ini belum membuktikan kebocoran produksi; sebelum distribusi, perlu konfigurasi endpoint HTTPS produksi yang terpisah.
- **Penggunaan kode PPDB bersamaan:** pemeriksaan `isUsable()` dilakukan sebelum transaksi tanpa row lock; kolom `registration_access_code_id` tidak unik. Dua sesi berbeda dengan kode yang sama berpotensi mengirim pendaftaran bersamaan pada database yang mendukung konkurensi. Belum diuji paralel. Gunakan konsumsi kode atomik/locking dan constraint sesuai aturan satu kode satu pendaftaran.
- **Retensi data:** log perubahan dapat menyimpan salinan PII sebelum/sesudah, dan antrean offline mempertahankan data pengguna di perangkat. Tidak ditemukan kebijakan retensi/penghapusan menyeluruh pada bagian yang diperiksa; perlu keputusan operasional dan verifikasi tambahan.

## Kontrol yang sudah ada

- Hash password melalui fasilitas Laravel; password dan remember token disembunyikan dari serialisasi serta dikecualikan dari log perubahan.
- CSRF dipasang pada panel dan formulir web; login PWA meregenerasi sesi, logout menginvalidasi sesi dan mengganti CSRF token.
- Pembatasan per siswa/rombel sudah ada pada sejumlah resource portal dan controller PDF.
- Validasi presensi memastikan orang tua terkait dengan siswa, tutor terkait jadwal, siswa terdaftar, dan foto maksimum 5 MB.
- Pengumuman memiliki penyaringan HTML; query raw yang diperiksa memakai parameter binding atau ekspresi statis.
- `.env` dan database SQLite tidak tercatat sebagai file tracked; `.dockerignore` juga mengecualikannya. Pencarian heuristik terbatas terhadap file teks tracked tidak menemukan kunci privat/provider key; hasil ini bukan audit seluruh riwayat Git atau jaminan tidak ada rahasia.

## Verifikasi dan keterbatasan

Perintah tes terarah:

```powershell
php artisan test --compact --filter='ApiTest|DataScopingTest|PanelAccessTest|ManajemenPenggunaTest|MobileAppTest|PenerimaanSantriTest'
```

Hasil: **82 tes lulus, 256 assertion**, durasi 30,22 detik. Ada peringatan metadata doc-comment PHPUnit yang deprecated. Seluruh suite proyek tidak dijalankan.

Empat probe keamanan sementara: **4 tes lulus, 11 assertion**. Kelulusan di sini berarti empat perilaku rentan berhasil direproduksi: peran tak dikenal membaca data siswa, token bertahan setelah reset/pencabutan sesi, login tanpa throttle, dan unggahan `.php` publik. Ini bukan tes bahwa aplikasi aman. Simulasi service worker juga mengembalikan halaman privat setelah logout ketika offline.

Audit mencakup penelusuran source terarah, pengujian Laravel/Livewire lokal, simulasi handler service worker, audit lockfile Composer/npm, dan pemeriksaan dokumentasi/advisory resmi. Belum mencakup pentest deployment aktif, eksekusi berkas di Apache, pengujian browser/perangkat nyata, build APK/IPA, pemindaian image Docker, seluruh riwayat Git, akses database produksi, backup, atau konfigurasi layanan eksternal. Tidak ada pesan WhatsApp yang dikirim. Beberapa advisory hanya diketahui cocok versinya dan belum dibuktikan dapat dijangkau penyerang.

## Urutan perbaikan

1. Tutup unggahan berkas executable dan cegah eksekusi skrip dalam direktori upload.
2. Satukan otorisasi data siswa untuk API/web dan tolak peran yang tidak diberi izin.
3. Cabut token pada reset/pencabutan akses serta batasi umur token.
4. Tambahkan pembatasan login API dan verifikasi konfigurasi proxy.
5. Hilangkan cache privat lintas sesi dan lindungi akses lampiran.
6. Migrasikan framework ke versi yang didukung, perbarui dependency runtime/tooling secara terkontrol, lalu ulangi audit.
7. Terapkan penyimpanan token OS pada Expo dan verifikasi konfigurasi produksi sebenarnya.

Kriteria minimal sebelum penggunaan produksi: temuan SEC-01 sampai SEC-05 diperbaiki dengan tes regresi yang menolak skenario penyalahgunaan, dependency runtime ditriase/ditambal, dan konfigurasi deployment nyata diverifikasi.
