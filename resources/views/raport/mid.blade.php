@php
    use App\Models\Subject;
    use App\Support\AcademicPredikat;

    /** @var \App\Models\ReportCard $report */
    /** @var \App\Models\TahsinReport|null $tahsin */
    /** @var \App\Models\TahfidzReport|null $tahfidz */
    $student = $report->student;
    $byCategory = $report->gradesByCategory();
    $fmt = fn ($n) => number_format((float) $n, 2, ',', '.');

    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;

    // Wali Kelas I = wali kelas rapot (atau rombel); Wali Kelas II = pendamping rombel.
    $waliSatu = $report->homeroomTeacher ?? $report->rombel?->homeroomTeacher;
    $waliDua = $report->rombel?->assistantTeacher;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 16mm 18mm; }
        * { font-family: DejaVu Serif, serif; }
        body { font-size: 11px; color: #000; margin: 0; }

        .kop { text-align: center; margin-bottom: 18px; }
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
        table.nilai td.cat { width: 22%; }
        table.nilai td.kuant, table.nilai th.kuant { width: 20%; }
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
        <div class="title">LAPORAN HASIL BELAJAR SANTRI</div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
        <div class="period">MID SEMESTER {{ strtoupper($report->semester_label) }}</div>
        <div class="year">TAHUN AJARAN {{ $report->academic_year }}</div>
    </div>

    <table class="ident">
        <tr><td class="label">Nama</td><td class="colon">:</td><td>{{ $student->name }}</td></tr>
        <tr><td class="label">NIS</td><td class="colon">:</td><td>{{ $student->nis ?? '-' }}</td></tr>
        <tr><td class="label">Kuttab</td><td class="colon">:</td><td>{{ $report->kuttab ?? $student->kuttab ?? '-' }}</td></tr>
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
            @foreach ($byCategory as $category => $grades)
                @php $catLabel = Subject::CATEGORIES[$category] ?? 'Lainnya'; @endphp
                @foreach ($grades->values() as $i => $grade)
                    <tr>
                        @if ($i === 0)
                            <td class="cat" rowspan="{{ $grades->count() }}">{{ $catLabel }}</td>
                        @endif
                        <td>{{ $grade->subject?->name ?? '-' }}</td>
                        <td class="kuant">{{ $fmt($grade->score) }}</td>
                        <td class="kual">{{ $grade->predikat }}</td>
                    </tr>
                @endforeach
            @endforeach

            @if ($tahsin || $tahfidz)
                @php $quranRows = ($tahsin ? 1 : 0) + ($tahfidz ? 1 : 0); @endphp
                @if ($tahsin)
                    <tr>
                        <td class="cat" rowspan="{{ $quranRows }}">Qur'an</td>
                        <td>Tahsin</td>
                        <td class="kuant">{{ $tahsin->level ?? '-' }}</td>
                        <td class="kual">Tercapai</td>
                    </tr>
                @endif
                @if ($tahfidz)
                    <tr>
                        @unless ($tahsin)
                            <td class="cat">Qur'an</td>
                        @endunless
                        <td>Tahfidz</td>
                        <td class="kuant">{{ $tahfidz->details->last()?->surah ?? $tahfidz->achievement ?? '-' }}</td>
                        <td class="kual">{{ $tahfidz->status_label ?? '-' }}</td>
                    </tr>
                @endif
            @endif
        </tbody>
    </table>

    <div class="catatan">
        <div class="h">CATATAN YANG PERLU DIPERHATIKAN</div>
        <div class="isi">{{ $report->homeroom_note }}</div>
    </div>

    <div class="tempat">Samarinda, {{ $tanggal }}</div>
    <table class="ttd">
        <tr>
            <td>Wali Kelas I</td>
            <td>Wali Kelas II</td>
        </tr>
        <tr>
            @foreach ([$waliSatu, $waliDua] as $wali)
                <td>
                    <div class="name">{{ $wali?->name ?? '(...........................)' }}</div>
                    <div>NITP. {{ $wali?->nip ?? '..................' }}</div>
                </td>
            @endforeach
        </tr>
    </table>
</body>
</html>
