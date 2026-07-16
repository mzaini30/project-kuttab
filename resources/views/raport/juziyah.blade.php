@php
    use App\Support\QuranPredikat;

    /** @var \App\Models\TahfidzReport $report */
    $student = $report->student;
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = now()->day . ' ' . $bulan[(int) now()->month] . ' ' . now()->year;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
</head>
<body>
    @include('raport.partials.kop', ['title' => "LAMPIRAN LAPORAN HASIL BELAJAR KELAS QUR'AN"])
    <div class="center bold" style="margin: -4px 0 10px;">TAHFIDZUL QUR'AN</div>

    <table class="ident">
        <tr><td class="label">Nama</td><td class="colon">:</td><td class="bold">{{ $student->name }}</td></tr>
        <tr><td class="label">NIS</td><td class="colon">:</td><td>{{ $student->nis ?? '-' }}</td></tr>
        <tr><td class="label">Kuttab</td><td class="colon">:</td><td>{{ $student->kuttab ?? '-' }}</td></tr>
        <tr><td class="label">Juziyah</td><td class="colon">:</td><td>{{ $report->juziyah ?? '-' }}</td></tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 32px;">No</th>
                <th>Nama Surah</th>
                <th style="width: 70px;">Nilai</th>
                <th style="width: 130px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report->details as $i => $d)
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td>{{ $d->surah }}</td>
                    <td class="c">{{ $d->score ?? '-' }}</td>
                    <td class="c">{{ $d->predikat_label ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="c">Belum ada surah diuji.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table style="width: 60%; margin-top: 10px;">
        <tr><td>
            <div class="bold" style="margin-bottom: 4px;">Keterangan Interval Nilai</div>
            <table class="legend">
                <tr><th>Interval</th><th>Predikat</th></tr>
                @foreach (QuranPredikat::legend() as $range => $label)
                    <tr><td class="center">{{ $range }}</td><td>{{ $label }}</td></tr>
                @endforeach
            </table>
        </td></tr>
    </table>

    <table class="ttd">
        <tr>
            <td style="width: 60%;"></td>
            <td style="width: 40%;">
                <div class="role">{{ $tanggal }}<br>Guru Penguji</div>
                <div class="name">{{ $report->examiner?->name ?? '(...........................)' }}</div>
                @if ($report->examiner?->nip)
                    <div class="nip">NITP. {{ $report->examiner->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
