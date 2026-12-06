@php
    use App\Models\Subject;

    /** @var \App\Models\ReportCard $report */
    $student = $report->student;
    $byCategory = $report->gradesByCategory();
    $rombel = $report->resolvedRombel();
    $rombelName = $rombel?->name;
    $nomor = $report->roll_number;
    $wali = $report->homeroomTeacher ?? $rombel?->homeroomTeacher;

    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 20mm 18mm; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10.5px; color: #111; margin: 0; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }

        .kop { text-align: center; margin-bottom: 6px; }
        .kop .title { font-size: 13.5px; font-weight: bold; letter-spacing: .4px; }
        .kop .sub { font-size: 12px; font-weight: bold; }
        .kop .period { font-size: 10.5px; margin-top: 2px; }
        hr.rule { border: none; border-top: 2px solid #111; margin: 6px 0 10px; }

        table.ident { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10.5px; }
        table.ident td { padding: 1px 4px; vertical-align: top; }
        table.ident td.label { width: 90px; }
        table.ident td.colon { width: 10px; }

        table.deskripsi { width: 100%; border-collapse: collapse; }
        table.deskripsi th, table.deskripsi td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
        table.deskripsi th { background: #f0f0f0; text-align: center; font-size: 10.5px; }
        table.deskripsi td.cat { vertical-align: middle; text-align: center; font-weight: bold; background: #fafafa; width: 82px; }
        table.deskripsi td.no { text-align: center; width: 24px; }
        table.deskripsi td.mapel { width: 125px; font-weight: bold; }
        table.deskripsi td.predikat { text-align: center; width: 82px; }
        table.deskripsi td.uraian { text-align: justify; line-height: 1.45; white-space: pre-line; }

        .footer-grid { width: 100%; margin-top: 12px; border-collapse: collapse; }
        .footer-grid td { vertical-align: top; padding: 0; }

        .box { border: 1px solid #333; padding: 6px 8px; margin-top: 10px; }
        .box .h { font-weight: bold; margin-bottom: 4px; }
        table.absensi { border-collapse: collapse; font-size: 10px; width: 100%; }
        table.absensi td { border: 1px solid #333; padding: 3px 8px; }

        .tempat { text-align: right; margin-top: 18px; font-size: 10.5px; }
        .ttd { width: 100%; margin-top: 10px; border-collapse: collapse; }
        .ttd td { width: 33.33%; text-align: center; vertical-align: top; font-size: 10.5px; padding: 0 6px; }
        .ttd .name { font-weight: bold; text-decoration: underline; margin-top: 46px; }
        .ttd .nip { font-size: 9.5px; }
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
            <img src="{{ public_path('logo.png') }}" alt="Logo" style="height: 50px; margin-bottom: 4px;">
        @endif
        <div class="title">DESKRIPSI HASIL BELAJAR SANTRI</div>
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
            <td>{{ $report->kuttabLabel() ?? '-' }}</td>
        </tr>
        @if ($rombelName)
            <tr>
                <td class="label">Rombel</td><td class="colon">:</td>
                <td>{{ $rombelName }}</td>
            </tr>
        @endif
    </table>

    <table class="deskripsi">
        <thead>
            <tr>
                <th colspan="3">Mata Pelajaran</th>
                <th>Predikat</th>
                <th>Deskripsi Capaian</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse ($byCategory as $category => $grades)
                @php $catLabel = Subject::CATEGORIES[$category] ?? 'Lainnya'; @endphp
                @foreach ($grades as $i => $grade)
                    <tr>
                        @if ($i === 0)
                            <td class="cat" rowspan="{{ $grades->count() }}">{{ $catLabel }}</td>
                        @endif
                        <td class="no">{{ $no++ }}</td>
                        <td class="mapel">{{ $grade->subject?->name ?? '-' }}</td>
                        <td class="predikat">{{ $grade->predikat ?? '-' }}</td>
                        <td class="uraian">{{ filled($grade->note) ? $grade->note : '-' }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="5" class="center">Belum ada deskripsi nilai mata pelajaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer-grid">
        <tr>
            <td style="width: 48%; padding-right: 10px;">
                <div class="box">
                    <div class="h">Ketidakhadiran</div>
                    <table class="absensi">
                        <tr><td>Sakit</td><td class="center" style="width: 70px;">{{ (int) $report->sick_days }} hari</td></tr>
                        <tr><td>Izin</td><td class="center">{{ (int) $report->permit_days }} hari</td></tr>
                        <tr><td>Tanpa Keterangan</td><td class="center">{{ (int) $report->absent_days }} hari</td></tr>
                    </table>
                </div>
            </td>
            <td style="width: 52%;">
                @if ($report->promotion_status)
                    <div class="box">
                        <div class="h">Keputusan Kenaikan</div>
                        <div>
                            Berdasarkan hasil yang dicapai pada semester Ganjil dan Genap, santri ditetapkan:
                            <span class="bold">{{ $report->promotion_status === 'naik' ? 'NAIK' : 'TINGGAL' }}</span>
                            @if ($report->next_kuttab)
                                &mdash; ke Kuttab <span class="bold">{{ $report->next_kuttab }}</span>
                            @endif
                        </div>
                    </div>
                @endif
            </td>
        </tr>
    </table>

    @if ($report->homeroom_note)
        <div class="box">
            <div class="h">Catatan / Saran Wali Kelas</div>
            <div style="white-space: pre-line;">{{ $report->homeroom_note }}</div>
        </div>
    @endif
    @if ($report->principal_note)
        <div class="box">
            <div class="h">Saran Kepala Kuttab</div>
            <div style="white-space: pre-line;">{{ $report->principal_note }}</div>
        </div>
    @endif

    <div class="tempat">Samarinda, {{ $tanggal }}</div>
    <table class="ttd">
        <tr>
            <td>Orang Tua / Wali Santri</td>
            <td>Wali Kelas</td>
            <td>Kepala Kuttab</td>
        </tr>
        <tr>
            <td>
                <div class="name">(...........................)</div>
            </td>
            <td>
                <div class="name">{{ $wali?->name ?? '(...........................)' }}</div>
                @if ($wali?->nip)
                    <div class="nip">NITP. {{ $wali->nip }}</div>
                @endif
            </td>
            <td>
                <div class="name">{{ $report->principal?->name ?? '(...........................)' }}</div>
                @if ($report->principal?->nip)
                    <div class="nip">NITP. {{ $report->principal->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
