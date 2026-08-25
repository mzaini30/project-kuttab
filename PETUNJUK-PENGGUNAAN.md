# 📘 Petunjuk Penggunaan Aplikasi Homeschooling

Panduan **cara memakai aplikasi sehari-hari** untuk **Admin**, **Guru/Tutor**, dan **Orang Tua**.

> Dokumen ini membahas *penggunaan*. Untuk cara **memasang & menjalankan** aplikasi (composer, migrasi, Expo, dll.), lihat [`PANDUAN.md`](PANDUAN.md).
> Versi PDF dari panduan ini bisa diunduh langsung dari aplikasi di alamat **`/panduan`**.

---

## Daftar Isi

1. [Sekilas Aplikasi](#1-sekilas-aplikasi)
2. [Cara Masuk (Login)](#2-cara-masuk-login)
3. [Panduan Admin](#3-panduan-admin)
4. [Panduan Guru / Tutor](#4-panduan-guru--tutor)
5. [Panduan Orang Tua (Portal Web)](#5-panduan-orang-tua-portal-web)
6. [Mencetak Rapot (PDF)](#6-mencetak-rapot-pdf)
7. [Aplikasi Mobile untuk Orang Tua](#7-aplikasi-mobile-untuk-orang-tua)
8. [Operasi Umum di Semua Menu](#8-operasi-umum-di-semua-menu)
9. [Pertanyaan Umum (FAQ)](#9-pertanyaan-umum-faq)
10. [Istilah](#10-istilah)

---

## 1. Sekilas Aplikasi

**Sistem Homeschooling** adalah aplikasi terpadu untuk mengelola kegiatan belajar santri di beberapa **rumah belajar (kampus)** sekaligus: jadwal, materi, absensi, tagihan/SPP, rombel, serta rapot digital (akademik & Al-Qur'an).

Aplikasi terdiri dari dua bagian:

| Bagian | Dipakai oleh | Cara membuka |
|---|---|---|
| **Aplikasi Web (Portal)** | Admin, Guru/Tutor, Orang Tua | Browser (Chrome, Edge, dll.) |
| **Aplikasi Mobile** | Orang Tua | Aplikasi di HP |

### Tiga Portal sesuai Peran

Setiap peran punya portal sendiri dengan **alamat berbeda**:

| Peran | Alamat Portal | Isi Menu |
|---|---|---|
| **Admin** | `/admin` | Seluruh data & pengaturan |
| **Guru / Tutor** | `/guru` | Jadwal, Materi, Siswa, Olah Nilai Mapel, Rapot Akademik, Tahsin, Tahfidz |
| **Orang Tua** | `/ortu` | Jadwal, Tagihan, Rapot anak |

> **Alamat aplikasi.** Versi online: `https://homeschooling-app-production.up.railway.app` — portal admin di `/admin`, guru di `/guru`, orang tua di `/ortu`.
> Jika dijalankan di komputer sendiri, ganti dengan `http://127.0.0.1:8000`.

**Halaman depan (`/`)** bersifat publik: berisi profil singkat lembaga dan statistik (jumlah kampus, santri, tutor, mata pelajaran).

---

## 2. Cara Masuk (Login)

1. Buka alamat portal **sesuai peran Anda** di browser (mis. guru → `/guru`).
2. Masukkan **Email** dan **Password** yang diberikan Admin.
3. Klik tombol **Sign in**.

**Penting:**

- Orang tua & guru **tidak bisa** masuk ke portal Admin. Gunakan portal sesuai peran — salah portal akan ditolak walaupun password benar.
- **Super Admin** boleh masuk ke ketiga portal.
- **Santri bukan akun login.** Data santri dikelola Admin/Guru; yang punya akun hanya Admin, Guru/Tutor, dan Orang Tua.
- Ganti password awal dari Admin lewat menu profil di **pojok kanan atas**.

### Keluar (Logout)

Klik nama akun di pojok kanan atas → **Sign out**.

---

## 3. Panduan Admin

Portal Admin dibuka di **`/admin`**. Admin memiliki akses penuh ke semua data, semua kampus, dan semua santri.

### 3.1 Dashboard Admin

Halaman pertama setelah login menampilkan ringkasan:

- **Statistik umum** — jumlah kampus, santri, tutor, mata pelajaran.
- **Grafik Status Tagihan** — perbandingan tagihan lunas / belum bayar.
- **Grafik Pembayaran Bulanan** — tren penerimaan per bulan.
- **Grafik Santri per Kampus**.

### 3.2 Peta Menu Admin

| Kelompok | Menu | Fungsi |
|---|---|---|
| **Data Master** | Kampus / Rumah Belajar | Lokasi belajar |
| | Siswa / Santri | Data santri |
| | Rombel / Rombongan Belajar | Kelas & wali kelas |
| **Akademik** | Mata Pelajaran | Daftar mapel + kelompoknya |
| | Materi | Bahan belajar |
| | Jadwal | Jadwal belajar |
| | Olah Nilai Mapel | Pengolahan nilai sikap & akademik per mapel |
| **Rapot** | Rapot Akademik | Rapot MID & Semester |
| | Rapot Al-Qur'an Tahsin | Penilaian bacaan |
| | Rapot Tahfidz | Capaian hafalan |
| **Keuangan** | Tagihan | Tagihan SPP & biaya lain |
| | Jenis Biaya | Master jenis biaya |
| **Kesiswaan** | Orang Tua / Wali | Data ayah/ibu/wali santri |
| **Sarana & Prasarana** | Sarana & Prasarana | Inventaris per kampus |
| **Manajemen Pengguna** | Pengguna | Akun login (admin/tutor/orang tua) |

### 3.3 Urutan Setup Awal (Sekali di Awal)

Lakukan berurutan agar data saling terhubung:

1. **Kampus / Rumah Belajar** → **New** → isi *Nama Rumah Belajar*, *Alamat*, *No. Telepon*, *Penanggung Jawab*.
2. **Pengguna** → **New** → buat akun **Tutor** (peran: Tutor) dan **Orang Tua** (peran: Orang Tua). Isi *Nama Lengkap*, *Email*, *Peran*, *No. Telepon*, *Password*.
3. **Mata Pelajaran** → **New** → isi *Nama Mata Pelajaran* + *Deskripsi*. Mapel dikelompokkan menjadi: **Muatan Khusus**, **Tsaqofah**, **Murofaqot**, dan **Qur'an** (urutan kelompok ini dipakai saat mencetak rapot).
4. **Siswa / Santri** → **New** → lihat detail di bawah.
5. **Rombel** → **New** → kelompokkan santri ke dalam kelas.
6. **Jenis Biaya** lalu **Tagihan** → untuk penagihan SPP.
7. **Jadwal** → agar kegiatan belajar tampil di portal guru & orang tua serta aplikasi mobile.

### 3.4 Mengelola Santri

Menu **Siswa / Santri** → **New**. Form terbagi tiga bagian:

**Data Siswa**
| Field | Keterangan |
|---|---|
| Nama Lengkap | wajib |
| Nama Panggilan | opsional |
| NIS | nomor induk santri, tidak boleh sama dengan santri lain |
| NIK | opsional |
| Kampus / Rumah Belajar | wajib |
| Jenis Kelamin | Laki-laki / Perempuan |
| Kelas (SD) | Kelas 1 – Kelas 6 |
| Tanggal Lahir | opsional |
| Status | **Aktif**, **Nonaktif**, atau **Lulus** |
| Alamat | opsional |

**Data Pendaftaran** — *Asal Sekolah*, *Mendaftar untuk Kelas* (mis. "Kuttab Awwal"), *Tanggal Pendaftaran*.

**Akun Orang Tua (login)** — pilih satu atau lebih akun berperan *Orang Tua*. **Inilah yang menentukan** siapa yang bisa melihat data santri ini di portal `/ortu` dan aplikasi mobile.

Setelah santri disimpan, tersedia tab tambahan di halaman edit:

- **Orang Tua / Wali** — data lengkap ayah/ibu/wali (Nama, NIK, No. HP, Pekerjaan, Penghasilan, dan opsional ditautkan ke akun login).
- **Tagihan** — daftar tagihan santri tersebut.

> **Bedakan dua hal ini:** *Akun Orang Tua* = akun untuk login. *Orang Tua / Wali* = data administratif ayah/ibu/wali yang dicetak di dokumen. Satu wali boleh punya akun login, boleh juga tidak.

**Menyaring data:** gunakan filter **Kampus**, **Kelas**, dan **Status** di atas tabel.

### 3.5 Rombel (Rombongan Belajar)

Menu **Rombel** dipakai untuk mengelompokkan santri per kelas dan tahun ajaran.

Form:

| Field | Keterangan |
|---|---|
| Kampus / Rumah Belajar | wajib |
| Tahun Ajaran | format `2026/2027` |
| Level Kuttab | Tamhidi, Awwal, Tsaani, Tsaalits, Raabi', Khaamis, Saadis |
| Paralel | Alif, Ba', Ta' |
| Kode | mis. `1A` |
| Nama Rombel | **kosongkan** agar terisi otomatis dari Level + Paralel + Kode (mis. "Awwal Alif 1A") |
| Wali Kelas | pilih dari tutor/admin |
| Pendamping | guru pendamping, opsional |

Setelah disimpan, buka rombel tersebut → tab **Santri** untuk menambahkan anggota rombel.

**Mengisi anggota rombel:** klik **Tambah Santri** → saring dulu dengan **Kelas (SD)**, **Kampus**, dan **Status** (bawaannya kampus rombel ini + status Aktif) → daftar nama muncul terurut menurut abjad, tinggal **dicentang** sebanyak yang perlu, lalu **Masukkan ke Rombel**. Santri yang sudah ada di rombel ini tidak ikut ditawarkan, dan **No. Urut** diberikan otomatis menurut abjad nama menyambung nomor terakhir.

> Kalau No. Urut sudah telanjur acak, klik **Urutkan No. Urut menurut Nama** untuk menomori ulang 1, 2, 3, … seisi rombel.

**Menghitung peringkat:** pada baris rombel klik tombol **Hitung Peringkat** (ikon piala) → pilih **Semester** (Ganjil/Genap) dan **Jenis Rapot** (MID Semester / Semester) → sistem menghitung peringkat seluruh santri rombel berdasarkan **rata-rata nilai rapot** pada periode itu. Hasilnya muncul di kolom **Peringkat** pada menu Rapot Akademik dan tercetak di PDF rapot.

> Jalankan **setelah semua nilai terisi**. Jika muncul pesan "Tidak ada rapot bernilai pada periode itu", berarti rapot untuk semester/jenis tersebut belum dibuat atau belum ada nilainya.

### 3.6 Keuangan: Jenis Biaya & Tagihan

**Langkah 1 — Jenis Biaya.** Menu **Jenis Biaya** → **New**:

| Field | Keterangan |
|---|---|
| Nama Jenis Biaya | mis. "SPP Bulanan", "Uang Kegiatan" |
| Nominal Default | terisi otomatis saat membuat tagihan |
| Berulang / Bulanan (SPP) | aktifkan untuk biaya bulanan |
| Keterangan | opsional |

**Langkah 2 — Tagihan.** Menu **Tagihan** → **New**:

| Field | Keterangan |
|---|---|
| Santri | wajib |
| Jenis Biaya | memilihnya akan mengisi *Nominal* otomatis |
| Judul | untuk biaya sekali/agenda, mis. "Study Tour Bandung" |
| Bulan Periode & Tahun Periode | untuk tagihan bulanan (SPP) |
| Nominal | dalam Rupiah |
| Jatuh Tempo | tanggal |
| Status | **Belum Bayar**, **Menunggu**, **Lunas** |
| Metode | Tunai / Transfer |
| Tanggal Bayar, Catatan | diisi saat pembayaran diterima |

**Langkah 3 — Menandai lunas.** Pada baris tagihan klik **Tandai Lunas** → pilih *Metode Pembayaran* dan *Tanggal Bayar* → konfirmasi. Sistem mencatat siapa yang memverifikasi. Untuk banyak tagihan sekaligus, centang beberapa baris lalu gunakan aksi massal di atas tabel.

> Angka merah di samping menu **Tagihan** menunjukkan jumlah tagihan yang **belum dibayar**.

### 3.7 Sarana & Prasarana

Menu **Sarana & Prasarana** mencatat inventaris tiap kampus: *Kampus*, *Nama Barang*, *Kategori*, *Jumlah*, *Kondisi*, *Tanggal Perolehan*, *Catatan*. Kategori baru bisa dibuat langsung dari form (isi *Nama Kategori* + *Keterangan*).

### 3.8 Manajemen Pengguna

Menu **Pengguna** → **New**: *Nama Lengkap*, *Email* (unik, dipakai untuk login), *Peran*, *No. Telepon*, *Password*.

Peran menentukan portal yang bisa diakses:

| Peran | Portal |
|---|---|
| Super Admin | `/admin`, `/guru`, `/ortu` (semua) |
| Tutor | `/guru` |
| Orang Tua | `/ortu` + aplikasi mobile |

> **Reset password:** buka Pengguna → Edit → isi kolom *Password* dengan password baru → **Save**. Mengosongkan kolom password berarti password lama tetap dipakai.

---

## 4. Panduan Guru / Tutor

Portal Guru dibuka di **`/guru`**. Data yang tampil **otomatis tersaring**: guru hanya melihat jadwal yang ia ampu dan santri yang ia ajar.

### 4.1 Dashboard Guru

Menampilkan ringkasan jumlah jadwal, santri binaan, dan materi milik Anda.

### 4.2 Jadwal

1. Buka menu **Jadwal** → daftar jadwal yang Anda ampu.
2. Klik **New** untuk membuat jadwal baru:

| Field | Keterangan |
|---|---|
| Judul / Topik | mis. "Sirah Nabawiyah — Hijrah" |
| Mata Pelajaran | wajib |
| Tutor | **terkunci ke akun Anda** di portal guru |
| Kampus / Rumah Belajar | opsional untuk jadwal online |
| Tipe | **Online** atau **Offline (Tatap Muka)** |
| Link Meeting | muncul hanya jika tipe = Online (link Zoom / Google Meet) |
| Waktu Mulai | wajib |
| Waktu Selesai | harus setelah waktu mulai |
| Siswa Peserta | pilih santri yang ikut — **bisa lebih dari satu** |

3. Klik **Create**. Jadwal langsung tampil di portal orang tua peserta dan aplikasi mobile mereka.

> **Wajib diisi:** kolom *Siswa Peserta*. Jika kosong, jadwal tidak akan muncul di portal/aplikasi orang tua mana pun.

### 4.3 Materi

Menu **Materi** untuk membagikan bahan belajar. Klik **New**:

1. Isi *Judul Materi* dan pilih *Mata Pelajaran*.
2. Pilih **Jenis Konten**, lalu isi kontennya:
   - **File** → unggah berkas (PDF, dokumen, gambar).
   - **Video** → unggah berkas video **atau** tempel URL video.
   - **Link** → tempel URL/tautan.
   - **Teks** → tulis langsung isi materi.
3. Klik **Create**.

### 4.4 Siswa / Santri

Menu **Siswa** menampilkan data santri binaan Anda (nama, NIS, kampus, kelas, orang tua, status) sebagai rujukan saat menilai.

### 4.5 Olah Nilai Mapel

Menu **Olah Nilai Mapel** adalah versi digital dari berkas Excel *"Olah Nilai Mapel"*: satu lembar per **mata pelajaran + rombel + semester**. Seluruh perhitungan (rata-rata sikap, NTH, NUH, NAK, nilai rapot, predikat) dilakukan otomatis.

#### a. Membuat lembar nilai

1. Menu **Olah Nilai Mapel** → **Lembar Nilai Baru**.
2. Isi **Mata Pelajaran**, **Rombel / Kelas**, dan **Semester**. *Pengampu* terkunci ke akun Anda, dan **Tahun Ajaran** sudah terisi tahun ajaran berjalan (mis. `2026/2027`) — ubah bila perlu.
3. Bagian **Tanggal Penilaian** (tertutup) untuk mencatat tanggal tiap kolom penilaian: **Tanggal Pertemuan** (sikap harian), **Tanggal Tugas Harian**, dan **Tanggal Ulangan Harian**. Tanggal dipilih sendiri oleh guru, berlaku untuk seluruh santri, dan ikut tercetak di rekap.
4. Bagian **Bobot Penilaian** (tertutup) hanya perlu diubah bila format penilaian berbeda dari standar:

| Komponen | Bobot Standar |
|---|---|
| Nilai Tugas Harian (NTH) | 30% |
| Nilai Ulangan Harian (NUH) | 20% |
| MID Semester | 20% |
| Ujian Semester | 30% |
| Porsi Nilai Sikap pada rapot | 55% |
| Porsi Nilai Akademik pada rapot | 45% |

5. Klik **Create**. **Seluruh santri rombel langsung masuk** ke tabel nilai — Anda tidak perlu memilih santri satu per satu.

> Kalau ada santri baru masuk rombel setelah lembar dibuat, cukup buka lembarnya dan klik **Save changes** — santri baru ikut tertarik otomatis. Bisa juga lewat tombol **Tarik Santri dari Rombel** di atas tabel. Santri yang sudah ada tidak akan terduplikasi, dan tombol **Tambah Santri** hanya menawarkan santri dari rombel lembar ini.

#### b. Mengisi nilai

Pada baris santri klik **Isi Nilai**. Form terbagi tiga tab:

**Tab Sikap** — klik **Tambah Pertemuan** untuk tiap pertemuan (maksimal 8). Ketiga aspek **sudah bernilai 30** begitu pertemuan ditambahkan, jadi Anda hanya perlu *menurunkan* nilai santri yang belum memenuhi — bukan mengisi semuanya satu per satu. Tanggal tiap pertemuan ditampilkan sebagai acuan. Aspeknya:

| Aspek | Penjelasan |
|---|---|
| **Kedisiplinan (D)** | Mengerjakan tugas & kelengkapan alat belajar |
| **Ketertiban (T)** | Menjaga adab tanpa diingatkan |
| **Keaktifan (A)** | Aktif bertanya & menjawab |
| **Kejujuran (J)** | *Khusus saat ujian* — mengerjakan secara mandiri |

Tiap aspek dinilai **30** (terpenuhi), **25** (sebagian terpenuhi), atau **20** (belum terpenuhi). Isi juga **Sikap saat Ujian MID** dan **Sikap saat Ujian Semester** (D, T, J) — dua bagian ini sengaja dibiarkan kosong agar tidak ikut terhitung sebelum ujian benar-benar dinilai.

**Tab Akademik** — **Tambah Tugas** untuk tiap Nilai Tugas Harian (maks. 10), **Tambah Ulangan** untuk Nilai Ulangan Harian (maks. 5), lalu isi **Nilai MID Semester** dan **Nilai Ujian Semester**. Semua bernilai 0–100.

**Tab Rapot** — menampilkan **Ringkasan Perhitungan** yang ikut berubah saat Anda mengisi nilai. Di sini juga tersedia:
- **Nilai Akhir Akademik (Perbaikan)** — isi hanya bila nilai akademik perlu diperbaiki; kosongkan untuk memakai hasil hitung.
- **Deskripsi Capaian** — kalimat yang akan tercetak di rapot santri.

Klik **Save changes**. Kolom perhitungan di tabel langsung diperbarui.

#### c. Cara nilai dihitung

```
Sikap tiap pertemuan = D + T + A            (tiap aspek 20/25/30)
Sikap saat ujian     = D + T + J
Rata-rata Sikap      = rata-rata seluruh pertemuan + MID + Semester
NTH                  = rata-rata nilai tugas harian
NUH                  = rata-rata nilai ulangan harian
NAK                  = NTH·30% + NUH·20% + MID·20% + Semester·30%
Nilai Rapot          = Rata-rata Sikap·55% + NAK·45%
```

Predikat **Nilai Rapot**: ≥93 Istimewa · ≥88 Sangat Baik · ≥76 Baik · ≥70 Cukup · <70 Kurang.
Predikat **NAK**: ≥93 Istimewa · ≥88 Sangat Baik · ≥76 Baik · ≥65 Cukup · <65 Remidi.

#### d. Mencetak & menyalin ke rapot

Tombol di kanan atas halaman lembar nilai (juga tersedia di daftar lembar):

Tersedia **empat cetakan** yang sepadan dengan keempat sheet pada berkas Excel aslinya:

| Tombol | Isi | Sepadan sheet |
|---|---|---|
| **Cetak Daftar Nilai Sikap** | Nilai tiap aspek (D/T/A) per pertemuan + ujian MID & Semester (D/T/J), lengkap dengan keterangan penilaian | `Sikap` |
| **Cetak Daftar Nilai Akademik** | Nilai tugas harian (1–10), ulangan harian (1–5), MID, dan semester | `Akademik` |
| **Cetak Rekap Nilai** | Total sikap per pertemuan, rata-rata, NTH, NUH, MID, Semester, NAK, keterangan, dan NAK perbaikan | `Rekap` |
| **Cetak Nilai Rapot** | Nilai rapot, keterangan, dan deskripsi capaian | `RAPORT` |

Tanggal penilaian yang Anda isi ikut tercetak sebagai sub-judul kolom.

Selain mencetak, tersedia juga:

| Tombol | Fungsi |
|---|---|
| **Salin ke Rapot Akademik** | Menulis nilai & deskripsi tiap santri ke Rapot Akademik semester berjalan |

> **Salin ke Rapot Akademik** membuat rapot semester santri bila belum ada, lalu mengisi nilai mata pelajaran ini. Nilai lama pada mapel yang sama **akan ditimpa**, jadi aman dijalankan ulang setelah ada perbaikan. Santri yang belum punya nilai dilewati.

### 4.6 Rapot & Penilaian

Guru mengisi tiga jenis rapot:

| Menu | Isi |
|---|---|
| **Rapot Akademik** | Nilai per mata pelajaran + catatan wali kelas |
| **Rapot Al-Qur'an Tahsin** | Penilaian aspek bacaan |
| **Rapot Tahfidz** | Capaian hafalan + form juziyah |

#### a. Rapot Akademik

1. Menu **Rapot Akademik** → **New**.
2. Isi:
   - **Siswa** (wajib)
   - **Jenis Rapot** — **MID Semester** atau **Semester**
   - **Semester** — Ganjil / Genap
   - **Tahun Ajaran** — mis. `2025/2026`
   - **Catatan Wali Kelas**
3. Klik **Create**. **Simpan dulu** — kolom nilai baru muncul setelah rapot tersimpan.
4. Di halaman edit, buka tab **Nilai Mata Pelajaran** → **Tambah Nilai**:
   - *Mata Pelajaran*
   - *Nilai* (0–100)
   - *Deskripsi Capaian* — kalimat deskriptif yang tercetak di rapot
5. Ulangi untuk setiap mapel. Rata-rata dihitung otomatis.

> Warna nilai: **hijau** ≥ 85, **kuning** 70–84, **merah** < 70.

#### b. Rapot Tahsin

1. Menu **Rapot Al-Qur'an Tahsin** → **New** → isi *Santri*, *Jilid / Tingkat*, *Semester*, *Tahun Ajaran*, *Catatan Pembimbing* → **Create**.
2. Buka kembali → tab **Aspek Penilaian** → tambahkan tiap aspek: *Aspek*, *Nilai (0–100)*, *Predikat* (mis. Mumtaz / Jayyid), *Catatan*.

#### c. Rapot Tahfidz

1. Menu **Rapot Tahfidz** → **New** → isi *Santri*, *Total Capaian (Juz)*, *Semester*, *Tahun Ajaran*, *Catatan Pembimbing* → **Create**.
2. Buka kembali → tab **Detail Hafalan** → tambahkan tiap capaian:
   - *Surah* (wajib), *Juz* (1–30), *Dari Ayat* – *Sampai Ayat*
   - *Predikat* — Mumtaz / Jayyid Jiddan / Jayyid
   - *Murojaah* — Lancar / Cukup / Kurang

Setelah lengkap, cetak PDF — lihat [Bagian 6](#6-mencetak-rapot-pdf).

---

## 5. Panduan Orang Tua (Portal Web)

Portal Orang Tua dibuka di **`/ortu`**. Anda **hanya melihat data anak sendiri**.

### 5.1 Dashboard

Menampilkan ringkasan jumlah anak, jadwal, serta **daftar tagihan anak** beserta statusnya.

### 5.2 Jadwal Anak

Menu **Jadwal** menampilkan jadwal belajar anak-anak Anda: waktu, topik, mata pelajaran, tutor, kampus, dan tipe (Online / Tatap Muka). Untuk jadwal online, link meeting tersedia di detail jadwal.

### 5.3 Tagihan

Menu **Tagihan** menampilkan seluruh tagihan anak: jenis biaya, periode/judul, nominal, jatuh tempo, dan status:

| Status | Arti |
|---|---|
| 🟢 **Lunas** | pembayaran sudah diverifikasi Admin |
| 🟡 **Menunggu** | pembayaran sedang diproses |
| 🔴 **Belum Bayar** | belum dibayar |

Angka merah di samping menu Tagihan = jumlah tagihan anak yang belum dibayar.

> Orang tua **tidak bisa** mengubah status tagihan. Setelah membayar, status diperbarui oleh Admin.

### 5.4 Rapot Anak

Menu **Rapot Akademik**, **Rapot Al-Qur'an Tahsin**, dan **Rapot Tahfidz** menampilkan hasil belajar anak — nilai per mapel, rata-rata, peringkat, capaian hafalan. Gunakan tombol **Cetak PDF** untuk mengunduh.

---

## 6. Mencetak Rapot (PDF)

Rapot dapat diunduh sebagai berkas PDF siap cetak. Tersedia untuk Admin, Guru, dan Orang Tua sesuai hak akses masing-masing.

| Jenis PDF | Dari menu | Isi |
|---|---|---|
| **Rapot Akademik (Leger)** | Rapot Akademik (jenis *Semester*) | Nilai per mapel dikelompokkan per kategori, rata-rata, peringkat, catatan wali kelas |
| **Rapot MID Semester** | Rapot Akademik (jenis *MID Semester*) | Laporan nilai tengah semester |
| **Rapot Tahsin** | Rapot Al-Qur'an Tahsin | Penilaian aspek bacaan per santri |
| **Rapot Tahfidz** | Rapot Tahfidz | Capaian hafalan per surah/juz |
| **Form Juziyah** | Rapot Tahfidz | Form capaian per juz |

**Langkah:**

1. Buka menu rapot yang sesuai.
2. Pada baris data, klik tombol **Cetak PDF** (ikon printer). Khusus Tahfidz tersedia dua tombol: **Cetak PDF** dan **Form Juziyah**.
3. PDF terbuka di tab baru — simpan, atau cetak lewat menu browser (**Ctrl + P**).

> Jenis PDF akademik dipilih otomatis: rapot berjenis *MID Semester* mencetak format MID, selain itu mencetak format Leger/Semester.

**Jika PDF tidak bisa dibuka:** pastikan Anda masih login dan rapot tersebut memang milik Anda/anak Anda — akses PDF dilindungi sesuai peran.

---

## 7. Aplikasi Mobile untuk Orang Tua

Aplikasi mobile khusus orang tua untuk memantau anak dari HP.

### Masuk

1. Buka aplikasi → layar **Login**.
2. Masukkan **email & password yang sama** dengan portal web orang tua.

### Layar Dashboard

Menampilkan **daftar anak** dan **jadwal belajar hari ini**. Ketuk salah satu anak untuk membuka detailnya.

### Layar Detail Anak

Berisi empat tab:

| Tab | Isi |
|---|---|
| **Jadwal** | Jadwal belajar anak |
| **SPP** | Riwayat tagihan + jumlah tunggakan. Status: Lunas / Menunggu / Belum Bayar |
| **Rapot** | Rapot per semester beserta nilainya |
| **Absensi** | Riwayat kehadiran: Hadir / Sakit / Izin / Tidak Hadir |

> **Tips:** tarik layar ke bawah (*pull-to-refresh*) untuk memuat data terbaru, misalnya setelah admin/guru menambah jadwal atau memverifikasi pembayaran.

### Mengisi nilai tanpa sinyal (aplikasi guru)

Aplikasi guru di `/m` tetap bisa dipakai walau sinyal hilang di tengah mengisi nilai:

1. Saat jaringan mati, muncul pita **"Mode luring — nilai disimpan di perangkat."**
2. Tekan **Simpan** seperti biasa. Nilai disimpan di HP, bukan hilang.
3. Begitu sinyal kembali, nilai **terkirim otomatis** dan muncul pemberitahuan berapa isian yang tersimpan ke server.
4. Selama masih ada yang tertunda, pita kuning menampilkan **"N isian menunggu terkirim"** beserta tombol **Kirim sekarang**.

Beberapa hal yang perlu diketahui:

- Antrian tersimpan **per akun** — kalau HP dipakai bergantian, isian tiap guru tidak tercampur.
- Kalau sesi berakhir saat menyimpan, nilai tetap diantre. Cukup masuk kembali, lalu antrian terkirim sendiri.
- Halaman yang pernah dibuka bisa dibuka lagi tanpa sinyal, tetapi halaman yang belum pernah dibuka menampilkan pesan "Tidak ada koneksi".
- Jangan menghapus data aplikasi di HP selama masih ada isian yang menunggu terkirim.

---

## 8. Operasi Umum di Semua Menu

Semua menu di portal web memakai pola yang sama:

| Tindakan | Cara |
|---|---|
| **Menambah data** | Klik **New** di kanan atas → isi form → **Create** |
| **Mengubah data** | Klik ikon **Edit** (pensil) pada baris → ubah → **Save changes** |
| **Melihat detail** | Klik ikon **View** (mata) — tersedia pada menu rapot |
| **Menghapus data** | Klik ikon **Delete** (tempat sampah) → konfirmasi |
| **Menghapus banyak sekaligus** | Centang beberapa baris → pilih aksi massal di atas tabel |
| **Mencari** | Ketik di kotak **Search** di atas tabel |
| **Menyaring** | Klik tombol **Filter** (ikon corong) → pilih kriteria |
| **Mengurutkan** | Klik judul kolom |
| **Menyembunyikan kolom** | Ikon **Toggle columns** di atas tabel |
| **Menciutkan menu samping** | Klik ikon garis tiga di samping logo |

> Data yang sudah dihapus **tidak bisa dikembalikan**. Untuk santri yang berhenti, ubah *Status* menjadi **Nonaktif** atau **Lulus** — jangan dihapus, agar riwayat nilai & pembayarannya tetap tersimpan.

---

## 9. Pertanyaan Umum (FAQ)

| Pertanyaan / Masalah | Jawaban / Solusi |
|---|---|
| Tidak bisa login padahal password benar | Pastikan membuka portal sesuai peran (orang tua di `/ortu`, guru di `/guru`, admin di `/admin`). Minta Admin memeriksa peran akun Anda. |
| Lupa password | Hubungi Admin untuk mereset password akun Anda. |
| Ingin ganti password sendiri | Klik nama akun di pojok kanan atas → menu profil → ubah password. |
| Jadwal anak tidak muncul | Pastikan anak sudah dipilih di kolom **Siswa Peserta** pada jadwal tersebut, lalu segarkan halaman. |
| Guru tidak melihat santri tertentu | Guru hanya melihat santri yang ia ajar. Kaitkan santri tersebut ke salah satu jadwal yang diampu guru itu. |
| Orang tua tidak melihat anaknya | Buka Admin → Siswa → Edit santri → bagian **Akun Orang Tua (login)** → pilih akun orang tua yang bersangkutan. |
| Tombol nilai tidak muncul saat membuat rapot | Simpan (**Create**) rapotnya dulu; tab nilai baru tampil di halaman edit. |
| Nilai di Olah Nilai Mapel belum muncul di rapot | Nilai tidak berpindah otomatis. Klik **Salin ke Rapot Akademik** pada lembar nilai tersebut. |
| Nilai rapot di lembar Olah Nilai kosong (—) | Belum ada satu pun komponen nilai yang terisi untuk santri itu. |
| Peringkat masih kosong | Jalankan **Hitung Peringkat** dari menu Rombel setelah semua nilai terisi, dan pastikan santri sudah masuk rombel. |
| Status SPP belum berubah setelah bayar | Pembayaran diverifikasi Admin lewat tombol **Tandai Lunas**. Setelah itu status berubah menjadi Lunas. |
| Rata-rata rapot terlihat salah | Rata-rata dihitung dari nilai yang terisi. Periksa apakah ada mapel yang belum diberi nilai atau nilai terinput dobel. |
| PDF rapot tidak terbuka | Pastikan masih login, dan rapot memang milik/anak Anda. Cek juga apakah *pop-up blocker* browser menghalangi tab baru. |
| Aplikasi mobile "Network Error" | Pastikan HP terhubung internet dan alamat server benar. Jika memakai server lokal, HP & komputer harus satu jaringan WiFi. |
| Muncul "N isian menunggu terkirim" | Nilai sudah aman di HP tetapi belum sampai ke server. Sambungkan internet lalu tekan **Kirim sekarang**. |
| Nilai yang diisi saat luring belum terlihat di portal web | Nilai baru sampai ke server setelah antrian terkirim. Buka aplikasi guru dalam keadaan online, tunggu pita kuning hilang. |
| Data di aplikasi mobile belum terbarui | Tarik layar ke bawah (*pull-to-refresh*). |

---

## 10. Istilah

| Istilah | Arti |
|---|---|
| **Kampus / Rumah Belajar** | Lokasi tempat kegiatan belajar berlangsung |
| **Rombel** | Rombongan Belajar — kelompok santri dalam satu kelas & tahun ajaran |
| **Level Kuttab** | Tingkatan kelas: Tamhidi, Awwal, Tsaani, Tsaalits, Raabi', Khaamis, Saadis |
| **Paralel** | Pembagian kelas dalam level yang sama: Alif, Ba', Ta' |
| **Leger** | Daftar kumpulan nilai seluruh mata pelajaran dalam satu semester |
| **NTH** | Nilai Tugas Harian |
| **NUH** | Nilai Ulangan Harian |
| **NAK** | Nilai Akhir Akademik — gabungan NTH, NUH, MID, dan Ujian Semester |
| **Remidi** | Nilai akademik di bawah 65, perlu perbaikan |
| **MID Semester** | Penilaian tengah semester |
| **Tahsin** | Perbaikan kualitas bacaan Al-Qur'an |
| **Tahfidz** | Hafalan Al-Qur'an |
| **Juziyah** | Form capaian hafalan per juz |
| **Murojaah** | Pengulangan hafalan — dinilai Lancar / Cukup / Kurang |
| **Predikat** | Nilai kualitatif: Mumtaz (istimewa), Jayyid Jiddan (sangat baik), Jayyid (baik) |
| **Muatan Khusus / Tsaqofah / Murofaqot / Qur'an** | Empat kelompok mata pelajaran pada rapot Kuttab |
| **SPP** | Iuran bulanan santri |
| **Sarpras** | Sarana & Prasarana (inventaris) |

---

Butuh bantuan lebih lanjut? Hubungi Admin sistem homeschooling Anda.

— *Selamat menggunakan aplikasi Homeschooling* 🎓
