# Rancangan Jurnal & Kehadiran — Kuttab Baitul Izzah

> Dokumen ini merekonstruksi **rancangan (blueprint)** modul jurnal pembelajaran dan
> presensi berdasarkan berkas referensi asli di `public/jurnal/`, lalu **menganalisis
> sistem aplikasi saat ini** terhadap rancangan tersebut (gap analysis).
>
> Sumber: 3 berkas asli milik Kuttab Baitul Izzah (Samarinda).
> Disusun dari ekstraksi isi berkas — verifikasi format final tetap ke berkas asli.

---

## 1. Inventaris Berkas Referensi

| Berkas | Tipe | Subjek | Fungsi |
|---|---|---|---|
| `Jurnal Pembelajaran Guru Mapel.docx` | Form kosong | Guru mapel | Catatan materi & penilaian tiap pertemuan, per mapel per kuttab |
| `Jurnal Kehadiran Asatidzah.xlsx` | Form kosong | Guru (asatidzah) | Presensi & rekap aktivitas guru per bulan |
| `DAFTAR HADIR SANTRI MONAS 2024-2025.xlsx` | Form + data | Santri | Presensi harian santri per rombel per bulan |

Ketiganya **saling berkaitan tapi berbeda subjek**: satu tentang *materi*, satu tentang
*kehadiran guru*, satu tentang *kehadiran santri*. Kolom "nama santri yang tidak hadir"
pada berkas pertama adalah irisan dengan berkas ketiga — ini kunci rancangannya (lihat §6).

---

## 2. Berkas A — `Jurnal Pembelajaran Guru Mapel.docx`

Portrait, ± 18,2 × 25,7 cm, memuat 1 gambar (logo).

**Kop**

```
JURNAL PEMBELAJARAN KELAS IMAN KUTTAB BAITUL IZZAH
SEMESTER GANJIL TP. 2026/2027

NAMA ASATIDZAH: ___   MATA PELAJARAN: ___   KUTTAB: ___
```

**Tabel — 14 baris pertemuan × 5 kolom** (lebar asli dalam twips)

| # | Kolom | Lebar | ≈ |
|---|-------|-------|---|
| 1 | Pertemuan (1–14, sudah tercetak) | 1134 | 2 cm |
| 2 | Hari / Tanggal | 1134 | 2 cm |
| 3 | Judul / Poin Penting Materi Pembahasan | 3969 | 7 cm |
| 4 | Jenis Penilaian yang dilakukan | 1134 | 2 cm |
| 5 | Nama santri yang tidak hadir | 1721 | 3 cm |

**Kaki:** `Samarinda, ...... Desember 2026` / `Guru Mapel` / `(............)`

### Pemetaan ke skema saat ini

| Elemen | Status | Di mana |
|---|---|---|
| Nama Asatidzah | ✅ | `score_sheets.tutor_id` → `User` |
| Mata Pelajaran | ✅ | `score_sheets.subject_id` |
| Kuttab | ✅ | `score_sheets.rombel_id` → `Rombel.name` |
| Semester + TP | ✅ | `score_sheets.semester`, `academic_year` |
| Hari / Tanggal | ⚠️ | `score_sheets.meeting_dates` JSON `[{date}]` — **maks 8**, dan `dateLabel()` hanya `d M Y` tanpa nama hari |
| Judul / Poin Penting Materi | ❌ | tidak ada. `Material` ada tapi terikat mapel, bukan pertemuan |
| Jenis Penilaian | ⚠️ | bisa dideduksi dari `assignment_dates` / `quiz_dates` bertanggal sama |
| Santri tidak hadir | ⚠️ | `attendances` wajib `schedule_id`; `Schedule` event satu-kali tanpa `rombel_id` — tidak terhubung ke nomor pertemuan |

**Kesimpulan:** identitas kop = identitas `ScoreSheet` **persis 1:1**. Yang benar-benar
hilang hanya 3 kolom isi: materi, jenis penilaian, dan ketidakhadiran per pertemuan.

**Ketidakcocokan yang harus diputuskan:**

