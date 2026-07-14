# Panduan Menjalankan Sistem Homeschooling

Panduan ini menjelaskan cara menjalankan seluruh sistem: **Backend API + Admin Dashboard** (Laravel) dan **Mobile App** (Expo).

---

## 1. Prasyarat

Pastikan sudah terpasang:

| Kebutuhan | Versi | Cek |
|---|---|---|
| PHP | 8.2+ | `php --version` |
| Composer | 2.x | `composer --version` |
| Node.js | 18+ (disarankan 20) | `node --version` |
| Expo Go (di HP) *atau* Emulator Android / iOS Simulator | terbaru | — |

> **Database:** Proyek ini memakai **SQLite** (`database/database.sqlite`), jadi **tidak perlu** menyalakan MySQL/XAMPP.

---

## 2. Struktur Proyek

```
home_schooling/
├── app/ config/ database/ routes/ ...   # Backend Laravel 11 + Admin Filament
├── database/database.sqlite             # Database SQLite
├── mobile/                              # Aplikasi mobile Expo SDK 53
└── PANDUAN.md                           # (file ini)
```

---

## 3. Menjalankan Backend + Admin Dashboard

### 3a. Persiapan awal (hanya sekali)

Jika baru meng-clone proyek / dependency belum ada, jalankan dari folder `home_schooling`:

```bash
composer install
php artisan key:generate        # jika APP_KEY belum ada
php artisan migrate --seed      # buat tabel + data contoh
php artisan storage:link        # agar file upload bisa diakses publik
```

> Jika sudah pernah setup (seperti sekarang), lewati langkah ini.
> Untuk **reset ulang** data ke kondisi awal: `php artisan migrate:fresh --seed`.

### 3b. Menyalakan server

```bash
php artisan serve --host=0.0.0.0 --port=8001
```

Server berjalan di **http://127.0.0.1:8001**.

> **Kenapa port 8001?** Di mesin ini port **8000** sudah dipakai aplikasi lain, jadi proyek ini memakai **8001** (sudah disetel di `mobile/src/config.js`). Jika di mesin Anda port 8000 bebas, boleh pakai 8000 — cukup samakan nilainya di `config.js`.
>
> `--host=0.0.0.0` diperlukan agar HP fisik / emulator Android bisa mengakses backend.

### 3c. Membuka Admin Dashboard

Buka browser: **http://127.0.0.1:8001/admin**

Login sebagai **Super Admin**:

| Email | Password |
|---|---|
| `admin@homeschooling.test` | `password` |

Di dashboard tersedia menu: **Pengguna**, **Mata Pelajaran**, **Materi**, dan **Jadwal**.

> Catatan: hanya peran **Super Admin** & **Tutor** yang bisa masuk Admin Dashboard. Orang tua & siswa memakai aplikasi mobile.

---

## 4. Daftar Akun (dari Seeder)

Semua akun memakai password: **`password`**

| Peran | Email |
|---|---|
| Super Admin | `admin@homeschooling.test` |
| Tutor | `budi.tutor@homeschooling.test` |
| Tutor | `sari.tutor@homeschooling.test` |
| Orang Tua | `andi.parent@homeschooling.test` |
| Orang Tua | `rina.parent@homeschooling.test` |

> **Catatan:** **Siswa/Santri adalah data terpisah, BUKAN akun login.** Yang login hanya Admin, Tutor, dan Orang Tua. Data siswa (Dina, Eko, Fajar, Siti) dikelola lewat Admin Dashboard → menu **Siswa / Santri**.
>
> **Bapak Andi** adalah orang tua dari **Dina** (Kelas 3 SD) & **Eko** (Kelas 5 SD) — cocok untuk mencoba Dashboard Parent di mobile. **Ibu Rina** orang tua dari **Fajar** & **Siti**.

### Menu Admin Dashboard

- **Data Master:** Kampus / Rumah Belajar, Siswa / Santri
- **Akademik:** Mata Pelajaran, Materi, Jadwal, Rapot
- **Keuangan:** Pembayaran SPP
- **Sarana & Prasarana:** Sarpras (inventaris per kampus)
- **Manajemen Pengguna:** Pengguna

---

## 5. Menjalankan Mobile App

### 5a. Persiapan awal (hanya sekali)

```bash
cd mobile
npm install
```

### 5b. Hubungkan ke Backend

Buka `mobile/src/config.js` dan sesuaikan alamat backend:

