# Rancangan Sistem Rapot — Kuttab Baitul Izzah

> Dokumen ini merekonstruksi **rancangan (blueprint)** sistem penilaian & rapot berdasarkan
> berkas referensi asli di `public/raport/`, lalu **menganalisis sistem aplikasi saat ini**
> terhadap rancangan tersebut (gap analysis).
>
> Sumber: 11 berkas Excel/PDF milik Kuttab Baitul Izzah (Samarinda), TA 2025/2026 & 2026/2027.
> Disusun otomatis dari ekstraksi isi berkas — verifikasi angka final tetap ke berkas asli.

---

## 1. Inventaris Berkas Referensi

| Berkas | Tipe | Isi / Fungsi |
|---|---|---|
| `Lembar Buku Induk Santri.pdf` | Form | Biodata lengkap santri + orang tua (buku induk) |
| `ROMBEL_2026-2027.xlsx` | Data | Rombongan belajar per kampus + wali kelas + rekap jumlah santri |
| `0_Olah Nilai Mapel KISAH.xlsx` | Proses nilai | Contoh olah nilai satu mapel: Sikap → Akademik → Rekap → Raport |
| `0_Leger dan Raport Semester Ganjil 2025-2026.xlsx` | Leger + Rapot | Input nilai angka & deskripsi → Leger → Rapot cetak (angka & deskripsi) |
| `1A_Leger dan Raport Semester Genap 2025-2026.pdf` | Output | Rapot Semester (Laporan Hasil Belajar) — nilai angka |
| `deskripsi_Leger dan Raport Semester Genap 2025-2026.pdf` | Output | Deskripsi Hasil Belajar (naratif per mapel) + kehadiran + keputusan kenaikan |
| `1A-Laporan Nilai MID Genap 2025-2026.pdf` | Output | Laporan Nilai MID Semester (+ ringkasan Qur'an + catatan wali kelas) |
| `Leger dan Raport Qur'an Ganjil 2025-2026 (1).xlsx` | Leger + Rapot | Input & cetak rapot Qur'an per rombel (Tahsin + Tahfidz) |
| `Raport Qur'an Genap 2025-2026.pdf` | Output | Laporan Hasil Belajar Kelas Qur'an (Tahsin + Tahfidz) |
| `Form Juziyah JUZZIAH.pdf` | Output | Lampiran Tahfidz — daftar nilai per surah (juziyah) |
| `Form Juziyah Semester Ganjil 2025-2026.xlsx` | Data | Sumber form juziyah |

---

## 2. Profil Lembaga & Struktur Organisasi

- **Lembaga:** Kuttab Baitul Izzah, Samarinda.
- **Kepala Kuttab:** Iskandar, S.Pd., M.Ag. (NITP. 201507 1 001).
- **Kampus (4):** **KAHOI**, **MONAS 1**, **MONAS 2**, **CENDANA** — tiap kampus punya beberapa rombel & asatidzah.
- **Total santri (TA 2026/2027):** 167 (L 87 / P 80).

### 2.1 Jenjang (Level Kuttab) — bukan "Kelas SD"

Penjenjangan memakai istilah **Kuttab**, bukan "Kelas 1–6 SD":

| Urutan | Level Kuttab | Padanan kasar |
|---|---|---|
| 0 | **Tamhidi** | Pra / persiapan |
| 1 | **Awwal** | Kelas 1 |
| 2 | **Tsaani** | Kelas 2 |
| 3 | **Tsaalits** | Kelas 3 |
| 4 | **Raabi'** | Kelas 4 |
| 5 | **Khaamis** | Kelas 5 |
| 6 | **Saadis** | Kelas 6 |

**Rombel paralel** ditandai sufiks **Alif / Ba' / Ta'** (kelas paralel A/B/C) dan diberi kode cetak
`1A, 1B, 2A, 2B, 3A, …`. Contoh: *"Awwal Alif 1A"*, *"Tsaani Ba' 2B"*, *"Awwal Ta' 2C"*.

### 2.2 Peran Personel (tersirat dari tanda tangan & sheet)

| Peran | Muncul di | Contoh |
|---|---|---|
| **Wali Kelas (Walas)** | Rapot akademik & deskripsi | Ria Mustika Safitri (NITP 202107 2 029) |
| **Kepala Kuttab** | Deskripsi (pengesahan) | Iskandar, S.Pd., M.Ag. |
| **Pengampu Mapel** | Olah nilai per mapel | Murni Astuti (Kisah) |
| **Koordinator Qur'an** | Rapot Qur'an | Minawaty Rejeki, S.Pd (NITP 201507 2 004) |
| **Guru Al-Qur'an** | Rapot Qur'an | Metty Astuti (NITP 201607 2 014) |
| **Guru Penguji (Juziyah)** | Form Juziyah | Novi Maya Sari, S.PdI |
| **Orang Tua / Wali Santri** | Deskripsi (ttd) | — |

Format nomor induk pegawai: **NITP** `YYYYNN J NNN` (mis. `201507 1 001`).

---

## 3. Kurikulum & Mata Pelajaran

Mapel dikelompokkan dalam **4 kategori**:

| Kategori | Mata Pelajaran (Awwal ke atas) | Mata Pelajaran (Tamhidi) |
|---|---|---|
| **Muatan Khusus** | Syu'abul Iman (Iman), Adab | Iman (Pemahaman), Adab (Pemahaman) |
| **Tsaqofah** | Kisah, Hadits dan Do'a, Fiqih, Fiqih Praktik | Kisah, Hadits dan Do'a, Fiqh |
| **Murofaqot** | Bahasa Arab/Kitabah, Bahasa Indonesia, Matematika, IPA/IPS | Bahasa Arab, CALIS (baca-tulis), Berhitung, Kreatifitas |
| **Qur'an** | Tahsin, Tahfidz | Tahsin, Tahfidz |

> Komposisi mapel **berbeda per jenjang** (Tamhidi lebih dasar: CALIS/Berhitung/Kreatifitas;
> Awwal ke atas: Bahasa Indonesia/Matematika/IPA-IPS/Fiqih Praktik). Ini penting untuk desain data.

---

## 4. Model Penilaian Akademik

### 4.1 Alur olah nilai per mapel (`0_Olah Nilai Mapel KISAH.xlsx`)

Setiap mapel diolah lewat 4 tahap (4 sheet):

```
Sikap ──┐
         ├─► Rekap ─► NILAI RAPORT + Keterangan (predikat) + DESKRIPSI
Akademik ┘
```

- **Sheet Sikap** — nilai sikap harian (per tanggal pertemuan).
- **Sheet Akademik** — komponen: **NTH** (Nilai Tugas Harian), **NUH** (Nilai Ulangan Harian),
  **Nilai Mid**, dan nilai akhir → **NAK** (Nilai Akhir Akademik).
- **Sheet Rekap** — gabung Nilai Sikap + Nilai Akademik → **Nilai Akhir Akademik (NAK)**.
- **Sheet RAPORT** — `NILAI RAPORT` (angka final) + `Keterangan` (predikat) + `DESKRIPSI` (naratif).

> Angka final per mapel di rapot adalah **hasil olah** (mis. `92,25` = 2 desimal), bukan input tunggal.
> Aplikasi cukup menyimpan **nilai akhir per mapel**; proses olah nilai dilakukan guru di luar sistem
> (atau bisa jadi fitur lanjutan).

### 4.2 Interval predikat akademik (dari kop rapot)

| Rentang | Kualitatif |
|---|---|
| 93 s.d 100 | Istimewa |
| 88 s.d <93 | Sangat Baik |
| 76 s.d <88 | Baik |
| 70 s.d <76 | Cukup |
| < 70 | Kurang |

### 4.3 Agregasi Leger (`Leger Cetak`)

Kolom leger per rombel: `No | NIS | Nama | <nilai tiap mapel per kategori> | JUMLAH NILAI |
RATA-RATA NILAI | PERINGKAT | KEHADIRAN (S | I | A)`.

- **Jumlah Nilai** = total seluruh mapel (mis. `884,18`).
- **Rata-rata** = jumlah ÷ banyak mapel (mis. `88,42` → Sangat Baik).
- **Peringkat** = ranking dalam rombel (mis. `9`).
- **Kehadiran** = jumlah hari **S**akit / **I**zin / **A**lpa.

### 4.4 Dokumen output akademik

1. **Rapot Semester — "Laporan Hasil Belajar Santri"** (angka): identitas + tabel mapel
   (Kuantitatif + Kualitatif) + Jumlah + Rata-rata + legenda interval.
2. **"Deskripsi Hasil Belajar Santri"** (naratif): deskripsi per mapel + **Ketidakhadiran**
   (Sakit/Izin/Tanpa Keterangan) + **Saran** + **Keputusan** (Naik / Tidak, "Ke Kuttab: …") +
   ttd Orang Tua, Wali Kelas, Kepala Kuttab.
3. **Laporan Nilai MID Semester**: tabel mapel + ringkasan **Qur'an** (Tahsin & Tahfidz) +
   **Catatan yang perlu diperhatikan** (paragraf wali kelas) + ttd wali kelas.

---

## 5. Model Penilaian Qur'an

Rapot Qur'an **terpisah** dari rapot akademik, diisi tim Qur'an.

### 5.1 Tahsin (metode UMMI)

Kolom: `ASPEK PENILAIAN | TARGET | PENCAPAIAN | NILAI | KETERANGAN | CATATAN`.
- **Aspek:** Adab, Tahsin (+ aspek makhraj/tajwid/kelancaran).
- **Target** vs **Capaian** dalam satuan jilid/halaman UMMI, mis. Target *"UMMI 3 Halaman 40"*,
  Capaian *"UMMI 3 Hal 29"*, Nilai `75` → **Jayyid**.
- **Catatan** naratif per aspek.

### 5.2 Tahfidz

- **Target** (mis. *Juz 30 (Al 'Adiyat)*) vs **Pencapaian** (mis. *Juz 30 QS At-Tin Ayat 8*).
- **Status ketercapaian:** `Terlampaui` / `Tercapai` / `Belum`.
- Rincian surah yang diuji + nilai + predikat (mis. QS At-Tin `85` = Jayyid Jiddan).

### 5.3 Form Juziyah (lampiran)

Daftar **per surah dalam juz** (Juz 30 = 38 surah) → `NO | Nama Surah | Nilai | Keterangan`.
Tampak **dua kolom nilai** per surah (indikasi dua penilaian: ganjil & genap / dua kali setor).

### 5.4 Interval predikat Qur'an

| Rentang | Predikat |
|---|---|
| 90 s.d 100 | Mumtaz |
| 80 s.d <90 | Jayyid Jiddan |
| 70 s.d <80 | Jayyid |
| 60 s.d <70 | Maqbul |
| < 60 | Rasib |

Penanda status Tahfidz: **Tercapai / Terlampaui**.

---

## 6. Buku Induk Santri (biodata)

Form biodata sangat lengkap — jauh melampaui data pendaftaran biasa:

- **Diri santri:** Nomor Induk, nama lengkap, panggilan, jenis kelamin, tempat/tgl lahir, agama,
  kewarganegaraan, **anak ke-**, **jumlah saudara kandung/tiri**, bahasa sehari-hari, **foto 3×4**.
- **Tempat tinggal:** alamat, no. telepon, tinggal dengan (ortu/saudara/kost), jarak ke sekolah.
- **Kesehatan:** golongan darah, riwayat penyakit, tinggi & berat badan.
- **Pendidikan:** asal pindahan + alasan, diterima di Kuttab (level) + tanggal.
- **Ayah kandung:** nama, TTL, agama, kewarganegaraan, **pendidikan**, **pekerjaan**,
  **penghasilan/bulan**, alamat/telp, status hidup.
- **Ibu kandung:** idem ayah.
- **Perkembangan:** tanggal & alasan meninggalkan sekolah, tamat belajar, no. STTB, catatan penting.

---

## 7. Entitas Data yang Tersirat (Rancangan Ideal)

```
Kampus ──< Rombel (level + paralel + kode + wali_kelas + tahun_ajaran) >── Santri
Santri ──< BukuInduk (biodata + data ayah + data ibu + kesehatan)
Santri ──< Rapot(Akademik) ──< NilaiMapel (angka + predikat + deskripsi)
                └─ kehadiran(S/I/A), saran, keputusan_naik, next_kuttab, walas, kepala
Santri ──< RapotQuran ── Tahsin(aspek/target/capaian/nilai) + Tahfidz(target/status)
                        └─ Juziyah (per surah: nilai + predikat)
Mapel (kategori, per-jenjang) ; Personel (walas, koordinator, guru qur'an, penguji, kepala)
```

---

## 8. Analisis Sistem Saat Ini vs Rancangan

Legenda: ✅ sudah sesuai · ⚠️ sebagian / perlu penyesuaian · ❌ belum ada.

| # | Aspek | Rancangan (referensi) | Sistem saat ini | Status |
|---|---|---|---|---|
| 1 | **Kategori mapel** | Muatan Khusus, Tsaqofah, Murofaqot, Qur'an | `Subject::CATEGORIES` persis sama | ✅ |
| 2 | **Interval predikat akademik** | 93/88/76/70 → Istimewa…Kurang | `AcademicPredikat::INTERVALS` persis | ✅ |
| 3 | **Interval predikat Qur'an** | 90/80/70/60 → Mumtaz…Rasib | `QuranPredikat::INTERVALS` persis | ✅ |
| 4 | **Rapot MID vs Semester** | 2 jenis + MID memuat ringkasan Qur'an | `ReportCard::TYPES` + `ReportCardPdfController::mid()` menyisipkan Tahsin/Tahfidz | ✅ |
| 5 | **Kehadiran S/I/A** | Sakit/Izin/Alpa per rapot | `report_cards.sick_days/permit_days/absent_days` | ✅ |
| 6 | **Keputusan kenaikan** | Naik/Tidak + "Ke Kuttab: …" | `promotion_status` + `next_kuttab` | ✅ |
| 7 | **Tanda tangan berjenjang** | Walas + Kepala Kuttab; Koordinator + Guru Qur'an + Penguji | `homeroom_teacher_id`, `principal_id`, `quran_coordinator_id`, `quran_teacher_id`, `examiner_id` + NIP di users | ✅ |
| 8 | **Dokumen "Deskripsi Hasil Belajar"** (naratif per mapel) | Halaman terpisah: 1 paragraf/mapel + saran + keputusan | `grades.note` (per mapel) **ada** kolomnya, tetapi PDF akademik hanya menampilkan `homeroom_note`/`principal_note` tingkat rapot; **dokumen deskripsi per-mapel tidak digenerate** | ❌ |
| 9 | **Tahsin (UMMI)** | aspek/target/capaian/nilai/keterangan/catatan | `TahsinReport` + `TahsinAssessment(aspect,target,achievement,score,predikat,note)` | ✅ |
| 10 | **Tahfidz + status** | target/pencapaian/status + rincian surah | `TahfidzReport(target,achievement,status)` + `TahfidzDetail` | ✅ |
| 11 | **Form Juziyah per surah** | daftar surah + nilai + predikat | `TahfidzDetail(surah,juz,from/to_ayah,score,predikat)` + route `raport.juziyah` | ✅ (lihat catatan A) |
| 12 | **Jenjang = Kuttab** | Tamhidi, Awwal, Tsaani, … (bukan "Kelas SD") | `students.kuttab` **ada**, tapi `grade_level` + `getGradeLabelAttribute()` masih "Kelas X SD" | ⚠️ dua sumber jenjang; label mobile/UI masih "SD" |
| 13 | **Rombel paralel (Alif/Ba/Ta, kode 1A/2B)** | entitas rombel: level+paralel+kampus+walas+tahun | **Diimplementasikan:** model `Rombel` + pivot `rombel_student` (roll_number) + `RombelResource` (CRUD + kelola santri) | ✅ |
| 14 | **Peringkat (ranking) di leger** | kolom PERINGKAT per rombel | **Diimplementasikan:** `RombelRanker` + `report_cards.rank` + aksi "Hitung Peringkat" + command `report-cards:rank` (seri berbagi peringkat) | ✅ |
| 15 | **Buku Induk lengkap** | biodata + data ayah & ibu (pendidikan, pekerjaan, penghasilan, TTL, alamat) + kesehatan + foto | `Student` (nis, nik, name, nickname, gender, birth_date, address, previous_school, registration_class, registered_at, kuttab, status) + `Guardian(type,name,nik,phone,occupation,income_range)` | ⚠️ sebagian besar field Buku Induk belum ada (lihat catatan B) |
| 16 | **Olah nilai (NTH/NUH/Mid/Sikap)** | 4 tahap per mapel di Excel | `Grade` hanya simpan `score` akhir + `note` | ⚠️ by design (input nilai akhir); olah nilai belum jadi fitur |
| 17 | **Multi-kampus** | 4 kampus, rombel per kampus | `Campus` + `students.campus_id` | ✅ (relasi santri↔kampus ada; rombel belum) |
| 18 | **Penomoran urut cetak (NOMOR)** | tiap rapot punya "NOMOR" (urut dalam rombel) | **Diimplementasikan:** `rombel_student.roll_number` → accessor `ReportCard::roll_number` → kotak "NOMOR" di PDF akademik | ✅ |

### Catatan A — Form Juziyah dua kolom nilai
Berkas juziyah menampilkan **dua nilai per surah** (kemungkinan penilaian semester Ganjil & Genap,
atau dua kali setoran). `TahfidzDetail` saat ini punya **satu** `score`. Bila memang perlu dua
penilaian per surah, tambahkan kolom (mis. `score_1`/`score_2` atau relasi setoran).

### Catatan B — Field Buku Induk yang belum tertampung
Belum ada di `Student`/`Guardian`: `nickname` ✅(ada) — namun **belum**: tempat lahir (terpisah dari tanggal),
anak ke-, jumlah saudara kandung/tiri, bahasa sehari-hari, foto, tinggal dengan, jarak, **golongan darah**,
riwayat penyakit, tinggi/berat; untuk ortu: **TTL, pendidikan, penghasilan nominal, alamat & telepon per-ortu,
status hidup**; perkembangan: tanggal keluar, tamat belajar, no. STTB. `Guardian` hanya `occupation` +
`income_range` (rentang, bukan nominal).

---

## 9. Rekomendasi Prioritas

| Prioritas | Rekomendasi | Menutup gap |
|---|---|---|
| ~~Tinggi~~ ✅ | ~~Tambah entitas **Rombel**~~ **SELESAI** — model `Rombel`, pivot `rombel_student`, `RombelResource` | #13, #18 |
| ~~Tinggi~~ ✅ | ~~Hitung **peringkat** & **NOMOR urut** otomatis~~ **SELESAI** — `RombelRanker`, command, aksi Filament, tampil di PDF | #14, #18 |
| **Sedang** | Jadikan **Kuttab** sumber jenjang tunggal; pensiunkan/label ulang `grade_level` "Kelas SD" → level Kuttab | #12 |
| **Sedang** | Perluas **Buku Induk**: lengkapi biodata santri + data ayah & ibu (model `Guardian` diperkaya) + upload foto | #15 |
| **Sedang** | Buat **dokumen PDF "Deskripsi Hasil Belajar"** baru (naratif per mapel dari `grades.note` + saran + keputusan) — belum ada | #8 |
| **Rendah** | Dukung **dua nilai per surah** pada juziyah bila diperlukan | Catatan A |
| **Rendah (opsional)** | Fitur **olah nilai** (Sikap+NTH+NUH+Mid → NAK) bila ingin proses di aplikasi, bukan input akhir | #16 |

---

## 10. Kesimpulan

Inti model penilaian Kuttab Baitul Izzah **sudah tertangkap dengan baik** oleh sistem: kategori mapel,
dua interval predikat (akademik & Qur'an), tiga jenis dokumen (Semester, MID, Qur'an + Juziyah), kehadiran,
keputusan kenaikan, dan tanda tangan berjenjang semuanya cocok dengan berkas asli.

Kekurangan struktural utama sudah **ditutup**: **(1) entitas Rombel** kini ada (model + pivot + Filament
resource), dan **(2) peringkat/NOMOR dihitung otomatis** per rombel (service + command + aksi Filament,
tampil di PDF). Sisa pekerjaan bersifat kelengkapan data & dokumen: **(3) Buku Induk belum selengkap form
aslinya** dan **(4) dokumen "Deskripsi Hasil Belajar" per-mapel belum digenerate**.