1. **14 pertemuan vs 8 kolom sikap.** `ScoreSheet::MAX_ATTITUDE_MEETINGS = 8`, jurnal
   minta 14. Artinya "pertemuan jurnal" ≠ "kolom sikap" — jurnal mencatat *semua* tatap
   muka, sikap dinilai hanya di sebagian. Penomoran jurnal harus berdiri sendiri, dengan
   `attitude_index` *nullable* bila guru ingin menautkan pertemuan ke kolom sikap ke-N.
2. **Bulan pada tanda tangan** (`...... Desember 2026`) di-hardcode ke akhir semester
   ganjil. Jadikan field tanggal opsional; kosong → cetak titik-titik seperti aslinya.

---

## 3. Berkas B — `Jurnal Kehadiran Asatidzah.xlsx`

Satu sheet, satu guru, **satu periode bulanan**. Header: `Nama : Ustz Komatsu`,
`Tanggal 26 Juli – 25 Agustus`, `Tahun : 2026`.

> ⚠️ Periode **26 s.d. 25**, bukan tanggal 1–akhir bulan. Ini pola siklus penggajian /
> rekap honor, bukan kalender. Jangan diasumsikan bulan kalender.

**Struktur kolom (header 2 tingkat, baris 5–6), 24 baris hari kerja:**

| Grup | Sub-kolom |
|---|---|
| NO | — |
| HARI/TANGGAL | — |
| WAKTU | TIBA, PULANG |
| KBM & KELAS | MAPEL 1, MAPEL 2 |
| KELAS QUR'AN | TAHSIN/TAHFIDZ, JUZIYAH, NAIK BUKU |
| DIGANTIKAN | TITIP TUGAS, TIDAK ADA TUGAS |
| MENGGANTIKAN | MENGAJAR PENUH, MEMBERI TUGAS |
| PIKET | DATANG, PULANG |
| HADIR RAPAT | — |
| KEGIATAN LAIN | (Kehadiran dan amanah) |
| KETERANGAN | — |

**Baris rekap (31–34), bertanda "BARIS INI JUGA WAJIB DIISI":**
`IZIN/SAKIT`, `TERLAMBAT`, `Jumlah Mapel 1 & 2`, `JUMLAH TAHSIN/TAHFIDZ`, `UJI JUZIYAH`,
`NAIK BUKU`, `DIGANTIKAN TITIP TUGAS`, `MENGGANTIKAN PENUH / TUGAS`,
`JUMLAH PIKET DATANG`, `JUMLAH PIKET PULANG`, `HADIR RAPAT`, `JUMLAH KEGIATAN LAIN`.

### Pemetaan ke skema saat ini

**Tidak ada padanannya sama sekali.** Tabel `attendances` yang ada adalah presensi
*santri*. Tidak ada model kehadiran guru, jam tiba/pulang, piket, rapat, maupun
gantian mengajar.

Ini bukan sekadar absensi — ini **instrumen kinerja & honor**. Seluruh baris rekap
adalah pencacahan (`COUNT`) yang kemungkinan besar menjadi dasar perhitungan honor
bulanan. Konsekuensi desain:

- Angka rekap **jangan disimpan**; hitung dari baris harian agar tidak pernah selisih.
- Periode 26–25 harus jadi konsep eksplisit (`period_start` / `period_end`), bukan
  turunan `month`/`year`.
- Modul ini menyentuh ranah kepegawaian — cakupannya lebih besar dari jurnal mapel dan
  sebaiknya dikerjakan sebagai fase tersendiri.

---

## 4. Berkas C — `DAFTAR HADIR SANTRI MONAS 2024-2025.xlsx`

9 sheet = 9 rombel di kampus **MONAS**, TA 2024/2025, sudah berisi nama santri asli
(114 santri). Nilai kehadiran belum diisi (form).

