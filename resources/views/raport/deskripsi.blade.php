@php
    use App\Models\Subject;

    /** @var \App\Models\ReportCard $report */
    $student = $report->student;
    $byCategory = $report->gradesByCategory();
    $rombel = $report->resolvedRombel();

    // Format Kuttab seperti contoh resmi: "Tamhidi" atau "Tsaani Alif".
    $kuttabDisplay = $rombel
        ? trim(implode(' ', array_filter([$rombel->level, $rombel->paralel]))) ?: $rombel->name
        : ($report->kuttabLabel() ?? '-');

    // Penandatangan wali kelas: 2 kolom (Wali Kelas 1 & 2) bila ada pendamping (Tamhidi/Awwal),
    // 1 kolom (Wali Kelas) bila tunggal (Tsaani ke atas).
    $signatories = $report->midSignatories();
    $waliSatu = $signatories[0] ?? ($report->homeroomTeacher ?? $rombel?->homeroomTeacher);
    $waliDua = $signatories[1] ?? null;
    $principal = $report->principal;

    $formatNitp = static function (?string $nip): string {
        $clean = trim((string) preg_replace('/^NITP\.?\s*/i', '', (string) ($nip ?? '')));

        return $clean !== '' ? "NITP. {$clean}" : 'NITP. ...........................';
    };

    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;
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

        table.deskripsi { width: 100%; border-collapse: collapse; }
        table.deskripsi th, table.deskripsi td {
            border: 1px solid #000; padding: 6px 8px; vertical-align: middle;
        }
        table.deskripsi th { text-align: center; font-weight: bold; font-size: 11px; }
        table.deskripsi td.cat { width: 21%; text-align: center; }
        table.deskripsi td.mapel { width: 23%; text-align: center; }
        table.deskripsi td.uraian { width: 56%; text-align: left; vertical-align: top; white-space: pre-line; }
        table.deskripsi tr { page-break-inside: avoid; }

        .after-table { margin-top: 14px; }
        table.meta-row { width: 100%; border-collapse: collapse; }
        table.meta-row > tbody > tr > td { vertical-align: top; padding: 0; }

        table.absensi { width: 100%; border-collapse: collapse; font-size: 11px; }
        table.absensi th, table.absensi td { border: 1px solid #000; padding: 3.5px 8px; }
        table.absensi th { text-align: center; font-weight: bold; }

        table.keputusan { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        table.keputusan th, table.keputusan td { border: 1px solid #000; padding: 4px 8px; }
        table.keputusan th { text-align: center; font-weight: bold; }

        table.saran { width: 100%; border-collapse: collapse; margin-top: 14px; page-break-inside: avoid; }
        table.saran td { border: 1px solid #000; padding: 5px 8px; vertical-align: top; }
        table.saran td.saran-body { height: 54px; white-space: pre-line; }

        .ttd-wrap { margin-top: 24px; page-break-inside: avoid; }
        table.ttd-top { width: 100%; border-collapse: collapse; }
        table.ttd-top td { text-align: center; vertical-align: top; padding: 0 6px; font-size: 11px; }
        .sig-space { height: 52px; }
        .ttd-principal { text-align: center; margin-top: 24px; font-size: 11px; }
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

    <table class="deskripsi">
        <thead>
            <tr>
                <th colspan="2">Mata Pelajaran</th>
                <th>Deskripsi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($byCategory as $category => $grades)
                @php $catLabel = Subject::CATEGORIES[$category] ?? 'Lainnya'; @endphp
                @foreach ($grades as $i => $grade)
                    <tr>
                        @if ($i === 0)
                            <td class="cat" rowspan="{{ $grades->count() }}">{{ $catLabel }}</td>
                        @endif
                        <td class="mapel">{{ $grade->subject?->name ?? '-' }}</td>
                        <td class="uraian">{{ filled($grade->note) ? $grade->note : '-' }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="3" class="center">Belum ada deskripsi nilai mata pelajaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="after-table">
        <table class="meta-row">
            <tbody>
                <tr>
                    <td style="width: 46%;">
                        <table class="absensi">
                            <tr>
                                <th colspan="2">Ketidakhadiran / Absen</th>
                            </tr>
                            <tr>
                                <td class="center">Alasan</td>
                                <td class="center" style="width: 42%;">Hari</td>
                            </tr>
                            <tr>
                                <td>Sakit</td>
                                <td class="center">{{ (int) $report->sick_days }}</td>
                            </tr>
                            <tr>
                                <td>Izin</td>
                                <td class="center">{{ (int) $report->permit_days }}</td>
                            </tr>
                            <tr>
                                <td>Tanpa Keterangan</td>
                                <td class="center">{{ (int) $report->absent_days }}</td>
                            </tr>
                        </table>
                    </td>
                    <td style="width: 54%; padding-left: 14px;">
                        @if ($report->promotion_status)
                            <table class="keputusan">
                                <tr>
                                    <th>Keputusan</th>
                                </tr>
                                <tr>
                                    <td>
                                        Berdasarkan hasil yang dicapai pada semester Ganjil dan Genap, santri ditetapkan:
                                        <span class="bold">{{ $report->promotion_status === 'naik' ? 'NAIK' : 'TINGGAL' }}</span>
                                        @if ($report->next_kuttab)
                                            ke Kuttab <span class="bold">{{ $report->next_kuttab }}</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <table class="saran">
            <tr>
                <td class="bold">Saran untuk diperhatikan:</td>
            </tr>
            <tr>
                <td class="saran-body">{{ $report->homeroom_note ?: '' }}@if ($report->homeroom_note && $report->principal_note)

@endif{{ $report->principal_note ?: '' }}</td>
            </tr>
        </table>
    </div>

    <div class="ttd-wrap">
        <table class="ttd-top">
            <tr>
                <td style="width: 40%;">&nbsp;</td>
                <td style="width: 60%;" @if ($waliDua) colspan="2" @endif>
                    Samarinda, {{ $tanggal }}
                </td>
            </tr>
            <tr>
                <td style="width: 40%;">Orangtua/ Wali Santri</td>
                @if ($waliDua)
                    <td style="width: 30%;">Wali Kelas 1</td>
                    <td style="width: 30%;">Wali Kelas 2</td>
                @else
                    <td style="width: 60%;">Wali Kelas</td>
                @endif
            </tr>
            <tr>
                <td>
                    <div class="sig-space"></div>
                    <div>_____________________</div>
                </td>
                @if ($waliDua)
                    <td>
                        <div class="sig-space"></div>
                        <div class="underline">{{ $waliSatu?->name ?? '_____________________' }}</div>
                        <div>{{ $formatNitp($waliSatu?->nip) }}</div>
                    </td>
                    <td>
                        <div class="sig-space"></div>
                        <div class="underline">{{ $waliDua->name }}</div>
                        <div>{{ $formatNitp($waliDua->nip) }}</div>
                    </td>
                @else
                    <td>
                        <div class="sig-space"></div>
                        <div>{{ $waliSatu?->name ?? '_____________________' }}</div>
                        <div>{{ $formatNitp($waliSatu?->nip) }}</div>
                    </td>
                @endif
            </tr>
        </table>

        <div class="ttd-principal">
            <div>Mengetahui,</div>
            <div>Kepala Kuttab Baitul Izzah</div>
            <div class="sig-space"></div>
            <div class="{{ $waliDua ? 'underline' : '' }}">{{ $principal?->name ?? '_____________________' }}</div>
            <div>{{ $formatNitp($principal?->nip) }}</div>
        </div>
    </div>
</body>
</html>
