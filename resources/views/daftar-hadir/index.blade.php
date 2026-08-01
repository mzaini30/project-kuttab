@php
    use App\Services\AttendanceRecap;

    /** @var \App\Models\Rombel $rombel */
    /** @var \Illuminate\Support\Carbon $start */
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        @page { margin: 10mm 8mm; }
        .kop { text-align: center; margin-bottom: 8px; }
        .kop .title { font-size: 13px; font-weight: bold; }
        .kop .period { font-size: 11px; }

        table.grid th, table.grid td { padding: 2px 1px; font-size: 7.5px; text-align: center; }
        table.grid td.name { text-align: left; width: 150px; font-size: 8px; padding-left: 4px; }
        table.grid td.no { width: 18px; }
        table.grid th.ket, table.grid td.ket { width: 16px; }
        .hadir { color: #bbb; }
        .absen { font-weight: bold; }
        .ket-box { margin-top: 10px; font-size: 8.5px; }
    </style>
</head>
<body>
    <div class="kop">
        @if (is_file(public_path('logo.png')))
            {{-- Lebar dibiarkan mengikuti rasio agar logo tidak gepeng. --}}
            <img src="{{ public_path('logo.png') }}" alt="Logo" style="height: 42px; margin-bottom: 3px;">
        @endif
        <div class="title">DAFTAR HADIR KUTTAB {{ strtoupper($rombel->name) }}</div>
        <div class="period">TAHUN PEMBELAJARAN {{ $rombel->academic_year }}</div>
        <div class="period">BULAN {{ strtoupper($start->translatedFormat('F Y')) }}</div>
    </div>
    <hr class="rule">

    <table class="grid">
        <thead>
            <tr>
                <th rowspan="2">NO</th>
                <th rowspan="2">NAMA</th>
                <th colspan="{{ $days }}">TANGGAL</th>
                <th colspan="3">KET</th>
            </tr>
            <tr>
                @for ($d = 1; $d <= $days; $d++)
                    <th>{{ $d }}</th>
                @endfor
                <th class="ket">S</th>
                <th class="ket">I</th>
                <th class="ket">A</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $i => $santri)
                @php $total = $totals[$santri->id]; @endphp
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td class="name">{{ $santri->name }}</td>

                    @for ($d = 1; $d <= $days; $d++)
                        @php
                            $tanggal = $start->copy()->day($d)->toDateString();
                            $st = $status[$santri->id][$tanggal] ?? null;
                            $sebagian = $partial[$santri->id][$tanggal] ?? false;
                        @endphp
                        <td class="{{ $st === AttendanceRecap::PRESENT ? 'hadir' : ($st ? 'absen' : '') }}">
                            {{ AttendanceRecap::symbol($st, $sebagian) }}
                        </td>
                    @endfor

                    <td class="ket">{{ $total['sakit'] ?: '' }}</td>
                    <td class="ket">{{ $total['izin'] ?: '' }}</td>
                    <td class="ket">{{ $total['alpha'] ?: '' }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $days + 5 }}">Belum ada santri pada rombel ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="ket-box">
        <b>Keterangan:</b>
        S = sakit &middot; I = izin &middot; A = tanpa keterangan &middot; &middot; = hadir &middot;
        kosong = tidak ada KBM tercatat.
        <br>
        Huruf kecil berarti santri tidak hadir hanya di sebagian pertemuan pada hari itu &mdash;
        tercatat di sini, tetapi tidak dihitung sebagai satu hari ketidakhadiran pada rapot.
        <br>
        Daftar ini disusun dari presensi jurnal tiap pertemuan.
        Pertemuan yang presensinya belum diisi guru tidak ikut terhitung.
    </div>

    <table class="ttd">
        <tr>
            <td style="width: 65%;"></td>
            <td style="width: 35%;">
                <div class="role">Samarinda, .............................</div>
                <div class="role">Wali Kelas</div>
                <div class="name">{{ $rombel->homeroomTeacher?->name ?? '(............................)' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
