@php
    /** @var \App\Models\ReportCard $report */
    /** @var \App\Models\TahsinReport|null $tahsin */
    /** @var \App\Models\TahfidzReport|null $tahfidz */
    $student = $report->student;
    // Susunan baris tetap sesuai format rapot MID; nilai = Nilai MID apa adanya.
    $midRows = $report->midRows();
    $fmt = fn ($n) => number_format((float) $n, 2, ',', '.');

    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;

    // Penandatangan sesuai rombel: kelas 0 & 1 dua wali kelas, kelas 2–6 satu.
    $walis = $report->midSignatories();

    // Qur'an: utamakan isian menu "Nilai MID Tahsin Tahfidz"; bila kosong,
    // nilai mapel Tahsin/Tahfidz, lalu ringkasan rapot Qur'an.
    $tahsinGrade = $report->gradeForSubjectName('Tahsin');
    $tahfidzGrade = $report->gradeForSubjectName('Tahfidz');
    $quranRows = [
        [
            'label' => 'Tahsin',
            'kuant' => $report->tahsin_kuantitatif
                ?? ($tahsinGrade && $tahsinGrade->score !== null ? $fmt($tahsinGrade->score) : ($tahsin?->level ?? '-')),
            'kual' => $report->tahsin_kualitatif
                ?? ($tahsinGrade && $tahsinGrade->predikat ? $tahsinGrade->predikat : ($tahsin ? 'Tercapai' : '-')),
        ],
        [
            'label' => 'Tahfidz',
            'kuant' => $report->tahfidz_kuantitatif
                ?? ($tahfidzGrade && $tahfidzGrade->score !== null ? $fmt($tahfidzGrade->score) : ($tahfidz?->details->last()?->surah ?? $tahfidz?->achievement ?? '-')),
            'kual' => $report->tahfidz_kualitatif
                ?? ($tahfidzGrade && $tahfidzGrade->predikat ? $tahfidzGrade->predikat : ($tahfidz?->status_label ?? '-')),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 16mm 18mm; }
        * { font-family: DejaVu Serif, serif; }
        body { font-size: 11px; color: #000; margin: 0; }

        .kop { position: relative; text-align: center; margin-bottom: 18px; }
        .kop img.logo { position: absolute; left: 0; top: 0; height: 62px; }
        .kop div { font-family: DejaVu Sans, sans-serif; line-height: 1.35; }
        .kop .title { font-size: 15px; font-weight: bold; }
        .kop .sub { font-size: 16px; font-weight: bold; letter-spacing: 1px; }
        .kop .period { font-size: 13px; }
        .kop .year { font-size: 12px; }

        table.ident { border-collapse: collapse; margin-bottom: 16px; }
        table.ident td { padding: 1px 4px 1px 0; vertical-align: top; }
        table.ident td.label { width: 110px; }
        table.ident td.colon { width: 14px; }

        table.nilai { width: 100%; border-collapse: collapse; }
        table.nilai th, table.nilai td { border: 1px solid #000; padding: 0 6px; text-align: center; vertical-align: middle; }
        table.nilai th { background: #f2f2f2; font-weight: bold; height: 22px; }
        table.nilai td { height: 34px; }
        table.nilai td.cat { width: 20%; }
        table.nilai td.kuant, table.nilai th.kuant { width: 26%; }
        table.nilai td.kual, table.nilai th.kual { width: 15%; }

        .catatan { border: 1px solid #000; margin-top: 22px; }
        .catatan .h { background: #92d050; border-bottom: 1px solid #000; text-align: center; padding: 2px 0; }
        .catatan .isi { min-height: 110px; height: 110px; padding: 4px 6px; text-align: justify; }

        .tempat { text-align: center; margin-top: 20px; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        .ttd { width: 100%; margin-top: 8px; border-collapse: collapse; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ttd .name { text-decoration: underline; margin-top: 50px; }
    </style>
</head>
<body>
    <div class="kop">
        @if (is_file(public_path('logo.png')))
            {{-- Lebar dibiarkan mengikuti rasio agar logo tidak gepeng. --}}
            <img class="logo" src="{{ public_path('logo.png') }}" alt="Logo">
        @endif
        <div class="title">LAPORAN HASIL BELAJAR SANTRI</div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
        <div class="period">MID SEMESTER {{ strtoupper($report->semester_label) }}</div>
        <div class="year">TAHUN AJARAN {{ $report->academic_year }}</div>
    </div>

    <table class="ident">
        <tr><td class="label">Nama</td><td class="colon">:</td><td>{{ $student->name }}</td></tr>
        <tr><td class="label">NIS</td><td class="colon">:</td><td>{{ $student->nis ?? '-' }}</td></tr>
        <tr><td class="label">Kuttab</td><td class="colon">:</td><td>{{ $report->kuttabLabel() ?? '-' }}</td></tr>
    </table>

    <table class="nilai">
        <thead>
            <tr>
                <th colspan="2" rowspan="2">Mata Pelajaran</th>
                <th colspan="2">Nilai</th>
            </tr>
            <tr>
                <th class="kuant">Kuantitatif</th>
                <th class="kual">Kualitatif</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($midRows as $category => $rows)
                @foreach ($rows as $i => $row)
                    <tr>
                        @if ($i === 0)
                            <td class="cat" rowspan="{{ count($rows) }}">{{ $category }}</td>
                        @endif
                        <td>{{ $row['label'] }}</td>
                        <td class="kuant">{{ $row['grade'] && $row['grade']->score !== null ? $fmt($row['grade']->score) : '-' }}</td>
                        <td class="kual">{{ $row['grade']?->predikat ?? '-' }}</td>
                    </tr>
                @endforeach
            @endforeach

            @foreach ($quranRows as $i => $row)
                <tr>
                    @if ($i === 0)
                        <td class="cat" rowspan="{{ count($quranRows) }}">Qur'an</td>
                    @endif
                    <td>{{ $row['label'] }}</td>
                    <td class="kuant">{{ $row['kuant'] }}</td>
                    <td class="kual">{{ $row['kual'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="catatan">
        <div class="h">CATATAN YANG PERLU DIPERHATIKAN</div>
        <div class="isi">{{ $report->homeroom_note }}</div>
    </div>

    <div class="tempat">Samarinda, {{ $tanggal }}</div>
    <table class="ttd">
        <tr>
            @if (count($walis) > 1)
                <td>Wali Kelas I</td>
                <td>Wali Kelas II</td>
            @else
                <td></td>
                <td>Wali Kelas</td>
            @endif
        </tr>
        <tr>
            @if (count($walis) === 1)
                <td></td>
            @endif
            @foreach ($walis as $wali)
                <td>
                    <div class="name">{{ $wali?->name ?? '(...........................)' }}</div>
                </td>
            @endforeach
        </tr>
    </table>
</body>
</html>
