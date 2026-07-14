# Product Requirements Document (PRD): Sistem Aplikasi Homeschooling

## 1. Project Overview

Membangun sistem informasi homeschooling terpadu yang terdiri dari Backend API, Admin Dashboard, dan Mobile Application. Sistem ini menargetkan 4 peran pengguna: Super Admin, Tutor, Orang Tua (Parent), dan Siswa (Student).

Fokus utama adalah manajemen jadwal, distribusi materi belajar, dan logbook/presensi harian berbasis portofolio.

## 2. Tech Stack Requirements

Agen AI harus mematuhi spesifikasi teknologi berikut secara ketat:

- **Backend & API:** Laravel 11 (PHP 8.2+) dengan Laravel Sanctum untuk autentikasi API.
- **Admin Dashboard:** FilamentPHP v3 (Desain UI/UX modern, minimalis, rapi).
- **Mobile App:** React Native menggunakan Expo SDK 53.
- **Mobile Styling:** NativeWind (Tailwind CSS untuk React Native) dengan palet warna profesional dan bersih.
- **Database:** MySQL / PostgreSQL.

## 3. Database & Models (Berdasarkan Schema yang telah disepakati)

Model relasional yang harus dibuat beserta _foreign key_ dan metode `cascadeOnDelete()`:

1. `User` (Tambahan kolom: role enum, phone).
2. `Subject` (Mata pelajaran).
3. `Material` (Materi: subject_id, tutor_id, title, content_type, file_path).
4. `Assignment` (Tugas: subject_id, title, due_date).
5. `Schedule` (Jadwal: subject_id, tutor_id, type, waktu, link).
6. `Attendance` (Logbook/Presensi: schedule_id, student_id, submitted_by, status, notes, attachment).
7. **Pivot Tables:** `parent_student` (Many-to-Many User parent & student) dan `schedule_student`.

## 4. Execution Plan (Tugas untuk Claude Code)

Eksekusi langkah-langkah berikut secara berurutan. Berhenti dan minta konfirmasi saya setiap kali satu fase selesai sebelum melanjutkan ke fase berikutnya.

### Phase 1: Backend & Database Initialization

- [ ] Buat project Laravel baru (jika belum ada) atau inisialisasi di direktori saat ini.
- [ ] Konfigurasi `.env` untuk koneksi database.
- [ ] Buat file migrations untuk semua tabel di atas dengan struktur relasi yang benar (gunakan anonymous class).
- [ ] Buat Eloquent Models untuk setiap tabel beserta definisi relasinya (`hasMany`, `belongsTo`, `belongsToMany`).
- [ ] Buat Database Seeder sederhana untuk menghasilkan 1 Super Admin, 2 Tutor, 2 Parent, dan 3 Student, beserta relasi pivotnya.
- [ ] Jalankan `php artisan migrate --seed`.

### Phase 2: Admin Dashboard Setup (FilamentPHP v3)

- [ ] Install FilamentPHP v3: `composer require filament/filament:"^3.2" -W` dan jalankan `php artisan filament:install --panels`.
- [ ] Buat Filament Resource untuk `User` (tambahkan filter berdasarkan `role`).
- [ ] Buat Filament Resource untuk `Subject` dan `Material`.
- [ ] Buat Filament Resource untuk `Schedule` (tampilkan kalender atau list jadwal yang informatif).
- [ ] Pastikan UI/UX dashboard rapi, cantik, dan fungsional.

### Phase 3: REST API Development (Mobile App Backend)

- [ ] Install dan konfigurasi Laravel Sanctum.
- [ ] Buat `AuthController` (Login, Logout, Get User Profile).
- [ ] Buat `ScheduleController` dengan endpoint `GET /api/schedules` (menampilkan jadwal berdasarkan user yang login; jika parent, tampilkan jadwal anaknya).
- [ ] Buat `AttendanceController` dengan endpoint `POST /api/attendances` (untuk submit presensi/logbook harian beserta upload foto/attachment).
- [ ] Kembalikan semua _response_ dalam format JSON yang standar dan bersih.

### Phase 4: Mobile App Initialization (Expo SDK 53)

- [ ] Inisialisasi project mobile di dalam folder `/mobile`: `npx create-expo-app@latest mobile`.
- [ ] Pastikan menggunakan Expo SDK 53.
- [ ] Install NativeWind dan konfigurasi Tailwind CSS untuk mobile.
- [ ] Buat struktur folder: `/src/screens`, `/src/components`, `/src/services` (untuk Axios/API call).
- [ ] Buat halaman `LoginScreen` yang cantik dan minimalis.
- [ ] Buat `DashboardScreen` untuk Parent (menampilkan list anak dan jadwal belajar hari ini).

## 5. Aturan Penulisan Kode

- Gunakan _Repository Pattern_ atau _Service Pattern_ jika logika bisnis mulai kompleks (terutama saat validasi jadwal bentrok).
- Tuliskan komentar pada bagian kode yang kompleks.
- Gunakan penamaan variabel bahasa Inggris yang deskriptif.
