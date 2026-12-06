@php
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 16mm 18mm; }
        body { font-family: DejaVu Serif, Georgia, serif; font-size: 11px; color: #111; line-height: 1.35; }
        .kop { text-align: center; margin-bottom: 12px; }
        .kop .t1 { font-size: 12.5px; font-weight: bold; text-transform: uppercase; }
        .kop .t2 { font-size: 13.5px; font-weight: bold; margin: 2px 0; }
        .kop .t3 { font-size: 10.5px; }
        .kop .t4 { font-size: 10.5px; font-style: italic; font-weight: bold; margin-top: 2px; }
        table.ident { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.ident td { padding: 2px 4px; }
        table.ident .lbl { width: 75px; }
        table.ident .col { width: 10px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #222; padding: 3.5px 6px; }
        table.grid th { background: #f3f4f6; text-align: center; font-size: 10.5px; }
        .c { text-align: center; }
        .bold { font-weight: bold; }
        table.ttd { width: 100%; border-collapse: collapse; margin-top: 22px; }
        table.ttd td { text-align: center; vertical-align: top; }
        .ttd .space { height: 50px; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="t1">LAMPIRAN LAPORAN HASIL BELAJAR KELAS QUR'AN</div>
        <div class="t2">KUTTAB BAITUL IZZAH</div>
        <div class="t3">SEMESTER {{ $semesterLabel }}</div>
        <div class="t3">TAHUN PELAJARAN {{ $academicYear }}</div>
        <div class="t4">TAHFIDZUL QUR'AN{{ $juz ? ' — JUZ ' . $juz : '' }}</div>
    </div>

    <table class="ident">
        <tr><td class="lbl">NAMA</td><td class="col">:</td><td class="bold">{{ $student->name }}</td></tr>
        <tr><td class="lbl">NIS</td><td class="col">:</td><td>{{ $student->nis ?? '-' }}</td></tr>
        <tr><td class="lbl">KUTTAB</td><td class="col">:</td><td>{{ $student->kuttab ?? '-' }}</td></tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 36px;">NO</th>
                <th>{{ $juz && $juz <= 28 ? 'Halaman' : 'Nama Surah' }}</th>
                <th style="width: 72px;">Nilai</th>
                <th style="width: 130px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($details as $idx => $d)
                <tr>
                    <td class="c">{{ $idx + 1 }}</td>
                    <td class="c">{{ $d->surah }}</td>
                    <td class="c">{{ $d->score ?? '-' }}</td>
                    <td class="c">{{ $d->predikat_label ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="c">Belum ada nilai yang diisi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%;">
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
