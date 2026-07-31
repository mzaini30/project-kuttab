@php
    use App\Models\ScoreSheet;

    /** @var ScoreSheet $sheet */
    /** @var \Illuminate\Support\Collection<int, \App\Models\ScoreSheetStudent> $rows */
    $nth = ScoreSheet::MAX_ASSIGNMENTS;
    $nuh = ScoreSheet::MAX_QUIZZES;
    $angka = fn ($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        @page { margin: 14mm 12mm; }
        .kop { text-align: left; margin-bottom: 8px; }
        .kop .title { font-size: 13px; font-weight: bold; }
        .kop .period { font-size: 11px; }
        table.ident td.label { width: 110px; }
        table.grid th, table.grid td { padding: 3px 4px; font-size: 9px; text-align: center; }
        table.grid td.name { text-align: left; width: 150px; font-size: 9.5px; }
        table.grid td.no { width: 22px; }
        .tgl { font-weight: normal; font-size: 7px; }
        table.ket { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 9px; }
        table.ket td { vertical-align: top; padding-right: 16px; }
        table.ket .h { font-weight: bold; margin-bottom: 2px; }
    </style>
</head>
<body>
    @include('olah-nilai.partials.kop', ['judul' => 'DAFTAR NILAI AKADEMIK'])

    <table class="grid">
        <thead>
            <tr>
                <th rowspan="2">NO</th>
                <th rowspan="2">Nama Santri</th>
                <th colspan="{{ $nth }}">Nilai Tugas Harian (NTH)</th>
                <th colspan="{{ $nuh }}">Nilai Ulangan Harian (NUH)</th>
                <th rowspan="2">Nilai<br>Mid</th>
                <th rowspan="2">Nilai<br>Semester</th>
            </tr>
            <tr>
                @for ($i = 0; $i < $nth; $i++)
                    @php $tgl = $sheet->dateLabel('assignment_dates', $i); @endphp
                    <th>{{ $i + 1 }}@if ($tgl)<br><span class="tgl">{{ $tgl }}</span>@endif</th>
                @endfor
                @for ($i = 0; $i < $nuh; $i++)
                    @php $tgl = $sheet->dateLabel('quiz_dates', $i); @endphp
                    <th>{{ $i + 1 }}@if ($tgl)<br><span class="tgl">{{ $tgl }}</span>@endif</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td class="name">{{ $row->student?->name ?? '-' }}</td>

                    @for ($k = 0; $k < $nth; $k++)
                        <td>{{ $angka($row->scoreAt('assignments', $k)) }}</td>
                    @endfor
                    @for ($k = 0; $k < $nuh; $k++)
                        <td>{{ $angka($row->scoreAt('quizzes', $k)) }}</td>
                    @endfor

                    <td>{{ $angka($row->mid_score) }}</td>
                    <td>{{ $angka($row->semester_score) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $nth + $nuh + 4 }}">Belum ada santri pada lembar ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- Keterangan, disalin dari catatan pada sheet Akademik. --}}
    <table class="ket">
        <tr>
            <td style="width: 40%;">
                <div class="h">Nilai Tugas Harian berupa:</div>
                1. Tugas / soal harian<br>
                2. Tugas di rumah
            </td>
            <td style="width: 60%;">
                <div class="h">Bobot Nilai Akhir Akademik</div>
                Tugas Harian {{ $sheet->weight_assignment }}% &middot;
                Ulangan Harian {{ $sheet->weight_quiz }}% &middot;
                MID {{ $sheet->weight_mid }}% &middot;
                Semester {{ $sheet->weight_semester }}%
            </td>
        </tr>
    </table>
</body>
</html>
