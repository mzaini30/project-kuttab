@php
    use App\Models\Subject;

    // Bagian "DESKRIPSI HASIL BELAJAR": tabel deskripsi mapel, ketidakhadiran,
    // saran, dan tanda tangan. Dipakai berkas deskripsi mandiri maupun halaman
    // kedua rapot akademik (cetak angka + deskripsi).
    /** @var \App\Models\ReportCard $report */
    $student = $report->student;
    // Pakai layout MID yang sama dengan halaman nilai agar daftar mapel identik.
    $midRows = $report->midRows();
    $rombel = $report->resolvedRombel();

    $signatories = $report->midSignatories();
    $waliSatu = $signatories[0] ?? ($report->homeroomTeacher ?? $rombel?->homeroomTeacher);
    $waliDua = $signatories[1] ?? null;
    $principal = $report->resolvedPrincipal();

    $formatNitp = static function (?string $nip): string {
        $clean = trim((string) preg_replace('/^NITP\.?\s*/i', '', (string) ($nip ?? '')));

        return $clean !== '' ? "NITP. {$clean}" : 'NITP. ...........................';
    };

    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = $tanggal ?? now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;
@endphp
<style>
    table.deskripsi { width: 100%; border-collapse: collapse; }
    table.deskripsi th, table.deskripsi td {
        border: 1px solid #000; padding: 3px 8px; vertical-align: middle;
    }
    table.deskripsi th { text-align: center; font-weight: bold; font-size: 11px; }
    table.deskripsi td.cat { width: 21%; text-align: center; }
    table.deskripsi td.mapel { width: 23%; text-align: center; }
    table.deskripsi td.uraian { width: 56%; text-align: left; vertical-align: top; white-space: pre-line; }
    table.deskripsi tr { page-break-inside: avoid; }

    .dk-after { margin-top: 8px; }
    table.dk-meta { width: 100%; border-collapse: collapse; }
    table.dk-meta > tbody > tr > td { vertical-align: top; padding: 0; }

    table.absensi { width: 100%; border-collapse: collapse; font-size: 11px; }
    table.absensi th, table.absensi td { border: 1px solid #000; padding: 2px 8px; }
    table.absensi th { text-align: center; font-weight: bold; }

    table.saran { width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid; }
    table.saran td { border: 1px solid #000; padding: 4px 8px; vertical-align: top; }
    table.saran td.saran-body { height: 36px; white-space: pre-line; }

    .ttd-wrap { margin-top: 10px; page-break-inside: avoid; }
    table.ttd-top { width: 100%; border-collapse: collapse; }
    table.ttd-top td { text-align: center; vertical-align: top; padding: 0 6px; font-size: 11px; }
    .sig-space { height: 34px; }
    .underline { text-decoration: underline; }
    .bold { font-weight: bold; }
    .ttd-principal { text-align: center; margin-top: 10px; font-size: 11px; }
</style>
<table class="deskripsi">
    <thead>
        <tr>
            <th colspan="2">Mata Pelajaran</th>
            <th>Deskripsi</th>
        </tr>
    </thead>
    @forelse ($midRows as $category => $rows)
        <tbody class="deskripsi-group">
            <tr>
                <td colspan="3" style="padding: 0;">
                    <table class="deskripsi-group-table">
                        <thead>
                            <tr>
                                <th class="cat">{{ $category }}</th>
                                <th class="mapel"></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="cat"></td>
                                    <td class="mapel">{{ $row['label'] }}</td>
                                    <td class="uraian" dir="rtl"><span dir="auto">{{ filled($row['grade']?->note) ? $row['grade']->note : '-' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    @empty
        <tbody>
            <tr>
                <td colspan="3" style="text-align: center;">Belum ada deskripsi nilai mata pelajaran.</td>
            </tr>
        </tbody>
    @endforelse
</table>

<div class="dk-after">
    <table class="dk-meta">
        <tbody>
            <tr>
                <td style="width: 100%;">
                    <table class="absensi">
                        <tr>
                            <th colspan="2">Ketidakhadiran / Absen</th>
                        </tr>
                        <tr>
                            <td style="text-align: center;">Alasan</td>
                            <td style="text-align: center; width: 42%;">Hari</td>
                        </tr>
                        <tr>
                            <td>Sakit</td>
                            <td style="text-align: center;">{{ (int) $report->sick_days }}</td>
                        </tr>
                        <tr>
                            <td>Izin</td>
                            <td style="text-align: center;">{{ (int) $report->permit_days }}</td>
                        </tr>
                        <tr>
                            <td>Tanpa Kehadiran</td>
                            <td style="text-align: center;">{{ (int) $report->absent_days }}</td>
                        </tr>
                    </table>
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
