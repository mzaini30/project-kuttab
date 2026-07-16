# Rencana Fitur Lanjutan — Homeschooling

**Tanggal:** 2026-07-16
**Status:** Perencanaan disetujui, implementasi berjalan
**Sumber referensi:** Form pendaftaran Kuttab Baitul Izzah (Google Form) untuk struktur data santri & orang tua.

---

## 1. Ringkasan Permintaan

1. **Dashboard** — grafik, widget, dan chart ringkasan data aplikasi.
2. **Keuangan** — SPP otomatis dibuat tiap awal bulan (status *belum bayar*), admin tinggal verifikasi; + jenis biaya tambahan (sekali/agenda).
3. **Menu Login** — Guru & Ortu punya dashboard sendiri.
4. **Siswa/Santri** — perluas data pendaftaran mengikuti form; buat tabel Orang Tua (Ayah & Ibu) terpisah agar mudah dicari.
5. **Rapot** — 3 jenis: Akademik, Al-Qur'an Tahsin, Tahfidz.
6. Dokumentasikan setiap perubahan analisa/perencanaan dalam Markdown (dokumen ini).

## 2. Keputusan Arsitektur (disetujui)

| Topik | Keputusan |
|-------|-----------|
| Data Orang Tua | **Tabel `guardians` terpisah** (student_id, type ayah/ibu, name, nik, phone, occupation, income_range, user_id nullable untuk login) |
| Sistem Biaya | **Generalisasi Billing**: tabel `fee_types` + `bills`. SPP bulanan jadi salah satu jenis biaya. `spp_payments` di-migrasi ke `bills` lalu dihapus. |
| Akses Login | **Panel terpisah**: `/admin` (super_admin), `/guru` (tutor), `/ortu` (parent — akses web) |
| Struktur Rapot | **3 tabel terpisah**: Akademik (pakai `report_cards` + `grades` yang ada), `tahsin_reports`, `tahfidz_reports` |

## 3. Perubahan Skema Database

### 3.1 `guardians` (baru)
- `id`, `student_id` (FK→students, cascade)
- `type` enum(`ayah`,`ibu`,`wali`)
- `name`, `nik` (nullable), `phone` (nullable)
- `occupation` (nullable), `income_range` (nullable)
- `user_id` (FK→users, nullable — tautan akun login ortu)
- timestamps

### 3.2 `students` (perluasan — mengikuti form)
- `+ nik` (string, nullable) — NIK calon santri
- `+ previous_school` (string, nullable) — Asal sekolah
- `+ registration_class` (string, nullable) — mis. "Kuttab Awwal"
- `+ registered_at` (date, nullable)

### 3.3 Billing (baru) — ganti `spp_payments`
**`fee_types`**: `id`, `name`, `default_amount` (nullable), `is_recurring` (bool), `description`, timestamps
**`bills`**: `id`, `student_id` (FK), `fee_type_id` (FK), `title` (nullable), `period_month` (nullable), `period_year` (nullable), `amount`, `status` enum(`unpaid`,`pending`,`paid`), `due_date` (nullable), `paid_at` (nullable), `method` (nullable), `notes` (nullable), `recorded_by` (FK users nullable), timestamps.
Index unik parsial untuk tagihan berulang: (`student_id`,`fee_type_id`,`period_month`,`period_year`).
**Migrasi data**: salin `spp_payments` → `bills` (fee_type = "SPP Bulanan"), lalu drop `spp_payments`.

### 3.4 Rapot Tahsin (baru)
**`tahsin_reports`**: `id`, `student_id`, `semester`, `academic_year`, `level` (jilid/tingkat), `note`, `created_by`, timestamps
**`tahsin_assessments`**: `id`, `tahsin_report_id`, `aspect` (Makhraj, Tajwid, Kelancaran, Adab), `score`, `predikat`, `note`

### 3.5 Rapot Tahfidz (baru)
**`tahfidz_reports`**: `id`, `student_id`, `semester`, `academic_year`, `total_juz` (capaian), `note`, `created_by`, timestamps
**`tahfidz_details`**: `id`, `tahfidz_report_id`, `surah`, `juz`, `from_ayah`, `to_ayah`, `predikat`, `murojaah_status`

### 3.6 Rapot Akademik
Pakai `report_cards` + `grades` yang sudah ada (diberi label "Rapot Akademik").

## 4. Multi-Panel (Filament)

- `AdminPanelProvider` `/admin` — super_admin (semua resource + dashboard global).
- `GuruPanelProvider` `/guru` — tutor: jadwal & materi miliknya, siswa, input rapot & presensi. Dashboard: jadwal hari ini, jumlah siswa diampu.
- `OrtuPanelProvider` `/ortu` — parent: lihat anak, jadwal anak, tagihan/SPP, rapot anak. Read-only sebagian.
- `User::canAccessPanel(Panel $panel)` diperbarui: cek `$panel->getId()` vs `role`.

## 5. Dashboard, Widget & Chart

**Panel Admin (global):**
- StatsOverview: total santri, total guru/tutor, total kampus, SPP belum bayar bulan ini, nominal tertagih vs terbayar.
- Chart: santri per kampus (bar), status tagihan (doughnut), tren pembayaran per bulan (line), kehadiran mingguan (bar).
- Widget tabel: tagihan jatuh tempo terbaru, jadwal hari ini.

**Panel Guru:** jadwal hari ini, jumlah siswa diampu, rapot yang perlu diisi.
**Panel Ortu:** ringkasan anak, tagihan belum bayar, jadwal terdekat, rapot terbaru.

## 6. Otomatisasi SPP / Billing

