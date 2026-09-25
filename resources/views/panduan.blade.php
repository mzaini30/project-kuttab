<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Panduan Penggunaan Aplikasi Homeschooling</title>
<style>
    @page { margin: 18mm 16mm 20mm; }
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 11px; color: #1f2937; margin: 0; line-height: 1.5; }

    h1, h2, h3 { color: #312e81; margin: 0; }
    p { margin: 0 0 7px; }
    ul, ol { margin: 0 0 8px; padding-left: 18px; }
    li { margin-bottom: 3px; }
    .muted { color: #6b7280; }
    .bold { font-weight: bold; }
    .center { text-align: center; }

    /* ---- Cover ---- */
    .cover { text-align: center; padding-top: 120px; page-break-after: always; }
    .cover img { height: 96px; margin-bottom: 18px; }
    .cover .app { font-size: 15px; letter-spacing: 1px; color: #6b7280; text-transform: uppercase; margin-bottom: 10px; }
    .cover .title { font-size: 30px; font-weight: bold; color: #312e81; line-height: 1.25; }
    .cover .subtitle { font-size: 13px; color: #4b5563; margin-top: 14px; }
    .cover .badge { display: inline-block; margin-top: 34px; padding: 6px 16px; border: 1px solid #c7d2fe;
        background: #eef2ff; color: #4338ca; border-radius: 20px; font-size: 11px; }
    .cover .foot { position: absolute; bottom: 0; left: 0; right: 0; font-size: 10px; color: #9ca3af; }

    /* ---- Section ---- */
    .section-head { background: #312e81; color: #fff; padding: 8px 12px; border-radius: 5px;
        font-size: 14px; font-weight: bold; margin: 0 0 12px; }
    .section { page-break-before: always; }
    h3.sub { font-size: 12.5px; color: #4338ca; margin: 14px 0 6px; border-bottom: 1px solid #e5e7eb; padding-bottom: 3px; }

    /* ---- Tables ---- */
    table { width: 100%; border-collapse: collapse; margin: 4px 0 10px; font-size: 10.5px; }
    th, td { border: 1px solid #d1d5db; padding: 5px 8px; text-align: left; vertical-align: top; }
    th { background: #eef2ff; color: #312e81; font-weight: bold; }
    tr:nth-child(even) td { background: #f9fafb; }
    code { background: #f3f4f6; padding: 1px 5px; border-radius: 3px; font-size: 10px; color: #b91c1c; }

    /* ---- Boxes ---- */
    .tip { border-left: 4px solid #10b981; background: #ecfdf5; padding: 7px 10px; margin: 8px 0; border-radius: 0 4px 4px 0; }
    .warn { border-left: 4px solid #f59e0b; background: #fffbeb; padding: 7px 10px; margin: 8px 0; border-radius: 0 4px 4px 0; }
    .tip .h, .warn .h { font-weight: bold; }

    /* ---- Role cards on TOC ---- */
    .rolecard { border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px 10px; margin-bottom: 8px; }
    .rolecard .rt { font-weight: bold; color: #312e81; font-size: 12px; }

    .toc li { margin-bottom: 5px; }
    .step { margin-bottom: 4px; }
    .kbd { border: 1px solid #d1d5db; border-radius: 3px; padding: 0 5px; background: #f9fafb; font-size: 10px; }
</style>
</head>
<body>

{{-- ============ COVER ============ --}}
<div class="cover">
    @if (is_file(public_path('logo.png')))
        <img src="{{ public_path('logo.png') }}" alt="Logo">
    @endif
    <div class="app">Sistem Homeschooling &mdash; Kuttab Baitul Izzah</div>
    <div class="title">Panduan Penggunaan<br>Aplikasi</div>
    <div class="subtitle">Untuk Admin, Guru/Tutor, dan Orang Tua</div>
    <div class="badge">Versi Panduan {{ date('d F Y') }}</div>
    <div class="foot">Dokumen ini menjelaskan cara menggunakan aplikasi sehari-hari.</div>
</div>

{{-- ============ DAFTAR ISI & PENGENALAN ============ --}}
<div class="section-head">1. Pengenalan &amp; Sekilas Aplikasi</div>

<p>Aplikasi <span class="bold">Sistem Homeschooling</span> adalah sistem informasi terpadu untuk mengelola
kegiatan belajar anak di banyak <span class="bold">rumah belajar (kampus)</span> sekaligus: jadwal, materi,
absensi, pembayaran SPP, serta rapot digital (akademik &amp; Qur'an).</p>

<p>Aplikasi terdiri dari dua bagian:</p>
<ul>
    <li><span class="bold">Aplikasi Web (Dashboard)</span> — dibuka lewat browser, dipakai oleh Admin, Guru/Tutor, dan Orang Tua.</li>
    <li><span class="bold">Aplikasi Mobile</span> — aplikasi di HP khusus untuk Orang Tua memantau anak.</li>
</ul>

<h3 class="sub">Tiga Portal sesuai Peran</h3>
<p>Setiap peran memiliki halaman (portal) sendiri dengan alamat berbeda:</p>
<table>
    <tr><th style="width:130px">Peran</th><th>Alamat Portal</th><th>Isi</th></tr>
    <tr><td class="bold">Admin</td><td><code>/admin</code></td><td>Seluruh data &amp; pengaturan</td></tr>
    <tr><td class="bold">Guru / Tutor</td><td><code>/guru</code></td><td>Jadwal, Materi, Siswa, Olah Nilai Mapel, Rapot, Tahsin, Tahfidz</td></tr>
    <tr><td class="bold">Orang Tua</td><td><code>/ortu</code></td><td>Jadwal, Tagihan SPP, Rapot anak</td></tr>
</table>

<div class="tip">
    <span class="h">Alamat aplikasi.</span> Versi online: <code>https://homeschooling-app-production.up.railway.app</code>
    (portal admin di <code>/admin</code>, guru di <code>/guru</code>, orang tua di <code>/ortu</code>).
    Jika dijalankan di komputer lokal, ganti dengan <code>http://127.0.0.1:8000</code>.
</div>

<h3 class="sub">Cara Masuk (Login)</h3>
<ol>
    <li class="step">Buka alamat portal sesuai peran Anda di browser (mis. <code>/guru</code>).</li>
    <li class="step">Masukkan <span class="bold">Email</span> dan <span class="bold">Password</span> yang diberikan admin.</li>
    <li class="step">Klik tombol <span class="kbd">Sign in</span>.</li>
</ol>
<div class="warn">
    <span class="h">Penting.</span> Orang tua &amp; siswa <span class="bold">tidak</span> bisa masuk ke portal Admin.
    Gunakan portal sesuai peran. Password awal dari admin sebaiknya segera diganti melalui menu profil (pojok kanan atas).
</div>

{{-- ============ ADMIN ============ --}}
<div class="section">
<div class="section-head">2. Panduan untuk Admin</div>
<p>Admin memiliki akses penuh. Portal admin dibuka di <code>/admin</code>. Menu tersusun dalam beberapa kelompok:</p>

<h3 class="sub">Kelompok Menu Admin</h3>
<table>
    <tr><th style="width:150px">Kelompok</th><th>Menu</th><th>Fungsi</th></tr>
    <tr><td class="bold">Data Master</td><td>Kampus / Rumah Belajar,<br>Siswa / Santri, Rombel</td><td>Lokasi belajar, data santri, &amp; pembagian kelas</td></tr>
    <tr><td class="bold">Akademik</td><td>Mata Pelajaran, Materi,<br>Jadwal, Olah Nilai Mapel</td><td>Kegiatan belajar &amp; pengolahan nilai</td></tr>
    <tr><td class="bold">Rapot</td><td>Rapot Akademik,<br>Tahsin, Tahfidz</td><td>Hasil belajar &amp; cetak rapot</td></tr>
    <tr><td class="bold">Keuangan</td><td>Jenis Biaya, Tagihan (SPP)</td><td>Tagihan &amp; status pembayaran</td></tr>
    <tr><td class="bold">Kesiswaan</td><td>Orang Tua / Wali</td><td>Data ayah/ibu/wali santri</td></tr>
    <tr><td class="bold">Sarpras</td><td>Sarana &amp; Prasarana</td><td>Inventaris per kampus</td></tr>
    <tr><td class="bold">Manajemen Pengguna</td><td>Pengguna</td><td>Akun login admin, guru, orang tua</td></tr>
</table>

<h3 class="sub">Alur Awal yang Disarankan (Sekali Setup)</h3>
<ol>
    <li class="step"><span class="bold">Buat Kampus</span> — menu <span class="bold">Kampus</span> &rarr; <span class="kbd">New</span>, isi nama &amp; alamat rumah belajar.</li>
    <li class="step"><span class="bold">Buat akun Guru/Tutor</span> — menu <span class="bold">Pengguna</span> &rarr; <span class="kbd">New</span>, pilih peran <span class="bold">Tutor</span>.</li>
    <li class="step"><span class="bold">Buat akun Orang Tua</span> — menu <span class="bold">Pengguna</span> (peran <span class="bold">Orang Tua</span>) atau lewat <span class="bold">Wali/Orang Tua</span>.</li>
    <li class="step"><span class="bold">Tambah Siswa/Santri</span> — menu <span class="bold">Siswa</span> &rarr; <span class="kbd">New</span>, isi nama, kelas, kampus, lalu kaitkan dengan wali.</li>
    <li class="step"><span class="bold">Buat Rombel</span> — menu <span class="bold">Rombel</span> &rarr; <span class="kbd">New</span>, tentukan level &amp; wali kelas, lalu masukkan santri lewat tab <span class="bold">Santri</span>.</li>
    <li class="step"><span class="bold">Isi Mata Pelajaran &amp; Jadwal</span> — agar kegiatan belajar tampil di portal guru &amp; orang tua.</li>
    <li class="step"><span class="bold">Buat Jenis Biaya &amp; Tagihan</span> — untuk penagihan SPP bulanan.</li>
</ol>

<h3 class="sub">Rombel &amp; Peringkat Kelas</h3>
<p>Menu <span class="bold">Rombel</span> mengelompokkan santri per kelas &amp; tahun ajaran. Nama rombel terisi otomatis
dari Level + Paralel + Kode (mis. &ldquo;Awwal Alif 1A&rdquo;) bila dikosongkan.</p>
<ol>
    <li class="step">Klik <span class="kbd">New</span>: pilih kampus, tahun ajaran, <span class="bold">Level Kuttab</span> (Tamhidi, Awwal, Tsaani, Tsaalits, Raabi', Khaamis, Saadis), paralel (Alif/Ba'/Ta'), kode, wali kelas, &amp; pendamping.</li>
    <li class="step">Simpan, lalu buka kembali &rarr; tab <span class="bold">Santri</span> untuk menambah anggota rombel.</li>
    <li class="step">Setelah seluruh nilai rapot terisi, klik <span class="bold">Hitung Peringkat</span> pada baris rombel &rarr; pilih semester &amp; jenis rapot.</li>
</ol>
<div class="tip"><span class="h">Catatan.</span> Peringkat dihitung dari rata-rata nilai rapot santri dalam satu rombel,
lalu tampil di menu Rapot Akademik dan ikut tercetak pada PDF rapot. Jalankan ulang bila ada nilai yang diperbaiki.</div>

<h3 class="sub">Operasi Umum (Berlaku di Semua Menu)</h3>
<table>
    <tr><th style="width:130px">Tindakan</th><th>Cara</th></tr>
    <tr><td>Menambah data</td><td>Klik tombol <span class="kbd">New</span> di kanan atas, isi form, klik <span class="kbd">Create</span>.</td></tr>
    <tr><td>Mengubah data</td><td>Klik baris data atau ikon <span class="bold">Edit</span> (pensil), ubah, klik <span class="kbd">Save</span>.</td></tr>
    <tr><td>Menghapus data</td><td>Klik ikon <span class="bold">Delete</span> (tempat sampah), konfirmasi.</td></tr>
    <tr><td>Mencari / menyaring</td><td>Gunakan kotak <span class="bold">Search</span> atau tombol <span class="bold">Filter</span> di atas tabel.</td></tr>
    <tr><td>Mengurutkan</td><td>Klik judul kolom pada tabel.</td></tr>
</table>

<div class="tip"><span class="h">Tips.</span> Admin bisa melakukan semua yang bisa dilakukan Guru dan Orang Tua, termasuk mencetak rapot PDF (lihat Bagian 5).</div>
</div>

{{-- ============ GURU ============ --}}
<div class="section">
<div class="section-head">3. Panduan untuk Guru / Tutor</div>
<p>Portal guru dibuka di <code>/guru</code>. Setelah login, halaman <span class="bold">Dashboard</span> menampilkan ringkasan
(jumlah jadwal, siswa, dsb). Menu yang tersedia:</p>

<h3 class="sub">3.1 Jadwal</h3>
<ol>
    <li class="step">Buka menu <span class="bold">Jadwal</span> untuk melihat daftar jadwal belajar.</li>
    <li class="step">Klik <span class="kbd">New</span> untuk membuat jadwal: pilih mata pelajaran, kampus, tanggal/waktu, tipe (online / tatap muka), dan siswa peserta.</li>
    <li class="step">Simpan. Jadwal akan otomatis tampil di portal &amp; aplikasi mobile orang tua peserta.</li>
</ol>

<h3 class="sub">3.2 Materi</h3>
<p>Menu <span class="bold">Materi</span> untuk membagikan bahan belajar. Klik <span class="kbd">New</span>, pilih mata pelajaran,
lalu unggah <span class="bold">file</span>, tempel <span class="bold">tautan/video</span>, atau tulis <span class="bold">teks</span>.</p>

<h3 class="sub">3.3 Siswa / Santri</h3>
<p>Menu <span class="bold">Siswa</span> untuk melihat data siswa binaan (nama, kelas, kampus, wali) sebagai rujukan saat menilai.</p>

<h3 class="sub">3.4 Olah Nilai Mapel</h3>
<p>Menu <span class="bold">Olah Nilai Mapel</span> adalah versi digital dari berkas Excel &ldquo;Olah Nilai Mapel&rdquo;:
satu lembar untuk satu <span class="bold">mata pelajaran + rombel + semester</span>. Seluruh perhitungan
(rata-rata sikap, NTH, NUH, NAK, nilai rapot, predikat) dilakukan otomatis.</p>

<p class="bold" style="margin-bottom:3px;">a. Membuat lembar nilai</p>
<ol>
    <li class="step">Buka menu <span class="bold">Olah Nilai Mapel</span> &rarr; <span class="kbd">Lembar Nilai Baru</span>.</li>
    <li class="step">Pilih <span class="bold">Mata Pelajaran</span>, <span class="bold">Rombel / Kelas</span>, dan <span class="bold">Semester</span>. Kolom Pengampu terkunci ke akun Anda, dan <span class="bold">Tahun Ajaran</span> sudah terisi tahun ajaran berjalan.</li>
    <li class="step">Bagian <span class="bold">Tanggal Penilaian</span> (tertutup): isi tanggal tiap pertemuan sikap, tugas harian, dan ulangan harian. Tanggal dipilih sendiri oleh guru, berlaku untuk seluruh santri, dan ikut tercetak pada rekap.</li>
    <li class="step">Klik <span class="kbd">Create</span> — <span class="bold">seluruh santri rombel langsung masuk</span> ke tabel nilai, tanpa perlu memilih santri satu per satu.</li>
</ol>
<p>Bagian <span class="bold">Bobot Penilaian</span> (tertutup) hanya perlu diubah bila format penilaian berbeda dari standar:</p>
<table>
    <tr><th style="width:230px">Komponen</th><th>Bobot Standar</th></tr>
    <tr><td>Nilai Tugas Harian (NTH)</td><td>30%</td></tr>
    <tr><td>Nilai Ulangan Harian (NUH)</td><td>20%</td></tr>
    <tr><td>MID Semester</td><td>20%</td></tr>
    <tr><td>Ujian Semester</td><td>30%</td></tr>
    <tr><td>Porsi Nilai Sikap pada rapot</td><td>55%</td></tr>
    <tr><td>Porsi Nilai Akademik pada rapot</td><td>45%</td></tr>
</table>
<div class="tip"><span class="h">Tips.</span> Bila ada santri baru masuk rombel setelah lembar dibuat, cukup buka lembarnya lalu klik
<span class="kbd">Save changes</span> &mdash; santri baru ikut tertarik otomatis. Bisa juga lewat tombol
<span class="bold">Tarik Santri dari Rombel</span> di atas tabel. Santri yang sudah ada tidak akan terduplikasi, dan tombol
<span class="bold">Tambah Santri</span> hanya menawarkan santri dari rombel lembar ini.</div>

<p class="bold" style="margin-bottom:3px;">b. Mengisi nilai</p>
<p>Pada baris santri klik <span class="bold">Isi Nilai</span>. Form terbagi tiga tab:</p>
<table>
    <tr><th style="width:90px">Tab</th><th>Isian</th></tr>
    <tr><td class="bold">Sikap</td><td>Klik <span class="kbd">Tambah Pertemuan</span> (maks. 8). Ketiga aspek <span class="bold">sudah bernilai 30</span>, jadi cukup turunkan nilai santri yang belum memenuhi. Isi juga sikap saat <span class="bold">Ujian MID</span> &amp; <span class="bold">Ujian Semester</span>.</td></tr>
    <tr><td class="bold">Akademik</td><td><span class="kbd">Tambah Tugas</span> untuk NTH (maks. 10), <span class="kbd">Tambah Ulangan</span> untuk NUH (maks. 5), lalu Nilai MID &amp; Nilai Ujian Semester (0&ndash;100).</td></tr>
    <tr><td class="bold">Rapot</td><td><span class="bold">Ringkasan Perhitungan</span> (berubah otomatis saat mengisi), <span class="bold">Nilai Akhir Akademik (Perbaikan)</span>, dan <span class="bold">Deskripsi Capaian</span> yang akan tercetak di rapot.</td></tr>
</table>
<p>Aspek sikap dan nilainya:</p>
<table>
    <tr><th style="width:150px">Aspek</th><th>Penjelasan</th></tr>
    <tr><td class="bold">Kedisiplinan (D)</td><td>Mengerjakan tugas &amp; kelengkapan alat belajar</td></tr>
    <tr><td class="bold">Ketertiban (T)</td><td>Menjaga adab tanpa diingatkan</td></tr>
    <tr><td class="bold">Keaktifan (A)</td><td>Aktif bertanya &amp; menjawab</td></tr>
    <tr><td class="bold">Kejujuran (J)</td><td><span class="bold">Khusus saat ujian</span> — mengerjakan secara mandiri (menggantikan Keaktifan)</td></tr>
</table>
<p>Tiap aspek dinilai <span class="bold">30</span> (terpenuhi), <span class="bold">25</span> (sebagian terpenuhi),
atau <span class="bold">20</span> (belum terpenuhi).</p>

<p class="bold" style="margin-bottom:3px;">c. Cara nilai dihitung</p>
<table>
    <tr><th style="width:200px">Nilai</th><th>Rumus</th></tr>
    <tr><td>Sikap tiap pertemuan</td><td>D + T + A</td></tr>
    <tr><td>Sikap saat ujian</td><td>D + T + J</td></tr>
    <tr><td>Rata-rata Sikap</td><td>Rata-rata seluruh pertemuan + MID + Semester</td></tr>
    <tr><td>NTH / NUH</td><td>Rata-rata nilai tugas harian / ulangan harian</td></tr>
    <tr><td class="bold">NAK (Nilai Akhir Akademik)</td><td>NTH&middot;30% + NUH&middot;20% + MID&middot;20% + Semester&middot;30%</td></tr>
    <tr><td class="bold">Nilai Rapot</td><td>Rata-rata Sikap&middot;55% + NAK&middot;45%</td></tr>
</table>
<p>Predikat <span class="bold">Nilai Rapot</span>: &ge;93 Istimewa &middot; &ge;88 Sangat Baik &middot; &ge;76 Baik &middot; &ge;70 Cukup &middot; &lt;70 Kurang.<br>
Predikat <span class="bold">NAK</span>: &ge;93 Istimewa &middot; &ge;88 Sangat Baik &middot; &ge;76 Baik &middot; &ge;65 Cukup &middot; &lt;65 Remidi.</p>

<p class="bold" style="margin-bottom:3px;">d. Mencetak &amp; menyalin ke rapot</p>
<table>
    <tr><th style="width:190px">Tombol</th><th>Fungsi</th></tr>
    <tr><td class="bold">Cetak &rarr; Daftar Nilai Sikap</td><td>Sepadan sheet <span class="bold">Sikap</span>: aspek D/T/A tiap pertemuan + ujian (D/T/J)</td></tr>
    <tr><td class="bold">Cetak &rarr; Daftar Nilai Akademik</td><td>Sepadan sheet <span class="bold">Akademik</span>: tugas harian 1&ndash;10, ulangan 1&ndash;5, MID, semester</td></tr>
    <tr><td class="bold">Cetak &rarr; Rekap Nilai</td><td>Sepadan sheet <span class="bold">Rekap</span>: total sikap, rata-rata, NTH, NUH, NAK, keterangan, NAK perbaikan</td></tr>
    <tr><td class="bold">Cetak &rarr; Nilai Rapot</td><td>Sepadan sheet <span class="bold">RAPORT</span>: nilai rapot, keterangan, deskripsi</td></tr>
    <tr><td class="bold">Salin Nilai MID ke Rapot MID</td><td>Menulis <span class="bold">Nilai MID Semester</span> apa adanya (tanpa rumus) ke Rapot MID Semester</td></tr>
    <tr><td class="bold">Salin ke Rapot Semester</td><td>Menulis nilai rapot (hasil rumus) &amp; deskripsi tiap santri ke Rapot Semester</td></tr>
</table>
<div class="tip"><span class="h">Catatan.</span> Tanggal penilaian yang diisi pada lembar ikut tercetak sebagai sub-judul kolom.</div>
<div class="warn"><span class="h">Penting.</span> Nilai tidak berpindah ke rapot dengan sendirinya — klik
<span class="bold">Salin Nilai MID ke Rapot MID</span> (saat MID) atau <span class="bold">Salin ke Rapot Semester</span> (akhir semester). Rapot santri dibuat bila belum ada, dan nilai lama pada
mata pelajaran yang sama akan ditimpa (aman dijalankan ulang setelah perbaikan). Santri yang belum punya nilai dilewati.</div>
<div class="tip"><span class="h">Rapot MID.</span> Baris Qur'an diisi lewat menu <span class="bold">Rapot &rarr; Nilai MID Tahsin Tahfidz</span>:
pilih rombel &amp; semester, isi Kuantitatif (mis. &ldquo;UMMI Jilid 1 Hal 20&rdquo;) dan pilih Kualitatif
(Terlampaui / Tercapai / Belum Tercapai), lalu <span class="kbd">Simpan</span>. Murofaqot Kuttab Tamhidi berisi Calis, Berhitung, Kreatifitas;
kelas 1&ndash;6 berisi Bahasa Indonesia, Matematika, IPA/IPS. NIS, Kuttab, dan wali kelas penanda tangan diambil dari data rombel
(Tamhidi &amp; kelas 1: dua wali kelas; kelas 2&ndash;6: satu wali kelas).</div>

<h3 class="sub">3.5 Rapot &amp; Penilaian</h3>
<p>Guru mengisi tiga jenis rapot:</p>
<table>
    <tr><th style="width:130px">Jenis</th><th>Menu</th><th>Isi</th></tr>
    <tr><td class="bold">Rapot Akademik</td><td>Rapot</td><td>Nilai per mata pelajaran + catatan wali kelas</td></tr>
    <tr><td class="bold">Tahsin</td><td>Laporan Tahsin</td><td>Penilaian bacaan/tahsin Al-Qur'an</td></tr>
    <tr><td class="bold">Tahfidz</td><td>Laporan Tahfidz</td><td>Capaian hafalan + form juziyah</td></tr>
</table>
<ol>
    <li class="step">Buka menu rapot yang sesuai &rarr; <span class="kbd">New</span>.</li>
    <li class="step">Pilih <span class="bold">Siswa</span>, <span class="bold">Semester</span>, dan <span class="bold">Tahun Pelajaran</span>.</li>
    <li class="step">Isi nilai lewat bagian <span class="bold">detail</span> (relation manager) di bawah form, lalu simpan.</li>
    <li class="step">Setelah lengkap, cetak PDF lewat tombol cetak (lihat Bagian 5).</li>
</ol>
<div class="tip"><span class="h">Catatan.</span> Guru hanya melihat &amp; menilai siswa yang menjadi tanggung jawabnya; data terfilter otomatis sesuai peran.</div>
</div>

{{-- ============ ORANG TUA (WEB) ============ --}}
<div class="section">
<div class="section-head">4. Panduan untuk Orang Tua (Portal Web)</div>
<p>Portal orang tua dibuka di <code>/ortu</code>. Dashboard menampilkan ringkasan anak dan status tagihan SPP.</p>

<h3 class="sub">4.1 Jadwal Anak</h3>
<p>Menu <span class="bold">Jadwal</span> menampilkan jadwal belajar anak-anak Anda (mata pelajaran, waktu, tutor, kampus).</p>

<h3 class="sub">4.2 Tagihan SPP</h3>
<ol>
    <li class="step">Buka menu <span class="bold">Tagihan</span> untuk melihat daftar SPP tiap anak beserta status <span class="bold">Lunas / Belum</span>.</li>
    <li class="step">Klik satu tagihan untuk melihat rincian bulan, jumlah, dan riwayat pembayaran.</li>
</ol>

<h3 class="sub">4.3 Rapot Anak</h3>
<p>Menu <span class="bold">Rapot</span>, <span class="bold">Tahsin</span>, dan <span class="bold">Tahfidz</span> menampilkan hasil belajar anak.
Buka salah satu, lalu gunakan tombol cetak untuk mengunduh <span class="bold">PDF</span> (lihat Bagian 5).</p>

<div class="tip"><span class="h">Tips.</span> Orang tua hanya melihat data anak sendiri. Untuk memantau lebih praktis, gunakan aplikasi mobile (Bagian 6).</div>
</div>

{{-- ============ CETAK RAPOT PDF ============ --}}
<div class="section">
<div class="section-head">5. Mencetak Rapot (PDF)</div>
<p>Rapot dapat diunduh sebagai berkas PDF siap cetak. Tersedia untuk Admin, Guru, dan Orang Tua (sesuai hak akses masing-masing).</p>
<table>
    <tr><th style="width:170px">Jenis Rapot</th><th>Keterangan</th></tr>
    <tr><td class="bold">Rapot Akademik (Leger)</td><td>Nilai semester per mata pelajaran, rata-rata, catatan.</td></tr>
    <tr><td class="bold">Rapot MID Semester</td><td>Laporan nilai tengah semester (termasuk ringkasan Qur'an bila ada).</td></tr>
    <tr><td class="bold">Rapot Tahsin</td><td>Penilaian bacaan Al-Qur'an.</td></tr>
    <tr><td class="bold">Rapot Tahfidz &amp; Juziyah</td><td>Capaian hafalan &amp; form juz.</td></tr>
    <tr><td class="bold">Daftar Nilai Sikap</td><td>Nilai aspek sikap per pertemuan satu kelas (khusus Admin &amp; Guru).</td></tr>
    <tr><td class="bold">Daftar Nilai Akademik</td><td>Nilai tugas, ulangan, MID, &amp; semester satu kelas (khusus Admin &amp; Guru).</td></tr>
    <tr><td class="bold">Rekap Olah Nilai</td><td>Rekap seluruh komponen nilai satu kelas (khusus Admin &amp; Guru).</td></tr>
    <tr><td class="bold">Nilai Rapot per Mapel</td><td>Daftar nilai rapot satu kelas + keterangan &amp; deskripsi (khusus Admin &amp; Guru).</td></tr>
</table>
<ol>
    <li class="step">Buka data rapot yang diinginkan (menu Rapot/Tahsin/Tahfidz).</li>
    <li class="step">Klik tombol <span class="bold">Cetak PDF</span> pada halaman rapot.</li>
    <li class="step">PDF terbuka di tab baru — simpan atau cetak lewat menu browser (<span class="kbd">Ctrl</span>+<span class="kbd">P</span>).</li>
</ol>
<div class="warn"><span class="h">Jika PDF tidak bisa dibuka.</span> Pastikan Anda sudah login dan rapot tersebut memang milik/anak Anda — akses PDF dilindungi sesuai peran.</div>
</div>

{{-- ============ MOBILE ============ --}}
<div class="section">
<div class="section-head">6. Aplikasi Mobile (Orang Tua)</div>
<p>Aplikasi mobile khusus orang tua untuk memantau anak dari HP.</p>

<h3 class="sub">Masuk</h3>
<ol>
    <li class="step">Buka aplikasi, di layar <span class="bold">Login</span> masukkan email &amp; password orang tua yang sama dengan portal web.</li>
    <li class="step">Setelah masuk, layar <span class="bold">Dashboard</span> menampilkan daftar anak dan jadwal belajar <span class="bold">hari ini</span>.</li>
</ol>

<h3 class="sub">Fitur</h3>
<table>
    <tr><th style="width:150px">Fitur</th><th>Fungsi</th></tr>
    <tr><td class="bold">Dashboard</td><td>Daftar anak + jadwal hari ini</td></tr>
    <tr><td class="bold">Detail Anak</td><td>Jadwal, SPP, rapot, dan riwayat absensi anak</td></tr>
    <tr><td class="bold">SPP</td><td>Riwayat pembayaran &amp; jumlah tunggakan</td></tr>
    <tr><td class="bold">Rapot</td><td>Nilai &amp; hasil belajar anak</td></tr>
</table>

<div class="tip"><span class="h">Tips.</span> Tarik layar ke bawah (<span class="bold">pull-to-refresh</span>) untuk memuat data terbaru, misalnya saat jadwal baru saja ditambahkan admin/guru.</div>
</div>

{{-- ============ FAQ ============ --}}
<div class="section">
<div class="section-head">7. Pertanyaan Umum (FAQ)</div>
<table>
    <tr><th style="width:230px">Pertanyaan / Masalah</th><th>Jawaban / Solusi</th></tr>
    <tr><td>Tidak bisa login padahal password benar</td><td>Pastikan membuka portal yang sesuai peran (mis. orang tua di <code>/ortu</code>, bukan <code>/admin</code>). Minta admin memeriksa akun Anda.</td></tr>
    <tr><td>Jadwal anak tidak muncul</td><td>Jadwal dibuat oleh admin/guru. Pastikan anak terdaftar sebagai peserta jadwal, lalu segarkan halaman.</td></tr>
    <tr><td>Ingin ganti password</td><td>Klik nama/akun di pojok kanan atas &rarr; menu profil, lalu ubah password.</td></tr>
    <tr><td>Lupa password</td><td>Hubungi admin untuk mereset password akun Anda.</td></tr>
    <tr><td>Nilai di Olah Nilai Mapel belum muncul di rapot</td><td>Nilai tidak berpindah otomatis. Buka lembar nilainya, klik <span class="bold">Salin Nilai MID ke Rapot MID</span> atau <span class="bold">Salin ke Rapot Semester</span>.</td></tr>
    <tr><td>Nilai rapot di lembar Olah Nilai kosong (&mdash;)</td><td>Belum ada satu pun komponen nilai (sikap/tugas/ulangan/MID/semester) yang terisi untuk santri itu.</td></tr>
    <tr><td>Peringkat kelas masih kosong</td><td>Jalankan <span class="bold">Hitung Peringkat</span> dari menu Rombel setelah semua nilai terisi, dan pastikan santri sudah masuk rombel.</td></tr>
    <tr><td>Status SPP belum berubah setelah bayar</td><td>Pembayaran dicatat oleh admin. Setelah dikonfirmasi, status akan berubah menjadi Lunas.</td></tr>
    <tr><td>Aplikasi mobile "Network Error"</td><td>Pastikan HP terhubung internet dan alamat server benar. Jika memakai server lokal, HP &amp; komputer harus satu jaringan WiFi.</td></tr>
</table>

<div class="tip">
    <span class="h">Butuh bantuan lebih lanjut?</span> Hubungi admin sistem homeschooling Anda.
    Panduan ini juga tersedia dalam bentuk teks di berkas <code>PETUNJUK-PENGGUNAAN.md</code>, sedangkan
    panduan teknis pemasangan &amp; menjalankan aplikasi ada di berkas <code>PANDUAN.md</code>.
</div>

<p class="center muted" style="margin-top:26px;">&mdash; Selamat menggunakan aplikasi Homeschooling &mdash;</p>
</div>

</body>
</html>
