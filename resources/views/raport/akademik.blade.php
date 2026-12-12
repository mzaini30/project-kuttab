@php
    use App\Models\Subject;
    use App\Support\AcademicPredikat;

    /** @var \App\Models\ReportCard $report */
    $student   = $report->student;
    $byCategory = $report->gradesByCategory();
    $fmt = fn ($n) => number_format((float) $n, 2, ',', '.');
    $rombelName = $report->rombel?->name;
    $nomor = $report->roll_number;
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
        .right { text-align: right; }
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
        table.nilai td.kuant { text-align: center; width: 80px; }
        table.nilai td.kual { text-align: center; width: 110px; }
        table.nilai tr.sum td { font-weight: bold; background: #f7f7f7; }

        .footer-grid { width: 100%; margin-top: 12px; border-collapse: collapse; }
        .footer-grid td { vertical-align: top; padding: 0; }
        table.legend { border-collapse: collapse; font-size: 10px; width: 100%; }
        table.legend th, table.legend td { border: 1px solid #333; padding: 3px 6px; }
        table.legend th { background: #f0f0f0; }

        .box { border: 1px solid #333; padding: 6px 8px; margin-top: 10px; }
        .box .h { font-weight: bold; margin-bottom: 3px; }
        table.absensi { border-collapse: collapse; font-size: 10px; }
        table.absensi td { border: 1px solid #333; padding: 3px 8px; }

        .ttd { width: 100%; margin-top: 26px; border-collapse: collapse; }
        .ttd td { width: 33.33%; text-align: center; vertical-align: top; font-size: 11px; }
        .ttd .name { font-weight: bold; text-decoration: underline; margin-top: 48px; }
        .ttd .nip { font-size: 10px; }
    </style>
</head>
<body>
    @if ($nomor)
        <div style="position: absolute; top: 0; right: 0; border: 1px solid #333; padding: 2px 10px; text-align: center; font-size: 10px;">
            NOMOR<br><span class="bold" style="font-size: 14px;">{{ $nomor }}</span>
        </div>
    @endif
    <div class="kop">
        @if (is_file(public_path('logo.png')))
            <img src="{{ public_path('logo.png') }}" alt="Logo" style="height: 52px; margin-bottom: 4px;">
        @endif
        <div class="title">LAPORAN HASIL BELAJAR SANTRI</div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
        <div class="period">
            SEMESTER {{ strtoupper($report->semester_label) }} &mdash; TAHUN AJARAN {{ $report->academic_year }}
        </div>
    </div>
    <hr class="rule">

    <table class="ident">
        <tr>
            <td class="label">Nama</td><td class="colon">:</td>
            <td class="bold">{{ $student->name }}</td>
        </tr>
        <tr>
            <td class="label">NIS</td><td class="colon">:</td>
            <td>{{ $student->nis ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Kuttab</td><td class="colon">:</td>
            <td>{{ $report->kuttab ?? $student->kuttab ?? '-' }}</td>
        </tr>
        @if ($rombelName)
            <tr>
                <td class="label">Rombel</td><td class="colon">:</td>
                <td>{{ $rombelName }}</td>
            </tr>
        @endif
        @if ($report->rank)
            <tr>
                <td class="label">Peringkat</td><td class="colon">:</td>
                <td class="bold">ke-{{ $report->rank }}</td>
            </tr>
        @endif
    </table>

    <table class="nilai">
        <thead>
            <tr>
                <th colspan="3" rowspan="2">Mata Pelajaran</th>
                <th colspan="2">Nilai</th>
            </tr>
            <tr>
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
                        <td class="kuant">{{ $grade->score === null ? '-' : $fmt($grade->score) }}</td>
                        <td class="kual">{{ $grade->predikat ?? '-' }}</td>
                    </tr>
                @endforeach
            @endforeach

            <tr class="sum">
                <td colspan="3" class="right">Jumlah Nilai</td>
                <td class="kuant">{{ $fmt($report->total_score) }}</td>
                <td></td>
            </tr>
            <tr class="sum">
                <td colspan="3" class="right">Rata - rata Nilai</td>
                <td class="kuant">{{ $fmt($report->average_score) }}</td>
                <td class="kual">{{ AcademicPredikat::labelFor($report->average_score) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="footer-grid">
        <tr>
            <td style="width: 55%; padding-right: 12px;">
                <div class="bold" style="margin: 10px 0 4px;">Keterangan Interval Nilai</div>
                <table class="legend">
                    <tr><th>Kuantitatif</th><th>Kualitatif</th></tr>
                    @foreach (AcademicPredikat::legend() as $range => $label)
                        <tr><td class="center">{{ $range }}</td><td>{{ $label }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td style="width: 45%;">
                <div class="box">
                    <div class="h">Ketidakhadiran</div>
                    <table class="absensi">
                        <tr><td>Sakit</td><td class="center">{{ (int) $report->sick_days }} hari</td></tr>
                        <tr><td>Izin</td><td class="center">{{ (int) $report->permit_days }} hari</td></tr>
                        <tr><td>Tanpa Keterangan</td><td class="center">{{ (int) $report->absent_days }} hari</td></tr>
                    </table>
                </div>
                @if ($report->promotion_status)
                    <div class="box">
                        <div class="h">Keputusan Kenaikan</div>
                        <div>
                            {{ $report->promotion_status === 'naik' ? 'NAIK' : 'TINGGAL' }}
                            @if ($report->next_kuttab)
                                &mdash; ke {{ $report->next_kuttab }}
                            @endif
                        </div>
                    </div>
                @endif
            </td>
        </tr>
    </table>

    @if ($report->homeroom_note)
        <div class="box">
            <div class="h">Catatan Wali Kelas</div>
            <div>{{ $report->homeroom_note }}</div>
        </div>
    @endif
    @if ($report->principal_note)
        <div class="box">
            <div class="h">Saran Kepala Kuttab</div>
            <div>{{ $report->principal_note }}</div>
        </div>
    @endif

    <table class="ttd">
        <tr>
            <td></td>
            <td>Wali Kelas</td>
            <td>Kepala Kuttab</td>
        </tr>
        <tr>
            <td></td>
            <td>
                <div class="name">{{ $report->homeroomTeacher?->name ?? '(...........................)' }}</div>
                @if ($report->homeroomTeacher?->nip)
                    <div class="nip">NIP. {{ $report->homeroomTeacher->nip }}</div>
                @endif
            </td>
            <td>
                <div class="name">{{ $report->resolvedPrincipal()?->name ?? '(...........................)' }}</div>
                @if ($report->resolvedPrincipal()?->nip)
                    <div class="nip">NIP. {{ $report->resolvedPrincipal()->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
