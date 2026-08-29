@php
    /** @var \Illuminate\Support\Carbon $start */
    /** @var \Illuminate\Support\Carbon $end */
    /** @var array<string, string> $columns */
    /** @var \Illuminate\Support\Collection<int, array{nama: string, angka: array<string, int>}> $rows */
    /** @var array<string, int> $totals */
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        @page { margin: 10mm 8mm; }
        .kop { text-align: center; margin-bottom: 6px; }
        .kop .title { font-size: 13px; font-weight: bold; }
        .kop .sub { font-size: 12px; font-weight: bold; }
        .periode { text-align: center; font-size: 11px; margin: 4px 0 10px; }

        table.rekap { width: 100%; border-collapse: collapse; font-size: 7px; table-layout: fixed; }
        table.rekap th, table.rekap td { border: 1px solid #333; padding: 2px 3px; }
        /* Judul kolom kegiatan panjang-panjang; dibiarkan membungkus supaya
           lebar tabel tetap muat sehalaman lanskap. */
        table.rekap th { background: #f0f0f0; text-align: center; word-wrap: break-word; }
        table.rekap td.nama { text-align: left; font-size: 8px; }
        table.rekap td.angka { text-align: center; }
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

    @if ($rows->isEmpty())
        <p class="kosong">Belum ada jurnal kehadiran yang terisi pada siklus ini.</p>
    @else
        <table class="rekap">
            <thead>
                <tr>
                    <th style="width: 16px;">No</th>
                    <th style="width: 90px;">Nama Asatidzah</th>
                    @foreach ($columns as $label)
                        <th>{{ strtoupper($label) }}</th>
                    @endforeach
                    <th style="width: 120px;">KETERANGAN</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $i => $row)
                    <tr>
                        <td class="angka">{{ $i + 1 }}</td>
                        <td class="nama">{{ $row['nama'] }}</td>
                        @foreach ($columns as $key => $label)
                            <td class="angka">{{ $row['angka'][$key] }}</td>
                        @endforeach
                        <td class="nama">{{ $row['keterangan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" class="nama">Jumlah</td>
                    @foreach ($columns as $key => $label)
                        <td class="angka">{{ $totals[$key] }}</td>
                    @endforeach
                    <td class="nama"></td>
                </tr>
            </tfoot>
        </table>

        <div class="wajib">
            Seluruh angka dihitung otomatis dari jurnal harian tiap guru pada siklus ini.
        </div>
    @endif
</body>
</html>
