# 🎓 Sistem Homeschooling

Sistem informasi homeschooling terpadu untuk mengelola kegiatan belajar anak: **jadwal**, **materi**, **absensi/logbook**, **pembayaran SPP**, **rapot digital**, dan **sarana prasarana** — untuk banyak **rumah belajar (kampus)** sekaligus.

Terdiri dari 3 bagian: **Backend API + Admin Dashboard** (Laravel) dan **Aplikasi Mobile** untuk orang tua (Expo / React Native).

---

## ✨ Fitur

- **Multi Kampus / Rumah Belajar** — kelola beberapa lokasi belajar.
- **Manajemen Siswa/Santri** — data siswa SD (kelas 1–6) terpisah dari akun pengguna.
- **Jadwal Belajar** — online / tatap muka, per mata pelajaran, tutor, & kampus.
- **Materi Belajar** — file, video, teks, atau tautan.
- **Absensi & Logbook** — presensi harian + catatan + foto portofolio.
- **Pembayaran SPP** — tagihan bulanan, status lunas/belum, riwayat.
- **Rapot Digital** — nilai per mata pelajaran, rata-rata, catatan wali kelas.
- **Sarana & Prasarana** — inventaris fasilitas per kampus.
- **Landing Page** — halaman depan publik dengan statistik nyata.
- **REST API + Aplikasi Mobile** — orang tua memantau jadwal, SPP, rapot, & absensi anak.

## 👥 Peran Pengguna

| Peran | Akses |
|---|---|
| **Super Admin** | Semua data lewat Admin Dashboard |
| **Tutor** | Jadwal, materi, presensi, nilai (Admin Dashboard) |
| **Orang Tua** | Aplikasi mobile — pantau anak |
| **Siswa/Santri** | Data (bukan akun login) |

---

## 🛠️ Tech Stack

| Bagian | Teknologi |
|---|---|
| Backend & API | Laravel 11 (PHP 8.2+), Laravel Sanctum |
| Admin Dashboard | FilamentPHP v3 |
| Database | SQLite (mudah diganti ke MySQL/PostgreSQL) |
| Mobile App | Expo SDK 53 (React Native 0.79), React Navigation |
| Styling Mobile | NativeWind v4 (Tailwind CSS) |

---

## 📦 Prasyarat

- PHP 8.2+ & Composer
- Node.js 18+ (disarankan 20)
- Expo Go (HP) / Android Emulator / iOS Simulator (untuk mobile)

---

## 🚀 Instalasi

### 1. Backend + Admin Dashboard

```bash
# Clone
git clone git@github.com:skindrapurnama/home-schooling.git
cd home-schooling

# Dependency & konfigurasi
composer install
cp .env.example .env
php artisan key:generate

# Database (SQLite) + data contoh
php artisan migrate --seed
php artisan storage:link

# Jalankan
php artisan serve
```

Buka **Admin Dashboard**: `http://127.0.0.1:8000/admin`
Landing page: `http://127.0.0.1:8000`

> Proyek ini memakai **SQLite** secara default (file `database/database.sqlite`, tidak perlu MySQL/XAMPP). Untuk berpindah ke MySQL/PostgreSQL, cukup ubah konfigurasi `DB_*` di `.env` — migrasi memakai anonymous class sehingga portabel.

### 2. Aplikasi Mobile

```bash
cd mobile
npm install
npx expo start
```

Sesuaikan alamat backend di `mobile/src/config.js` (untuk HP fisik, pakai IP LAN komputer dan jalankan backend dengan `php artisan serve --host=0.0.0.0`).

---

## 🔑 Akun Contoh (Seeder)

Password semua akun: **`password`**

| Peran | Email |
|---|---|
| Super Admin | `admin@homeschooling.test` |
| Tutor | `budi.tutor@homeschooling.test` |
| Orang Tua | `andi.parent@homeschooling.test` |
| Orang Tua | `rina.parent@homeschooling.test` |

> **Bapak Andi** adalah orang tua dari **Dina** (Kelas 3 SD) & **Eko** (Kelas 5 SD) — cocok untuk mencoba aplikasi mobile.

---

## 🔌 Ringkasan REST API

Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Auth | Fungsi |
|---|---|---|---|
| POST | `/login` | — | Login, dapat token Bearer |
| GET | `/profile` | ✓ | Profil user (parent + daftar anak) |
| POST | `/logout` | ✓ | Hapus token aktif |
| GET | `/schedules` | ✓ | Jadwal sesuai peran (`?date=YYYY-MM-DD`) |
| POST | `/attendances` | ✓ | Submit presensi + upload foto |
| GET | `/children` | ✓ | Daftar anak milik orang tua |
| GET | `/students/{id}/spp` | ✓ | Riwayat SPP anak |
| GET | `/students/{id}/report-cards` | ✓ | Rapot + nilai anak |
| GET | `/students/{id}/attendances` | ✓ | Riwayat absensi anak |

Format response JSON standar: `{ "success": bool, "message": string, "data": ... }`.

---

## 🗂️ Struktur Proyek

```
home-schooling/
├── app/                  # Models, Filament Resources, API Controllers
├── database/             # Migrations & Seeder
├── routes/               # web.php (landing) & api.php
├── resources/views/      # welcome.blade.php (landing page)
├── mobile/               # Aplikasi Expo (React Native + NativeWind)
│   └── src/
│       ├── screens/      # Login, Dashboard, StudentDetail
│       ├── components/   # Card, Button, Badge, SegmentedTabs, ...
│       └── services/     # Axios API client
├── PANDUAN.md            # Panduan menjalankan (Bahasa Indonesia)
└── prd.md                # Product Requirements Document
```

---

## ✅ Pengujian

```bash
php artisan test
```

Mencakup pengujian Admin Dashboard, autentikasi API, filter jadwal per peran, submit presensi, serta akses SPP & rapot.

---

## 📄 Lisensi

Proyek ini dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
