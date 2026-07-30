@php
    use App\Support\QuranPredikat;

    /** @var \App\Models\TahsinReport $report */
    $student = $report->student;
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        table.grid td.aspect { font-weight: bold; text-transform: uppercase; width: 90px; }
        table.grid td.catatan { width: 34%; font-size: 10px; }
    </style>
</head>
<body>
    @include('raport.partials.kop', ['title' => "LAPORAN HASIL BELAJAR KELAS QUR'AN"])

    <table class="ident">
        <tr><td class="label">Nama Santri</td><td class="colon">:</td><td class="bold">{{ $student->name }}</td></tr>
        <tr><td class="label">NIS</td><td class="colon">:</td><td>{{ $student->nis ?? '-' }}</td></tr>
        <tr><td class="label">Kuttab</td><td class="colon">:</td><td>{{ $student->kuttab ?? '-' }}</td></tr>
        @if ($report->level)
            <tr><td class="label">Jilid / Level</td><td class="colon">:</td><td>{{ $report->level }}</td></tr>
        @endif
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>Aspek Penilaian</th>
                <th>Target</th>
                <th>Pencapaian</th>
                <th>Nilai</th>
                <th>Keterangan</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report->assessments as $a)
                <tr>
                    <td class="aspect">{{ $a->aspect }}</td>
                    <td>{{ $a->target ?? '-' }}</td>
                    <td>{{ $a->achievement ?? '-' }}</td>
                    <td class="c">{{ $a->score ?? '-' }}</td>
                    <td class="c">{{ $a->predikat_label ?? '-' }}</td>
                    <td class="catatan">{{ $a->note ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="c">Belum ada penilaian.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table style="width: 100%; margin-top: 12px; border-collapse: collapse;">
        <tr>
            <td style="width: 55%; vertical-align: top; padding-right: 12px;">
                <div class="bold" style="margin-bottom: 4px;">Keterangan Interval Nilai</div>
                <table class="legend">
                    <tr><th>Interval</th><th>Predikat</th></tr>
                    @foreach (QuranPredikat::legend() as $range => $label)
                        <tr><td class="center">{{ $range }}</td><td>{{ $label }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td style="width: 45%; vertical-align: top;">
                @if ($report->note)
                    <div class="box" style="margin-top: 0;">
                        <div class="h">Catatan Umum</div>
                        <div>{{ $report->note }}</div>
                    </div>
                @endif
            </td>
        </tr>
    </table>

    <table class="ttd">
        <tr>
            <td style="width: 50%;">
                <div class="role">Koordinator Qur'an</div>
                <div class="name">{{ $report->coordinator?->name ?? '(...........................)' }}</div>
                @if ($report->coordinator?->nip)
                    <div class="nip">NITP. {{ $report->coordinator->nip }}</div>
                @endif
            </td>
            <td style="width: 50%;">
                <div class="role">{{ $tanggal }}<br>Guru Al-Qur'an</div>
                <div class="name">{{ $report->teacher?->name ?? '(...........................)' }}</div>
                @if ($report->teacher?->nip)
                    <div class="nip">NITP. {{ $report->teacher->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
