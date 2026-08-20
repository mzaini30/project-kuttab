@php
    /** @var \Illuminate\Support\Carbon $start */
    /** @var \Illuminate\Support\Carbon $end */
    /** @var \Illuminate\Support\Collection<int, \App\Models\TeacherAttendancePeriod> $periods */
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        @page { margin: 12mm 10mm; }
        .kop { text-align: center; margin-bottom: 6px; }
        .kop .title { font-size: 13px; font-weight: bold; }
        .kop .sub { font-size: 12px; font-weight: bold; }
        .periode { text-align: center; font-size: 11px; margin: 4px 0 10px; }

        table.rekap { width: 100%; border-collapse: collapse; font-size: 10px; }
        table.rekap th, table.rekap td { border: 1px solid #333; padding: 4px 6px; }
        table.rekap th { background: #f0f0f0; text-align: center; }
        table.rekap td.nama { text-align: left; }
        table.rekap td.angka { text-align: center; width: 70px; }
        table.rekap tfoot td { font-weight: bold; background: #fafafa; }

        .kosong { text-align: center; font-size: 10px; margin-top: 12px; color: #666; }
        .wajib { font-size: 8px; margin-top: 8px; font-style: italic; }
    </style>
</head>
<body>
    <div class="kop">
        @if (is_file(public_path('logo.png')))
            <img src="{{ public_path('logo.png') }}" alt="Logo" style="height: 40px; margin-bottom: 3px;">
        @endif
        <div class="title">REKAP KEHADIRAN ASATIDZAH</div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
    </div>
    <hr class="rule">
    <div class="periode">
        Siklus {{ $start->translatedFormat('j F Y') }} &ndash; {{ $end->translatedFormat('j F Y') }}
    </div>

    @if ($periods->isEmpty())
        <p class="kosong">Belum ada jurnal kehadiran yang terisi pada siklus ini.</p>
    @else
        @php
            $totalHadir = 0; $totalIzinSakit = 0; $totalTerlambat = 0; $totalHari = 0;
        @endphp
        <table class="rekap">
            <thead>
                <tr>
                    <th style="width: 24px;">No</th>
                    <th>Nama Asatidzah</th>
                    <th class="angka">Hari Terisi</th>
                    <th class="angka">Hadir</th>
                    <th class="angka">Izin/Sakit</th>
                    <th class="angka">Terlambat</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($periods as $i => $period)
                    @php
                        $recap = $period->recap();
                        $hari = $period->days->count();
                        $totalHadir += $recap['hadir'];
                        $totalIzinSakit += $recap['izin_sakit'];
                        $totalTerlambat += $recap['terlambat'];
                        $totalHari += $hari;
                    @endphp
                    <tr>
                        <td class="angka">{{ $i + 1 }}</td>
                        <td class="nama">{{ $period->user?->name ?? '—' }}</td>
                        <td class="angka">{{ $hari }}</td>
                        <td class="angka">{{ $recap['hadir'] }}</td>
                        <td class="angka">{{ $recap['izin_sakit'] }}</td>
                        <td class="angka">{{ $recap['terlambat'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" class="nama">Jumlah</td>
                    <td class="angka">{{ $totalHari }}</td>
                    <td class="angka">{{ $totalHadir }}</td>
                    <td class="angka">{{ $totalIzinSakit }}</td>
                    <td class="angka">{{ $totalTerlambat }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="wajib">
            Seluruh angka dihitung otomatis dari jurnal harian tiap guru pada siklus ini.
        </div>
    @endif
</body>
</html>
