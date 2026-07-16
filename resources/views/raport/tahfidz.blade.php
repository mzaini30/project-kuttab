@php
    use App\Models\TahfidzReport;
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
    @include('raport.partials.kop', ['title' => "LAPORAN HASIL BELAJAR TAHFIDZUL QUR'AN"])

    <table class="ident">
        <tr><td class="label">Nama Santri</td><td class="colon">:</td><td class="bold">{{ $student->name }}</td></tr>
        <tr><td class="label">NIS</td><td class="colon">:</td><td>{{ $student->nis ?? '-' }}</td></tr>
        <tr><td class="label">Kuttab</td><td class="colon">:</td><td>{{ $student->kuttab ?? '-' }}</td></tr>
    </table>

    <table class="grid" style="margin-bottom: 10px;">
        <thead>
            <tr>
                <th>Juziyah</th>
                <th>Target</th>
                <th>Pencapaian</th>
                <th>Total Juz</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="c">{{ $report->juziyah ?? '-' }}</td>
                <td class="c">{{ $report->target ?? '-' }}</td>
                <td class="c">{{ $report->achievement ?? '-' }}</td>
                <td class="c">{{ rtrim(rtrim(number_format((float) $report->total_juz, 2, ',', '.'), '0'), ',') }}</td>
                <td class="c">{{ $report->status_label ?? '-' }}</td>
            </tr>
        </tbody>
    </table>

    <div class="bold" style="margin: 6px 0 4px;">Rincian Hafalan</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 26px;">No</th>
                <th>Surah</th>
                <th style="width: 44px;">Juz</th>
                <th style="width: 70px;">Ayat</th>
                <th style="width: 50px;">Nilai</th>
                <th style="width: 90px;">Predikat</th>
                <th style="width: 70px;">Muroja'ah</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report->details as $i => $d)
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td>{{ $d->surah }}</td>
                    <td class="c">{{ $d->juz ?? '-' }}</td>
                    <td class="c">{{ $d->from_ayah && $d->to_ayah ? $d->from_ayah . '-' . $d->to_ayah : '-' }}</td>
                    <td class="c">{{ $d->score ?? '-' }}</td>
                    <td class="c">{{ $d->predikat_label ?? '-' }}</td>
                    <td class="c">{{ \App\Models\TahfidzDetail::murojaahOptions()[$d->murojaah_status] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="c">Belum ada hafalan tercatat.</td></tr>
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
                        <div class="h">Catatan</div>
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
