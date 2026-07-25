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
    .cover img { height: 90px; width: 90px; object-fit: cover; border-radius: 8px; margin-bottom: 18px; }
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
    @if (is_file(public_path('logo.jpg')))
        <img src="{{ public_path('logo.jpg') }}" alt="Logo">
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
    <tr><td class="bold">Guru / Tutor</td><td><code>/guru</code></td><td>Jadwal, Materi, Siswa, Rapot, Tahsin, Tahfidz</td></tr>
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
    <tr><td class="bold">Data Master</td><td>Kampus / Rumah Belajar<br>Siswa / Santri</td><td>Lokasi belajar &amp; data siswa</td></tr>
    <tr><td class="bold">Akademik</td><td>Mata Pelajaran, Materi,<br>Jadwal, Rapot</td><td>Kegiatan belajar &amp; penilaian</td></tr>
    <tr><td class="bold">Keuangan</td><td>Jenis Biaya, Tagihan (SPP)</td><td>Tagihan &amp; status pembayaran</td></tr>
    <tr><td class="bold">Sarpras</td><td>Sarana &amp; Prasarana</td><td>Inventaris per kampus</td></tr>
    <tr><td class="bold">Pengguna</td><td>Wali / Orang Tua, Pengguna</td><td>Akun &amp; data wali</td></tr>
</table>

<h3 class="sub">Alur Awal yang Disarankan (Sekali Setup)</h3>
<ol>
    <li class="step"><span class="bold">Buat Kampus</span> — menu <span class="bold">Kampus</span> &rarr; <span class="kbd">New</span>, isi nama &amp; alamat rumah belajar.</li>
    <li class="step"><span class="bold">Buat akun Guru/Tutor</span> — menu <span class="bold">Pengguna</span> &rarr; <span class="kbd">New</span>, pilih peran <span class="bold">Tutor</span>.</li>
    <li class="step"><span class="bold">Buat akun Orang Tua</span> — menu <span class="bold">Pengguna</span> (peran <span class="bold">Orang Tua</span>) atau lewat <span class="bold">Wali/Orang Tua</span>.</li>
    <li class="step"><span class="bold">Tambah Siswa/Santri</span> — menu <span class="bold">Siswa</span> &rarr; <span class="kbd">New</span>, isi nama, kelas, kampus, lalu kaitkan dengan wali.</li>
    <li class="step"><span class="bold">Isi Mata Pelajaran &amp; Jadwal</span> — agar kegiatan belajar tampil di portal guru &amp; orang tua.</li>
    <li class="step"><span class="bold">Buat Jenis Biaya &amp; Tagihan</span> — untuk penagihan SPP bulanan.</li>
</ol>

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

<h3 class="sub">3.4 Rapot &amp; Penilaian</h3>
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
    <tr><td>Status SPP belum berubah setelah bayar</td><td>Pembayaran dicatat oleh admin. Setelah dikonfirmasi, status akan berubah menjadi Lunas.</td></tr>
    <tr><td>Aplikasi mobile "Network Error"</td><td>Pastikan HP terhubung internet dan alamat server benar. Jika memakai server lokal, HP &amp; komputer harus satu jaringan WiFi.</td></tr>
</table>

<div class="tip">
    <span class="h">Butuh bantuan lebih lanjut?</span> Hubungi admin sistem homeschooling Anda.
    Panduan teknis pemasangan &amp; menjalankan aplikasi tersedia terpisah di berkas <code>PANDUAN.md</code>.
</div>

<p class="center muted" style="margin-top:26px;">&mdash; Selamat menggunakan aplikasi Homeschooling &mdash;</p>
</div>

</body>
</html>