| Sheet | Judul (A1) | Bulan (A3) | Jml santri |
|---|---|---|---|
| `tamhidi` | DAFTAR HADIR KUTTAB TAMHIDI | MEI | 15 |
| `1A` | DAFTAR HADIR KUTTAB AWWAL BA | MEI | 11 |
| `2A` | DAFTAR HADIR KUTTAB TSAANI BA | MEI | 10 |
| `3B` | DAFTAR HADIR KUTTAB TSALITS BA | APRIL | 14 |
| `3A` | DAFTAR HADIR KUTTAB TSALITS ALIF | MEI | 13 |
| `4B` | DAFTAR HADIR KUTTAB RAABI' BA | MEI | 13 |
| `5B` | DAFTAR HADIR KUTTAB KHAAMIS BA | MEI | 9 |
| `5C` | DAFTAR HADIR KUTTAB KHAAMIS TA` | MEI | 12 |
| `6A` | DAFTAR HADIR KUTTAB SAADIS BA | MEI | 17 |

**Struktur tiap sheet — matriks nama × tanggal:**

```
A1  DAFTAR HADIR KUTTAB <LEVEL> <PARALEL>
A2  TAHUN PEMBELAJARAN 2024/2025
A3  BULAN <NAMA BULAN>
A5  NO | NAMA | TANGGAL (C..AG = 1..31) | KET (S | I | A)
A7+ 1  | <nama santri> | ...
```

Jadi: **satu baris per santri, satu kolom per tanggal, rekap S/I/A di ujung kanan.**
Periode = **bulan kalender penuh**, berbeda dari siklus 26–25 pada jurnal guru.

### Pemetaan ke skema saat ini

| Elemen | Status | Catatan |
|---|---|---|
| Kampus MONAS | ✅ | `Campus` |
| Level kuttab | ✅ | `Rombel::LEVELS` — Tamhidi, Awwal, Tsaani, Tsaalits, Raabi', Khaamis, Saadis (berkas menulis "Tsalits", tanpa `aa`) |
| Paralel | ✅ | `Rombel::PARALELS` = Alif, Ba', Ta' — cocok |
| Daftar santri per rombel | ✅ | pivot `rombel_student` (+ `roll_number`) |
| Presensi harian per rombel | ❌ | `attendances` terikat `schedule_id`, bukan tanggal + rombel |
| Rekap S/I/A | ⚠️ | `report_cards.sick_days` / `permit_days` / `absent_days` ada, **tapi diisi manual** |

**Temuan penting — kode sheet menyesatkan.** `1A` berjudul "AWWAL **BA**", `3B`
berjudul "TSALITS **BA**", `5C` berjudul "KHAAMIS **TA`**". Huruf pada nama sheet
bukan paralel, melainkan penomoran internal yang tidak konsisten. **Sumber kebenaran
adalah judul A1, bukan nama sheet** — penting bila nanti dibuat importer.

---

## 5. Temuan Lintas Berkas

1. **Presensi santri dicatat per pertemuan oleh guru mapel** (keputusan pemilik produk,
   1 Agustus 2026). Berkas C *terlihat* seperti form wali kelas, tetapi pengisinya di
   lapangan adalah guru mapel saat mengajar. Konsekuensinya berkas C **bukan bentuk
   penyimpanan, melainkan bentuk cetak**: matriks harian dan rekap S/I/A adalah
   **turunan** dari kehadiran per pertemuan. Lihat §6 untuk aturan penurunannya.
2. **Model `Schedule` + `attendances` yang ada tidak cocok untuk keduanya.**
   `Schedule` adalah event satu kali dengan pivot santri manual, tanpa `rombel_id`.
   Presensi Kuttab butuh sumbu (rombel × tanggal). Ini bukan kekurangan kecil —
   ini ketidakcocokan bentuk.
3. **Tiga periode berbeda hidup berdampingan:** semester (jurnal mapel), bulan kalender
   (hadir santri), siklus 26–25 (hadir guru). Jangan disatukan paksa.
4. **`report_cards.*_days` seharusnya turunan.** Begitu presensi harian ada, tiga kolom
   itu bisa dihitung otomatis per semester — menghapus satu langkah manual yang rawan
   salah pada alur rapot yang sudah berjalan.

---

## 6. Rancangan yang Direkomendasikan

Karena pengisinya guru mapel, **pertemuan adalah satuan pencatatan** — bukan hari.
Modul 1 memuat jurnal *dan* presensi sekaligus, Modul 2 murni turunan.

### Modul 1 — Jurnal Pembelajaran + Presensi per Pertemuan (fondasi)

Ditempelkan ke `ScoreSheet`, bukan tabel identitas baru — identitasnya sudah sama persis.

