@php
    /** @var \App\Models\ReportCard $report */
    $student = $report->student;
    $rombel = $report->resolvedRombel();

    // Nama rombel mengikuti level Kuttab tanpa paralel atau kode.
    $kuttabDisplay = $rombel?->name ?? ($report->kuttabLabel() ?? '-');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 18mm 18mm; }
        * { font-family: DejaVu Serif, Georgia, serif; }
        body { font-size: 11px; color: #000; margin: 0; line-height: 1.4; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .underline { text-decoration: underline; }

        .kop { text-align: center; margin-bottom: 14px; }
        .kop .title { font-size: 13px; font-weight: bold; letter-spacing: .3px; }
        .kop .sub { font-size: 13px; font-weight: bold; margin-top: 2px; }
        .kop .period { font-size: 11px; margin-top: 2px; }

        table.ident { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 11px; }
        table.ident td { padding: 1.5px 4px; vertical-align: top; }
        table.ident td.label { width: 100px; }
        table.ident td.colon { width: 12px; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="title">DESKRIPSI HASIL BELAJAR SANTRI</div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
        <div class="period">SEMESTER {{ strtoupper($report->semester_label) }}</div>
        <div class="period">TAHUN AJARAN {{ $report->academic_year }}</div>
    </div>

    <table class="ident">
        <tr>
            <td class="label">Nama</td><td class="colon">:</td>
            <td>{{ $student->name }}</td>
        </tr>
        <tr>
            <td class="label">NIS</td><td class="colon">:</td>
            <td>{{ $student->nis ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Kuttab</td><td class="colon">:</td>
            <td>{{ $kuttabDisplay }}</td>
        </tr>
    </table>

    @include('raport.partials._deskripsi-section')
</body>
</html>
