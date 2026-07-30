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
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 22mm 18mm; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #111; margin: 0; }
        .center { text-align: center; }
        .bold { font-weight: bold; }

        .kop { text-align: center; margin-bottom: 6px; }
        .kop .title { font-size: 14px; font-weight: bold; letter-spacing: .5px; }
        .kop .sub { font-size: 12px; font-weight: bold; }
        .kop .period { font-size: 11px; margin-top: 2px; }
        hr.rule { border: none; border-top: 2px solid #111; margin: 6px 0 10px; }

        table.ident { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 11px; }
        table.ident td { padding: 1px 4px; vertical-align: top; }
        table.ident td.label { width: 90px; }
        table.ident td.colon { width: 10px; }

        table.nilai { width: 100%; border-collapse: collapse; }
        table.nilai th, table.nilai td { border: 1px solid #333; padding: 4px 6px; }
        table.nilai th { background: #f0f0f0; text-align: center; font-size: 11px; }
        table.nilai td.cat { vertical-align: middle; text-align: center; font-weight: bold; background: #fafafa; width: 90px; }
        table.nilai td.no { text-align: center; width: 26px; }
        table.nilai td.kuant { text-align: center; width: 120px; }
        table.nilai td.kual { text-align: center; width: 110px; }
        table.nilai td.quran { background: #fbfaf5; }

        .box { border: 1px solid #333; padding: 6px 8px; margin-top: 12px; }
        .box .h { font-weight: bold; margin-bottom: 3px; text-align: center; }

        .ttd { width: 100%; margin-top: 26px; border-collapse: collapse; }
        .ttd td { text-align: center; vertical-align: top; font-size: 11px; }
        .ttd .name { font-weight: bold; text-decoration: underline; margin-top: 48px; }
        .ttd .nip { font-size: 10px; }
    </style>
</head>
<body>
    <div class="kop">
        @if (is_file(public_path('logo.jpg')))
            <img src="{{ public_path('logo.jpg') }}" alt="Logo" style="height: 52px; width: 52px; object-fit: cover; margin-bottom: 4px;">
        @endif
        <div class="title">LAPORAN HASIL BELAJAR SANTRI</div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
        <div class="period">
            MID SEMESTER {{ strtoupper($report->semester_label) }} &mdash; TAHUN AJARAN {{ $report->academic_year }}
        </div>
    </div>
    <hr class="rule">

    <table class="ident">
        <tr><td class="label">Nama</td><td class="colon">:</td><td class="bold">{{ $student->name }}</td></tr>
        <tr><td class="label">NIS</td><td class="colon">:</td><td>{{ $student->nis ?? '-' }}</td></tr>
        <tr><td class="label">Kuttab</td><td class="colon">:</td><td>{{ $report->kuttab ?? $student->kuttab ?? '-' }}</td></tr>
    </table>

    <table class="nilai">
        <thead>
            <tr>
                <th colspan="3">Mata Pelajaran</th>
                <th>Kuantitatif</th>
                <th>Kualitatif</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach ($byCategory as $category => $grades)
                @php $catLabel = Subject::CATEGORIES[$category] ?? 'Lainnya'; @endphp
                @foreach ($grades as $i => $grade)
                    <tr>
                        @if ($i === 0)
                            <td class="cat" rowspan="{{ $grades->count() }}">{{ $catLabel }}</td>
                        @endif
                        <td class="no">{{ $no++ }}</td>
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
                        <td class="no">{{ $no++ }}</td>
                        <td class="quran">Tahsin</td>
                        <td class="kuant quran">{{ $tahsin->level ?? '-' }}</td>
                        <td class="kual quran">Tercapai</td>
                    </tr>
                @endif
                @if ($tahfidz)
                    <tr>
                        @unless ($tahsin)
                            <td class="cat">Qur'an</td>
                        @endunless
                        <td class="no">{{ $no++ }}</td>
                        <td class="quran">Tahfidz</td>
                        <td class="kuant quran">{{ $tahfidz->details->last()?->surah ?? $tahfidz->achievement ?? '-' }}</td>
                        <td class="kual quran">{{ $tahfidz->status_label ?? '-' }}</td>
                    </tr>
                @endif
            @endif
        </tbody>
    </table>

    @if ($report->homeroom_note)
        <div class="box">
            <div class="h">CATATAN YANG PERLU DIPERHATIKAN</div>
            <div style="text-align: justify;">{{ $report->homeroom_note }}</div>
        </div>
    @endif

    <table class="ttd">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%;">
                <div>{{ $tanggal }}</div>
                <div>Wali Kelas</div>
                <div class="name">{{ $report->homeroomTeacher?->name ?? '(...........................)' }}</div>
                @if ($report->homeroomTeacher?->nip)
                    <div class="nip">NITP. {{ $report->homeroomTeacher->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