```php
// journal_entries — satu baris per pertemuan
$table->foreignId('score_sheet_id')->constrained()->cascadeOnDelete();
$table->unsignedTinyInteger('meeting_no');            // 1..14+
$table->date('held_on')->nullable();                  // Hari/Tanggal
$table->text('topic')->nullable();                    // Judul / Poin Penting Materi
$table->json('assessment_types')->nullable();         // ['tugas','ulangan','mid','semester','praktik']
$table->unsignedTinyInteger('attitude_index')->nullable();  // tautan opsional ke kolom sikap
$table->timestamp('attendance_recorded_at')->nullable();    // penanda presensi sudah diisi
$table->text('notes')->nullable();
$table->unique(['score_sheet_id', 'meeting_no']);
$table->index('held_on');

// journal_absences — HANYA santri yang tidak hadir
$table->foreignId('journal_entry_id')->constrained()->cascadeOnDelete();
$table->foreignId('student_id')->constrained()->cascadeOnDelete();
$table->enum('status', ['sakit', 'izin', 'alpha'])->default('alpha');
$table->string('notes')->nullable();
$table->unique(['journal_entry_id', 'student_id']);
```

**Kenapa hanya menyimpan yang tidak hadir.** Persis mengikuti kolom asli dokumen
("Nama santri yang tidak hadir"), dan menjaga kiriman dari ponsel tetap kecil — penting
untuk antrian offline yang sudah jalan. Yang tidak tercatat dianggap hadir.
`attendance_recorded_at` yang membedakan "semua hadir" dari "belum diisi"; tanpa itu
dua keadaan tersebut tak bisa dipisahkan dan rekap akan menipu.

Catatan lain:

- Konstanta `ScoreSheet::MAX_JOURNAL_MEETINGS = 14` (sejajar konstanta yang sudah ada),
  namun baris tetap boleh ditambah — dokumen asli tercetak 14, digitalnya tak perlu
  dibatasi keras.
- `held_on` + `assessment_types` bisa mengisi `meeting_dates` / `assignment_dates` /
  `quiz_dates` otomatis, sehingga guru tidak mengetik tanggal dua kali. Ini sekaligus
  memperbaiki form "Tanggal Penilaian" yang saat ini terpisah dari alur mengajar.
- Kelas Qur'an ikut tercakup: Tahsin/Tahfidz adalah `Subject` berkategori `quran`
  (`Subject::CATEGORIES`), jadi punya `ScoreSheet` dan jurnal seperti mapel lain.
- `attendances` (per `schedule_id`) **dibiarkan apa adanya** — beda kegunaan, dan alur
  presensi ortu yang sudah jalan tidak boleh terganggu. Konsolidasi dipertimbangkan
  belakangan, bukan sekarang.

### Modul 2 — Rekap Turunan: Matriks Harian & Rapot

Tidak ada tabel baru. Satu service, mis. `App\Services\AttendanceRecap` (sejajar
`ScoreSheetPublisher` yang sudah ada), yang menurunkan kehadiran per pertemuan menjadi
kehadiran per hari.

**Aturan penurunan** (dikonfirmasi pemilik produk, 1 Agustus 2026):

1. Hari dihitung sebagai **ketidakhadiran penuh** bila santri tidak hadir di *seluruh*
   pertemuan hari itu yang presensinya sudah diisi.
2. Bila hanya sebagian pertemuan → **ketidakhadiran sebagian**: tampil di matriks
   dengan penanda berbeda, **tidak** menambah hitungan hari pada rapot.
3. Bila status pada hari yang sama bercampur, prioritas: `alpha` > `izin` > `sakit`.
4. Pertemuan yang `attendance_recorded_at` masih kosong diabaikan seluruhnya — belum
   diisi bukan berarti hadir.

Keluaran:

- Cetak PDF landscape, matriks nama × tanggal 1–31 + kolom rekap S/I/A — sepadan berkas C.
- Isi otomatis `report_cards.sick_days` / `permit_days` / `absent_days` yang kini manual.

### Modul 3 — Jurnal Kehadiran Asatidzah (fase tersendiri)

```php
// teacher_attendance_periods — siklus 26 s.d. 25
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
$table->date('period_start');   // mis. 2026-07-26
$table->date('period_end');     // mis. 2026-08-25
$table->unique(['user_id', 'period_start']);

// teacher_attendance_days
$table->foreignId('teacher_attendance_period_id')->constrained()->cascadeOnDelete();
$table->date('worked_on');
$table->time('arrived_at')->nullable();
$table->time('left_at')->nullable();
$table->json('activities')->nullable();   // mapel1, mapel2, tahsin, juziyah, naik_buku,
                                          // digantikan_*, menggantikan_*, piket_*, rapat, lain
$table->enum('status', ['hadir', 'sakit', 'izin', 'terlambat'])->nullable();
$table->text('notes')->nullable();
```

