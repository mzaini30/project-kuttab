@php
    use App\Support\AcademicPredikat;

    /** @var \App\Models\ReportCard $report */
    $student = $report->student;
    $midRows = $report->midRows();
    $fmt = fn ($n) => number_format((float) $n, 2, ',', '.');

    // Jumlah/rata-rata dari baris nilai yang tampil (tidak ikut nilai
    // Tahsin/Tahfidz yang tidak tercetak di rapor angka).
    $midScores = collect($midRows)->flatten(1)
        ->map(fn (array $row) => $row['grade']?->score)
        ->filter(fn ($s) => $s !== null)
        ->values();
    $midTotal = $midScores->isNotEmpty() ? round((float) $midScores->sum(), 2) : null;
    $midAvg = $midScores->isNotEmpty() ? round((float) $midScores->avg(), 2) : null;

    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = $tanggal ?? now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 12mm 18mm; }
        /* Halaman deskripsi akademik harus memuat tanda tangan di halaman 2. */
        table.deskripsi { width: 100%; border-collapse: collapse; }
        table.deskripsi th, table.deskripsi td { padding: 1px 6px; overflow-wrap: break-word; }
        table.deskripsi td.cat { width: 18%; text-align: center; vertical-align: middle; }
        table.deskripsi td.cat-first { border-bottom: 0; }
        table.deskripsi td.cat-middle { border-top: 0; border-bottom: 0; }
        table.deskripsi td.cat-last { border-top: 0; }
        table.deskripsi span.cat-hidden { color: transparent; }
        table.deskripsi td.mapel { width: 24%; text-align: center; }
        table.deskripsi td.uraian { width: auto; }
        table.deskripsi thead, table.deskripsi tbody { page-break-inside: auto !important; }
        table.deskripsi tr, table.deskripsi tbody tr { page-break-inside: auto !important; }
        table.saran td { padding-top: 2px; padding-bottom: 2px; overflow-wrap: break-word; }
        table.saran td.saran-body { height: 24px; }
        .ttd-wrap { margin-top: 4px; }
        .sig-space { height: 26px; }

        * { font-family: DejaVu Serif, NotoSansArabic, serif; }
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
        table.nilai tr.sum td { font-weight: bold; }
        table.nilai tr.sum td.label-cell { text-align: right; }

        .legend-title { margin-top: 20px; font-weight: bold; text-align: center; }
        table.legend { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.legend th, table.legend td { border: 1px solid #000; padding: 3px 8px; text-align: center; }
        table.legend th { background: #f2f2f2; }
    </style>
</head>
<body>
    <div class="kop">
        @if (is_file(public_path('logo.png')))
            <img class="logo" src="{{ public_path('logo.png') }}" alt="Logo">
        @endif
        <div class="title">LAPORAN HASIL BELAJAR SANTRI</div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
        <div class="period">SEMESTER {{ strtoupper($report->semester_label) }}</div>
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

            <tr class="sum">
                <td colspan="2" class="label-cell" style="text-align: right;">Jumlah Nilai</td>
                <td class="kuant">{{ $midTotal !== null ? $fmt($midTotal) : '-' }}</td>
                <td></td>
            </tr>
            <tr class="sum">
                <td colspan="2" class="label-cell" style="text-align: right;">Rata - rata Nilai</td>
                <td class="kuant">{{ $midAvg !== null ? $fmt($midAvg) : '-' }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <div class="legend-title">Keterangan Interval Nilai<br>Kualitatif</div>
    <table class="legend">
        <tr>
            <th style="width: 30%;">Kuantitatif</th>
            <th>Kualitatif</th>
        </tr>
        @foreach (AcademicPredikat::legend() as $range => $label)
            <tr>
                <td>{{ $range }}</td>
                <td>{{ $label }}</td>
            </tr>
        @endforeach
    </table>

    {{-- Bagian deskripsi: kop, identitas, deskripsi mapel, ketidakhadiran,
         saran, tanda tangan. Sama persis dengan berkas cetak deskripsi. --}}
    <div style="page-break-before: always; height: 0;"></div>
    <div class="kop">
        <div class="title">DESKRIPSI HASIL BELAJAR SANTRI</div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
        <div class="period">SEMESTER {{ strtoupper($report->semester_label) }}</div>
        <div class="year">TAHUN AJARAN {{ $report->academic_year }}</div>
    </div>
    <table class="ident">
        <tr><td class="label">Nama</td><td class="colon">:</td><td>{{ $student->name }}</td></tr>
        <tr><td class="label">NIS</td><td class="colon">:</td><td>{{ $student->nis ?? '-' }}</td></tr>
        <tr><td class="label">Kuttab</td><td class="colon">:</td><td>{{ $report->kuttabLabel() ?? '-' }}</td></tr>
    </table>
    @include('raport.partials._deskripsi-section')
</body>
</html>
