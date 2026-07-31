@php
    use App\Support\AcademicPredikat;

    /** @var \App\Models\ScoreSheet $sheet */
    /** @var \Illuminate\Support\Collection<int, \App\Models\ScoreSheetStudent> $rows */
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        .kop { text-align: left; margin-bottom: 8px; }
        .kop .title { font-size: 13px; font-weight: bold; }
        .kop .period { font-size: 11px; }
        table.ident td.label { width: 110px; }
        table.grid td.desc { font-size: 10px; }
        table.grid td.name { width: 150px; }
    </style>
</head>
<body>
    @include('olah-nilai.partials.kop', ['judul' => 'NILAI RAPORT'])

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 26px;">NO</th>
                <th>Nama Santri</th>
                <th style="width: 60px;">Nilai</th>
                <th style="width: 80px;">Keterangan</th>
                <th>Deskripsi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td class="name">{{ $row->student?->name ?? '-' }}</td>
                    <td class="c bold">{{ $row->report_score === null ? '-' : number_format((float) $row->report_score, 2) }}</td>
                    <td class="c">{{ $row->report_predikat ?? '-' }}</td>
                    <td class="desc">{{ $row->description ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="c">Belum ada santri pada lembar ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table style="width: 100%; margin-top: 12px; border-collapse: collapse;">
        <tr>
            <td style="width: 45%; vertical-align: top;">
                <div class="bold" style="margin-bottom: 4px;">Keterangan Interval Nilai</div>
                <table class="legend">
                    <tr><th>Interval</th><th>Predikat</th></tr>
                    @foreach (AcademicPredikat::legend() as $range => $label)
                        <tr><td class="center">{{ $range }}</td><td>{{ $label }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td style="width: 55%; vertical-align: top;"></td>
        </tr>
    </table>

    <table class="ttd">
        <tr>
            <td style="width: 50%;"></td>
            <td style="width: 50%;">
                <div class="role">{{ $tanggal }}<br>Guru Pengampu</div>
                <div class="name">{{ $sheet->tutor?->name ?? '(...........................)' }}</div>
                @if ($sheet->tutor?->nip)
                    <div class="nip">NITP. {{ $sheet->tutor->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