Baris rekap **tidak disimpan** — dihitung dari `teacher_attendance_days`.

---

## 7. Titik Sentuh Implementasi

| Modul | Lapis | Berkas |
|---|---|---|
| 1 | DB | 2 migration: `journal_entries`, `journal_absences` |
| 1 | Model | `JournalEntry` + `JournalAbsence`, `ScoreSheet::journalEntries()`, helper `dayDateLabel()` (`translatedFormat('l, d F Y')`) |
| 1 | Admin/Guru | `ScoreSheetResource/RelationManagers/JournalRelationManager.php` — pola sama dengan `RowsRelationManager`; pilih santri absen dari `rombel->students` |
| 1 | PWA `/m` | route `m.jurnal` + `mobile/jurnal.blade.php`; reuse `partials/pertemuan.blade.php` (pemilih nomor) & `partials/antrian.blade.php` (antrian offline) — keduanya sudah jalan |
| 1 | Cetak | `JurnalPdfController` + `resources/views/jurnal/` — portrait A4, logo via `public_path('logo.png')` seperti `raport/partials/kop.blade.php`, lebar kolom 12/12/44/12/19% |
| 1 | Route | `routes/web.php` grup `auth`, otorisasi meniru `ScoreSheetPdfController::authorizeSheet()` |
| 2 | Service | `App\Services\AttendanceRecap` — penurunan pertemuan → hari (aturan §6) |
| 2 | Admin/Guru | halaman matriks bulanan per rombel (custom page, bukan Resource CRUD biasa) |
| 2 | Cetak | `DaftarHadirPdfController` + view landscape |
| 2 | Integrasi | isi otomatis `report_cards.*_days` |
| 3 | — | fase tersendiri, lihat §6 |

**Perhatian teknis PDF:** dompdf + `translatedFormat` butuh locale `id`. Sudah tertangani
di rapot yang ada, tapi ekstensi `intl` sempat bermasalah di produksi — pakai pola
formatter yang sama persis dengan `raport/`, jangan memperkenalkan `IntlDateFormatter` baru.

---

## 8. Ringkasan & Urutan Kerja

| Fase | Isi | Bobot | Status |
|---|---|---|---|
| 1 | Jurnal mapel + presensi per pertemuan + cetak | Kecil–Sedang | **Selesai** (1 Agustus 2026) |
| 2 | Rekap turunan: matriks bulanan, cetak, isi otomatis rapot | Kecil | **Selesai** (1 Agustus 2026) |
| 3 | Jurnal kehadiran asatidzah (siklus 26–25) | Sedang–Besar | **Selesai** (1 Agustus 2026) |

**Yang dikerjakan pada Fase 1:** tabel `journal_entries` & `journal_absences`; model
`JournalEntry` & `JournalAbsence`; `JournalRelationManager` di portal guru/admin
(termasuk aksi "Siapkan 14 Pertemuan" dan "Salin Tanggal ke Lembar Nilai"); layar
`/m/lembar/{sheet}/jurnal` di PWA yang memakai antrian luring yang sudah ada;
`JurnalPdfController` + cetakan portrait sepadan dokumen asli. Ditutup 17 test.

**Yang dikerjakan pada Fase 2:** service `AttendanceRecap` (satu-satunya tempat aturan
penurunan hidup, dipakai bersama matriks & rapot); halaman Filament **Daftar Hadir
Santri** di panel admin & guru, ter-scope ke rombel yang diampu; `DaftarHadirPdfController`
+ cetakan landscape sepadan berkas C; aksi **Isi Ketidakhadiran dari Jurnal** (satuan &
massal) di `ReportCardResource`. Ditutup 16 test. Tidak ada tabel baru — Fase 2 murni
turunan, sesuai rancangan.

