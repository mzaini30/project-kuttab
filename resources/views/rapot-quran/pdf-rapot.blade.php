@php
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 18mm 16mm; }
        body { font-family: DejaVu Serif, Georgia, serif; font-size: 11px; color: #111; line-height: 1.4; }
        .kop { text-align: center; margin-bottom: 14px; }
        .kop .t1 { font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; }
        .kop .t2 { font-size: 14px; font-weight: bold; margin: 2px 0; }
        .kop .t3 { font-size: 11px; }
        table.ident { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.ident td { padding: 2px 4px; vertical-align: top; }
        table.ident .lbl { width: 105px; }
        table.ident .col { width: 10px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #222; padding: 5px 6px; vertical-align: middle; }
        table.grid th { font-size: 10.5px; text-align: center; background: #f3f4f6; }
        .shade { background: #d1d5db; }
        .c { text-align: center; }
        .bold { font-weight: bold; }
        .catatan { font-size: 10px; text-align: center; }
        table.ttd { width: 100%; border-collapse: collapse; margin-top: 26px; }
        table.ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ttd .space { height: 54px; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="t1">LAPORAN HASIL BELAJAR KELAS QUR'AN</div>
        <div class="t2">KUTTAB BAITUL IZZAH</div>
        <div class="t3">SEMESTER {{ $semesterLabel }}</div>
        <div class="t3">TAHUN PELAJARAN {{ $academicYear }}</div>
    </div>

    <table class="ident">
        <tr><td class="lbl">NAMA SANTRI</td><td class="col">:</td><td class="bold">{{ $student->name }}</td></tr>
        <tr><td class="lbl">NIS</td><td class="col">:</td><td>{{ $student->nis ?? '-' }}</td></tr>
        <tr><td class="lbl">KUTTAB</td><td class="col">:</td><td>{{ $student->kuttab ?? '-' }}</td></tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th colspan="2" style="width: 24%;">ASPEK PENILAIAN</th>
                <th style="width: 14%;">TARGET</th>
                <th style="width: 15%;">PENCAPAIAN</th>
                <th style="width: 8%;">NILAI</th>
                <th style="width: 13%;">KETERANGAN</th>
                <th style="width: 26%;">CATATAN</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="2" class="c bold">ADAB</td>
                <td class="shade"></td>
                <td class="shade"></td>
                <td class="shade"></td>
                <td class="shade"></td>
                <td class="catatan">{{ $adabNote ?: '-' }}</td>
            </tr>
            <tr>
                <td colspan="2" class="c bold">TAHSIN</td>
                <td class="c">{{ $tahsinTarget ?: '-' }}</td>
                <td class="c">{{ $tahsinAchievement ?: '-' }}</td>
                <td class="c bold">{{ $tahsinScore ?? '-' }}</td>
                <td class="c">{{ $tahsinPredikat ?: '-' }}</td>
                <td class="catatan">{{ $tahsinNote ?: '-' }}</td>
            </tr>
            <tr>
                <td colspan="2" class="c bold">TAHFIDZ</td>
                <td class="c">{{ $tahfidz?->target ?: '-' }}</td>
                <td class="c">{{ $tahfidz?->achievement ?: '-' }}</td>
                <td colspan="2" class="c bold">{{ $tahfidz?->status_label ?: '-' }}</td>
                <td class="catatan">{{ $tahfidz?->note ?: '-' }}</td>
            </tr>
            @foreach ($surahs as $idx => $s)
                <tr>
                    <td class="c" style="width: 24px;">{{ $idx + 1 }}</td>
                    <td>{{ $s->surah }}</td>
                    <td class="shade"></td>
                    <td class="shade"></td>
                    <td class="c">{{ $s->score ?? '-' }}</td>
                    <td class="c">{{ $s->predikat_label ?? '-' }}</td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td>
                <div>&nbsp;</div>
                <div>Koordinator Qur'an</div>
                <div class="space"></div>
                <div class="bold">{{ $coordinator?->name ?? '(...........................)' }}</div>
                @if ($coordinator?->nip)
                    <div>NITP. {{ $coordinator->nip }}</div>
                @endif
            </td>
            <td>
                <div>Samarinda, {{ $tanggal }}</div>
                <div>Guru Al Qur'an</div>
                <div class="space"></div>
                <div class="bold">{{ $teacher?->name ?? '(...........................)' }}</div>
                @if ($teacher?->nip)
                    <div>NITP. {{ $teacher->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
