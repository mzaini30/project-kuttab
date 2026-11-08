<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Nomor WhatsApp Admin PPDB
    |--------------------------------------------------------------------------
    |
    | Ditampilkan di halaman kode akses pendaftaran santri baru, sebagai
    | arahan bagi calon santri yang belum punya kode akses.
    |
    */
    'admin_whatsapp' => env('PPDB_ADMIN_WHATSAPP', '6285111324896'),
    'admin_whatsapp_display' => env('PPDB_ADMIN_WHATSAPP_DISPLAY', '+62 851-1132-4896'),

    /*
    |--------------------------------------------------------------------------
    | Informasi PSB (sesuai Formulir PSB cetak)
    |--------------------------------------------------------------------------
    |
    | Ditampilkan di halaman pendaftaran. Perbarui setiap tahun pelajaran
    | mengikuti formulir cetak terbaru (docs/Formulir PSB 2027-2028.pdf).
    |
    */
    'academic_year' => env('PPDB_ACADEMIC_YEAR', '2027/2028'),

    'school' => [
        'name' => 'Kuttab Baitul Izzah',
        'campuses' => [
            'Kampus I Jalan Kahoi 6 No. 90 Rt. 28 Samarinda',
            'Kampus II Jalan Monas No. 21 Samarinda',
        ],
        'region' => 'Kalimantan Timur',
    ],

    'requirements' => [
        'Beragama Islam',
        'Membayar uang pendaftaran Rp 100.000,-',
        'Mengisi formulir pendaftaran',
        'Usia 5 s.d. 7 tahun',
        'Pas foto 3x4 — 2 lembar',
        'Fotokopi akte kelahiran — 3 lembar',
        'Fotokopi kartu keluarga — 3 lembar',
        'Fotokopi KTP orang tua (masing-masing) — 3 lembar',
    ],

    // Pembiayaan siswa baru per gelombang.
    'waves' => [
        'Gelombang 1 (Nov–Jan)',
        'Gelombang 2 (Feb–Apr)',
    ],
    'fees' => [
        ['item' => 'Seragam Sekolah (3 pasang)', 'amounts' => [775000, 775000], 'note' => '-'],
        ['item' => 'Kegiatan Tahunan', 'amounts' => [1100000, 1100000], 'note' => 'Per tahun'],
        ['item' => 'Infaq Pendidikan (SPP Juli 2026)', 'amounts' => [375000, 375000], 'note' => 'Per bulan'],
        ['item' => 'Infaq Sarana dan Prasarana', 'amounts' => [5000000, 5000000], 'note' => 'Boleh dicicil s/d November 2027'],
    ],
    'fee_total_note' => 'Wajib dibayar',
    'discounts' => [1000000, 500000],

    'schedule_title' => 'Alur Penerimaan Santri Baru Tahun Pendidikan 2026-2027',
    // Diurutkan menurut tanggal agar mudah dibaca sebagai linimasa.
    'schedule' => [
        ['activity' => 'Pembukaan PSB', 'date' => '23 November 2026'],
        ['activity' => 'Tes Identifikasi, Wawancara, MOU, TaTib 1', 'date' => '30 Januari 2027'],
        ['activity' => 'Stadium General', 'date' => '21 Maret 2027'],
        ['activity' => 'Tes Identifikasi, Wawancara, MOU, TaTib 2', 'date' => '24 April 2027'],
        ['activity' => 'Tes Identifikasi, Wawancara, MOU, TaTib 3', 'date' => '12 Juni 2027'],
        ['activity' => 'Penutupan PSB', 'date' => '18 Juni 2027'],
    ],
    'contact' => 'Kuttab Baitul Izzah Official — +62 851-1132-4896',

    'income_options' => [
        '< 1.000.000' => '< Rp 1.000.000',
        '1.000.000 - 3.000.000' => 'Rp 1.000.000 s.d. 3.000.000',
        '3.000.000 - 5.000.000' => 'Rp 3.000.000 s.d. 5.000.000',
        '> 5.000.000' => '> Rp 5.000.000',
    ],
    'education_options' => ['Tidak sekolah', 'SD', 'SMP', 'SMA/SMK', 'D1/D2/D3', 'S1/D4', 'S2', 'S3'],
    'blood_types' => ['A', 'B', 'AB', 'O'],
];