**Yang dikerjakan pada Fase 3:** tabel `teacher_attendance_periods` &
`teacher_attendance_days`; model dengan `boundsFor()`/`forDate()` yang menangani siklus
26–25 (termasuk yang melintasi pergantian tahun); `TeacherAttendanceResource` +
`DaysRelationManager` beserta aksi "Siapkan Hari Kerja"; layar `/m/kehadiran` di PWA;
`KehadiranAsatidzahPdfController` + cetakan landscape satu halaman lengkap dengan pita
rekap mendatar. Ditutup 18 test.

Angka rekap tidak disimpan, dihitung dari baris harian — persis seperti rencana.
Kehadiran (`status`) dan keterlambatan (`is_late`) dipisah karena pada berkas aslinya
"IZIN/SAKIT" dan "TERLAMBAT" adalah dua baris rekap berbeda, dan yang terlambat tetap
terhitung hadir.

Satu perbaikan ikutan di luar jurnal: locale Carbon dikunci ke bahasa Indonesia di
`AppServiceProvider`. Sebelumnya nama hari & bulan tercetak berbahasa Inggris
("Monday", "Aug") di seluruh aplikasi, termasuk beranda PWA guru. Locale aplikasi
sengaja tidak diubah supaya antarmuka Filament tidak ikut berpindah bahasa.

Tidak ada satu pun yang mengubah perhitungan nilai yang sudah stabil.

**Keputusan yang sudah diambil:**

1. ~~Wali kelas atau guru mapel?~~ → **guru mapel, per pertemuan** (1 Agustus 2026).
   Matriks harian jadi turunan, bukan sumber. Lihat §5.1 dan §6.
2. ~~Bolos sebagian pertemuan dihitung sehari tidak hadir?~~ → **tidak dihitung**
   (1 Agustus 2026). Tetap tampil di matriks sebagai huruf kecil, tetapi tidak
   menambah angka pada rapot.

3. ~~Fase 3 masuk lingkup aplikasi ini?~~ → **ya, dimasukkan** (1 Agustus 2026).
   Menempati grup navigasi tersendiri, "Kepegawaian".

4. ~~Perlukah importer dari berkas C?~~ → **ya, dibuat** (1 Agustus 2026). Ada di menu
   Siswa/Santri sebagai aksi **Impor Excel**. Tingkat & paralel diambil dari judul A1;
   nama sheet dipakai sebagai *kode* rombel — di situ ia justru cocok dan unik.

   Importer menerima **dua bentuk berkas**, dibedakan dari baris kepalanya:

   | Bentuk | Penanda | Perilaku |
   |---|---|---|
   | Daftar hadir | kepala `NO` + `NAMA` persis | satu sheet = satu rombel; santri langsung ditautkan ke rombel |
   | Tabel datar | kepala bernama lain, mis. `Nama Lengkap` | satu baris = satu santri; **tidak** menautkan ke rombel |

   Tabel datar (contoh: `public/siswa/ROMBEL.xlsx`) mengenali kolom Nama, Nama
   Panggilan, NIS, Jenis Kelamin, Kampus, Kelas, dan Kuttab/Rombel. Urutan kolom bebas,
   yang tidak dikenali diabaikan, dan hanya kolom nama yang wajib. Sengaja tidak
   menautkan ke rombel: tanpa tingkat dan tahun ajaran, rombel hanya bisa ditebak.
   Nilai kolom Kuttab/Rombel disimpan ke `students.kuttab`, bukan dipakai membuat rombel.

   Nama kolom dicocokkan **per kata utuh**, bukan potongan huruf — "Je**nis** Kelamin"
   sempat terbaca sebagai kolom NIS dan menabrak unique-nya.

**Temuan dari impor berkas asli:** 110 baris nama, tetapi hanya **109 nama unik** —
"Muhammad Fatih Karim" muncul di sheet `tamhidi` dan `6A` sekaligus. Karena importer
memakai nama sebagai kunci santri, keduanya tergabung menjadi satu orang di dua rombel.
Tamhidi dan Saadis berjarak enam tingkat, jadi ini hampir pasti dua anak berbeda.
Importer sekarang melaporkannya sebagai peringatan alih-alih menggabungkan diam-diam,
tetapi datanya tetap perlu dirapikan di sisi sekolah (mis. dengan mengisi NIS).

**Keputusan yang masih terbuka:** tidak ada.

---

*Berkas `~$Jurnal Kehadiran Asatidzah.xlsx` adalah berkas kunci Excel (sedang dibuka),
bukan data — abaikan.*