- **Emulator Android:** `http://10.0.2.2:8000` (sudah default)
- **iOS Simulator / Web:** `http://127.0.0.1:8000` (sudah default)
- **HP fisik (Expo Go):** ganti ke **IP LAN komputer Anda**, contoh:
  ```js
  default: "http://192.168.1.10:8000",
  ```
  Cari IP dengan `ipconfig` (Windows) → cari "IPv4 Address". Pastikan HP & komputer di WiFi yang sama, dan backend dijalankan dengan `--host=0.0.0.0`.

### 5c. Menyalakan aplikasi

```bash
cd mobile
npx expo start
```

> **Jika Expo langsung crash** dengan error `TypeError: Body is unusable` (terjadi saat cek versi dependency online), jalankan dalam mode offline:
> ```bash
> # Windows PowerShell
> $env:EXPO_OFFLINE=1; npx expo start
> # Git Bash / macOS / Linux
> EXPO_OFFLINE=1 npx expo start
> ```

Lalu pilih:
- **Scan QR code** dengan aplikasi **Expo Go** di HP, atau
- Tekan **`a`** untuk Android Emulator, **`i`** untuk iOS Simulator, **`w`** untuk browser.

### 5d. Mencoba aplikasi

1. Di layar **Login**, masuk sebagai orang tua: `andi.parent@homeschooling.test` / `password`.
2. Masuk ke **Dashboard**: menampilkan daftar anak (Dina & Eko) dan jadwal belajar **hari ini**.

> Agar jadwal muncul di dashboard "hari ini", pastikan ada jadwal bertanggal hari ini dengan Dina/Eko sebagai peserta. Buat/edit lewat Admin Dashboard (menu **Jadwal**), lalu tarik layar ke bawah (pull-to-refresh) di aplikasi untuk memperbarui.

---

## 6. Ringkasan Endpoint API

Base URL: `http://127.0.0.1:8001/api`

| Method | Endpoint | Auth | Fungsi |
|---|---|---|---|
| POST | `/login` | — | Login, dapat token Bearer |
| GET | `/profile` | ✓ | Profil user (parent + daftar anak) |
| POST | `/logout` | ✓ | Hapus token aktif |
| GET | `/schedules` | ✓ | Jadwal sesuai peran (`?date=YYYY-MM-DD` opsional) |
| POST | `/attendances` | ✓ | Submit presensi/logbook + upload foto |
| GET | `/children` | ✓ | Daftar anak (siswa) milik orang tua |
| GET | `/students/{id}/spp` | ✓ | Riwayat SPP anak + jumlah tunggakan |
| GET | `/students/{id}/report-cards` | ✓ | Rapot + nilai anak |
| GET | `/students/{id}/attendances` | ✓ | Riwayat absensi anak |

Contoh login via cURL:

```bash
curl -X POST http://127.0.0.1:8001/api/login \
  -H "Accept: application/json" \
  -d "email=andi.parent@homeschooling.test&password=password"
```

---

## 7. Menjalankan Test (opsional)

Dari folder `home_schooling`:

```bash
php artisan test
```

Mencakup 20 pengujian: akses Admin Dashboard, autentikasi API, filter jadwal parent, dan submit presensi.

---

## 8. Troubleshooting

| Masalah | Solusi |
|---|---|
| Mobile gagal konek / "Network Error" | Pastikan backend jalan dengan `--host=0.0.0.0`, IP di `config.js` benar, HP & PC satu WiFi. |
| Login gagal padahal password benar | Pastikan backend berjalan & `migrate --seed` sudah dijalankan. |
| Foto presensi tidak tampil | Jalankan `php artisan storage:link`. |
| Bundling mobile error soal `react-native-worklets` | Jalankan `cd mobile && npm install nativewind@4.1.23 --save-exact` (wajib untuk Expo SDK 53). |
| Expo crash `TypeError: Body is unusable` | Jalankan mode offline: `EXPO_OFFLINE=1 npx expo start` (PowerShell: `$env:EXPO_OFFLINE=1; npx expo start`). |
| Ingin reset data | `php artisan migrate:fresh --seed`. |
| `php artisan test` menghapus data dev | Sudah diperbaiki: `phpunit.xml` kini memakai DB `:memory:`, jadi test tidak menyentuh `database.sqlite`. |
| Port 8001 dipakai proses lain | Gunakan port lain, mis. `php artisan serve --port=8002` (samakan di `config.js`). |

---

Selamat mencoba! 🎓
