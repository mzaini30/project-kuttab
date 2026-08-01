@php
    use App\Models\TeacherAttendanceDay;

    /** @var \App\Models\TeacherAttendancePeriod $period */
    /** @var \Illuminate\Support\Collection<int, TeacherAttendanceDay> $days */

    // Baris harian dipetakan ke nomor urut agar baris kosong tetap tercetak.
    $rowsByIndex = $days->values();

    $centang = fn (bool $on): string => $on ? '&#10003;' : '';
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

        table.ident { font-size: 10px; margin-bottom: 6px; }
        table.ident td { padding: 1px 0; }

        table.grid th, table.grid td { padding: 2px 2px; font-size: 7px; text-align: center; }
        table.grid th { font-size: 6.5px; line-height: 1.15; }
        table.grid td.tgl { text-align: left; width: 84px; font-size: 7px; }
        table.grid td.no { width: 16px; }
        table.grid td.ket { text-align: left; width: 78px; }
        table.grid td.lain { text-align: left; width: 70px; }

        /* Pita rekap mendatar, seperti baris 31–34 pada berkas aslinya. */
        table.rekap { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 6.5px; }
        table.rekap th, table.rekap td { border: 1px solid #333; padding: 3px 2px; text-align: center; }
        table.rekap th { background: #f0f0f0; line-height: 1.15; }
        table.rekap td { font-size: 9px; font-weight: bold; }
        .wajib { font-size: 8px; margin-top: 4px; font-style: italic; }
    </style>
</head>
<body>
    <div class="kop">
        @if (is_file(public_path('logo.png')))
            {{-- Lebar dibiarkan mengikuti rasio agar logo tidak gepeng. --}}
            <img src="{{ public_path('logo.png') }}" alt="Logo" style="height: 40px; margin-bottom: 3px;">
        @endif
        <div class="title">JURNAL KEHADIRAN DAN KEGIATAN BELAJAR MENGAJAR</div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
    </div>
    <hr class="rule">

    <table class="ident">
        <tr>
            <td style="width: 50%;">Nama : <b>{{ $period->user?->name ?? '..............................' }}</b></td>
            <td style="width: 32%;">Tanggal {{ $period->range_label }}</td>
            <td style="width: 18%;">Tahun : {{ $period->period_end->format('Y') }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th rowspan="2">NO</th>
                <th rowspan="2">HARI/TANGGAL</th>
                <th colspan="2">WAKTU</th>
                <th colspan="2">KBM &amp; KELAS</th>
                <th colspan="3">KELAS QUR'AN</th>
                <th colspan="2">DIGANTIKAN</th>
                <th colspan="2">MENGGANTIKAN</th>
                <th colspan="2">PIKET</th>
                <th rowspan="2">HADIR<br>RAPAT</th>
                <th rowspan="2">KEGIATAN LAIN<br>(Kehadiran dan amanah)</th>
                <th rowspan="2">KETERANGAN</th>
            </tr>
            <tr>
                <th>TIBA</th>
                <th>PULANG</th>
                <th>MAPEL 1</th>
                <th>MAPEL 2</th>
                <th>TAHSIN/<br>TAHFIDZ</th>
                <th>JUZIYAH</th>
                <th>NAIK<br>BUKU</th>
                <th>TITIP<br>TUGAS</th>
                <th>TIDAK ADA<br>TUGAS</th>
                <th>MENGAJAR<br>PENUH</th>
                <th>MEMBERI<br>TUGAS</th>
                <th>DATANG</th>
                <th>PULANG</th>
            </tr>
        </thead>
        <tbody>
            @for ($i = 0; $i < $rows; $i++)
                @php $day = $rowsByIndex[$i] ?? null; @endphp
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td class="tgl">{{ $day?->worked_on?->translatedFormat('D, d M') }}</td>
                    <td>{{ TeacherAttendanceDay::hour($day?->arrived_at) }}</td>
                    <td>{{ TeacherAttendanceDay::hour($day?->left_at) }}</td>

                    @foreach ([
                        'mapel_1', 'mapel_2',
                        'tahsin_tahfidz', 'juziyah', 'naik_buku',
                        'digantikan_titip_tugas', 'digantikan_tanpa_tugas',
                        'menggantikan_penuh', 'menggantikan_tugas',
                        'piket_datang', 'piket_pulang', 'hadir_rapat', 'kegiatan_lain',
                    ] as $key)
                        <td class="{{ $key === 'kegiatan_lain' ? 'lain' : '' }}">
                            {!! $centang((bool) $day?->hasActivity($key)) !!}
                        </td>
                    @endforeach

                    <td class="ket">
                        {{-- Status selain hadir ditulis tegas: inilah yang jadi
                             baris rekap "IZIN/SAKIT" di kaki lembar. --}}
                        @if ($day && $day->status !== 'hadir'){{ $day->status_label }}@endif
                        @if ($day?->is_late) {{ $day->status === 'hadir' ? 'Terlambat' : '· Terlambat' }}@endif
                        @if ($day?->notes) {{ $day->notes }}@endif
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>

    {{-- Baris rekap pada kaki berkas asli. Seluruhnya dihitung dari baris di
         atas, jadi tidak mungkin berselisih dengan isiannya. --}}
    @php
        $kolomRekap = ['IZIN / SAKIT' => $recap['izin_sakit'], 'TERLAMBAT' => $recap['terlambat']];

        foreach (TeacherAttendanceDay::activities() as $key => $label) {
            $kolomRekap[strtoupper($label)] = $recap['activities'][$key] ?? 0;
        }
    @endphp

    <table class="rekap">
        <tr>
            @foreach (array_keys($kolomRekap) as $label)
                <th>{{ $label }}</th>
            @endforeach
        </tr>
        <tr>
            @foreach ($kolomRekap as $nilai)
                <td>{{ $nilai }}</td>
            @endforeach
        </tr>
    </table>

    <div class="wajib">
        Baris rekap dihitung otomatis dari baris harian di atas &mdash; tidak diisi manual,
        sehingga angkanya tidak mungkin berbeda dari isian sebenarnya.
    </div>
</body>
</html>
