@php
    /** @var \App\Models\MonthlyTarget $target */
    /** @var \Illuminate\Support\Collection<int, \App\Models\MonthlyTargetStudent> $rows */

    use App\Models\MonthlyTargetStudent;

    $kelas = $target->quranClass;
    // Berkas aslinya menyisakan baris kosong bernomor agar bisa ditulis tangan
    // bila ada susulan. Dibatasi 10 baris — sebanyak yang muat pada satu
    // halaman A4 lanskap berikut blok tanda tangannya, supaya keduanya tidak
    // terdorong ke halaman berikutnya.
    $barisKosong = max(0, 10 - $rows->count());
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        @page { margin: 14mm 12mm; }
        body { font-size: 10.5px; }

        .kop .title { font-size: 13px; }
        table.ident { font-size: 10.5px; margin-bottom: 8px; }
        table.ident td { padding: 1px 0; }
        table.ident td.label { width: 78px; }

        table.grid th, table.grid td { font-size: 9.5px; padding: 4px 5px; }
        table.grid td { height: 24px; }
        .ttd { margin-top: 14px; }
        table.grid td.no { width: 24px; text-align: center; }
        table.grid td.nama { width: 20%; }
        table.grid td.kuttab { width: 12%; }
        .kosong { color: #999; }
    </style>
</head>
<body>
    <div class="kop">
        @if (is_file(public_path('logo.png')))
            {{-- Lebar dibiarkan mengikuti rasio agar logo tidak gepeng. --}}
            <img src="{{ public_path('logo.png') }}" alt="Logo" style="height: 42px; margin-bottom: 2px;">
        @endif
        <div class="title">
            REKAPITULASI CAPAIAN KELAS QUR'AN{{ $target->semester_label ? ' SEMESTER '.strtoupper($target->semester_label) : '' }}
        </div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
        <div class="period">TAHUN PELAJARAN {{ $target->academic_year_label }}</div>
    </div>
    <hr class="rule">

    <table class="ident">
        <tr>
            <td class="label">PENGAMPU</td>
            <td class="colon">:</td>
            <td>{{ strtoupper($kelas?->teacher?->name ?? '—') }}</td>
        </tr>
        <tr>
            <td class="label">HALAQAH</td>
            <td class="colon">:</td>
            <td>{{ $kelas?->name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">BULAN</td>
            <td class="colon">:</td>
            <td>{{ $target->period_label }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th rowspan="2">NO</th>
                <th rowspan="2">NAMA</th>
                <th rowspan="2">KUTTAB</th>
                <th colspan="3">TAHSIN</th>
                <th colspan="3">TAHFIDZ</th>
            </tr>
            <tr>
                <th>Target</th>
                <th>Capaian</th>
                <th>Keterangan</th>
                <th>Target</th>
                <th>Capaian</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="no">{{ $loop->iteration }}</td>
                    <td class="nama">{{ $row->student?->name }}</td>
                    <td class="kuttab">{{ $row->kuttabLabel() }}</td>
                    <td>{{ $row->tahsin_target }}</td>
                    <td>{{ $row->tahsin_achievement }}</td>
                    <td>{{ MonthlyTargetStudent::statusLabel($row->tahsin_status) }}</td>
                    <td>{{ $row->tahfidz_target }}</td>
                    <td>{{ $row->tahfidz_achievement }}</td>
                    <td>{{ MonthlyTargetStudent::statusLabel($row->tahfidz_status) }}</td>
                </tr>
            @endforeach

            @for ($i = 1; $i <= $barisKosong; $i++)
                <tr>
                    <td class="no kosong">{{ $rows->count() + $i }}</td>
                    <td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                </tr>
            @endfor
        </tbody>
    </table>

    @if (filled($target->target) || filled($target->notes))
        <div class="box">
            @if (filled($target->target))
                <div class="h">Target Kelas</div>
                <div>{{ $target->target }}</div>
            @endif
            @if (filled($target->notes))
                <div class="h" style="margin-top: 4px;">Catatan</div>
                <div>{{ $target->notes }}</div>
            @endif
        </div>
    @endif

    <table class="ttd">
        <tr>
            <td style="width: 60%"></td>
            <td>
                <div class="role">Guru Pengampu,</div>
                <div class="name">{{ $kelas?->teacher?->name ?? '(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