- **Command** `php artisan billing:generate-spp {year?}` — buat tagihan SPP `unpaid` untuk 12 bulan bagi seluruh santri aktif (idemponten via `firstOrCreate`).
- **Scheduler** (`routes/console.php` / `bootstrap/app.php`): jalan awal bulan (`monthlyOn(1, '00:05')`) membuat tagihan SPP bulan berjalan.
- **Verifikasi admin**: aksi tabel "Tandai Lunas" pada BillResource (set status=paid, paid_at, recorded_by). Bulk action juga.

## 7. Seeder

- `FeeTypeSeeder` — SPP Bulanan (recurring), Uang Pendaftaran, Seragam, Kegiatan/Study Tour.
- `GuardianSeeder` — ayah & ibu untuk tiap santri contoh (data dari pola form).
- Bills contoh (SPP beberapa bulan lunas/belum + 1 biaya agenda).
- Tahsin & Tahfidz report contoh.
- Perbarui `DatabaseSeeder` (hapus seeding `spp_payments`, ganti bills).

## 8. Urutan Eksekusi (Fase)

- [x] **Fase A — Fondasi data**: migrations + models (guardians, students, fee_types, bills, migrasi spp→bills, tahsin, tahfidz). ✅ `migrate:fresh --seed` hijau.
- [x] **Fase B — Multi-panel**: GuruPanelProvider (`/guru`), OrtuPanelProvider (`/ortu`), `canAccessPanel` per peran. ✅
- [x] **Fase C — Resources**: FeeTypeResource, BillResource (+verifikasi "Tandai Lunas"), GuardianResource, StudentResource (field pendaftaran + RelationManager guardians/bills), TahsinReportResource (+aspek), TahfidzReportResource (+detail hafalan), ReportCard → "Rapot Akademik". ✅
- [x] **Fase D — Dashboard/Widget/Chart**: Admin (StatsOverview, Santri per Kampus, Status Tagihan, Tren Pemasukan); Guru (GuruStatsOverview); Ortu (OrtuStatsOverview + tabel Tagihan Anak). ✅
- [x] **Fase E — Otomatisasi SPP**: command `billing:generate-spp` (idempoten) + scheduler awal bulan + tombol "Generate SPP" + aksi verifikasi. ✅
- [x] **Fase F — Seeder & verifikasi**: seeder lengkap (fee types, guardians, bills, tahsin, tahfidz). ✅ 47 test hijau.

## 10. Status Implementasi (2026-07-16)

**SELESAI** — seluruh fase A–F terimplementasi & terverifikasi (47 test PASS).

### Yang sudah jalan
- Login 3 panel: `/admin` (super_admin), `/guru` (tutor), `/ortu` (parent). Super admin bisa semua.
- Dashboard + chart di panel admin; dashboard ringkas di guru & ortu.
- Billing: jenis biaya + tagihan, verifikasi manual, generate SPP otomatis (command + scheduler tgl 1).
- Data ortu (Ayah/Ibu) di tabel `guardians` (searchable) + RelationManager di santri.
- Rapot 3 jenis: Akademik, Tahsin (aspek), Tahfidz (detail hafalan).
- API mobile diperbarui (SppPayment → Bill), test hijau.

### Scoping data per peran — SELESAI (update 2026-07-16)
Trait `App\Filament\Concerns\PanelScoped` + override `getEloquentQuery()` per resource, panel-aware (super_admin selalu tanpa scoping):
- **Guru** (`/guru`): Jadwal & Materi = `tutor_id` miliknya (field tutor terkunci otomatis saat create); Siswa = yang diampu (via jadwal); Rapot (3 jenis) = siswa yang diampu.
- **Ortu** (`/ortu`): resource read-only ter-scope ke anaknya — Jadwal, Tagihan, Rapot Akademik/Tahsin/Tahfidz. `canCreate/canEdit/canDelete=false`; aksi verifikasi & Generate SPP disembunyikan; badge navigasi ikut ter-scope.
- Helper `User::taughtStudentIds()` & `User::childrenIds()`.
- Test: `DataScopingTest` (6) + `PanelAccessTest` render guru/ortu. Total **55 test hijau**.

### Halaman View Detail Rapot — SELESAI (update 2026-07-16)
- Ketiga resource rapot (Akademik/Tahsin/Tahfidz) punya halaman **View** (`ViewRecord` + `infolist`) yang menampilkan rincian nilai:
  - Akademik: nilai per mata pelajaran + rata-rata + catatan wali kelas.
  - Tahsin: nilai & predikat per aspek (Makhraj/Tajwid/Kelancaran/Adab) + jilid.
  - Tahfidz: rincian hafalan per surah (juz, rentang ayat, predikat, murojaah) + total juz.
- `ViewAction` di tabel + tombol Edit di header view hanya muncul bila `canEdit` (jadi ortu murni read-only, tapi bisa lihat detail). Test: `PanelAccessTest::test_ortu_can_view_child_report_detail`. Total **56 test hijau**.

### Catatan lanjutan (opsional, belum)
- Deploy Railway: jalankan `php artisan migrate` (migrasi menyalin `spp_payments`→`bills` lalu drop, aman untuk data lama) + set cron `schedule:run`.

## 9. Catatan / Risiko

- Menghapus `spp_payments` mengubah skema di Railway → perlu `migrate` (migrasi menyalin data lama dulu, aman untuk prod).
- Rapot akademik tetap memakai tabel lama agar tidak memecah data/Resource yang sudah ada.
- Guardian dibuat per-santri (mengikuti alur form); santri bersaudara akan menduplikasi data ortu — dapat ditautkan via `user_id` bila ortu punya akun login.
