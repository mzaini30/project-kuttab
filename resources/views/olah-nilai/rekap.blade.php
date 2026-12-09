@php
    use App\Models\ScoreSheet;
    use App\Support\OlahNilaiPredikat;

    /** @var ScoreSheet $sheet */
    /** @var \Illuminate\Support\Collection<int, \App\Models\ScoreSheetStudent> $rows */
    $pertemuan = ScoreSheet::MAX_ATTITUDE_MEETINGS;
    $angka = fn ($v, int $desimal = 2) => $v === null ? '' : number_format((float) $v, $desimal, ',', '');
    $ringkas = fn ($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $bulat = fn ($v) => $v === null ? '' : (string) (int) round((float) $v);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        @page { margin: 12mm 10mm; }
        .kop { text-align: left; margin-bottom: 8px; }
        .kop .title { font-size: 13px; font-weight: bold; }
        .kop .period { font-size: 11px; }
        table.ident td.label { width: 110px; }
        table.grid th, table.grid td { padding: 3px 4px; font-size: 8.5px; text-align: center; }
        table.grid td.name { text-align: left; width: 140px; font-size: 9px; }
        table.grid td.no { width: 20px; }
        table.grid td.predikat { width: 62px; }
        .tgl { font-weight: normal; font-size: 6.5px; }
        table.ket { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 9px; }
        table.ket td { vertical-align: top; padding-right: 16px; }
        table.ket .h { font-weight: bold; margin-bottom: 2px; }
    </style>
</head>
<body>
    @include('olah-nilai.partials.kop', ['judul' => 'REKAP NILAI RAPORT'])

    <table class="grid">
        <thead>
            <tr>
                <th rowspan="2">NO</th>
                <th rowspan="2">Nama Santri</th>
                <th colspan="{{ $pertemuan + 3 }}">NILAI SIKAP</th>
                <th colspan="4">NILAI AKADEMIK</th>
                <th rowspan="2">Nilai Akhir<br>Akademik<br>(NAK)</th>
                <th rowspan="2">Keterangan</th>
                <th rowspan="2">NAK<br>Perbaikan</th>
            </tr>
            <tr>
                @for ($i = 0; $i < $pertemuan; $i++)
                    @php $tgl = $sheet->dateLabel('meeting_dates', $i); @endphp
                    <th>{{ $i + 1 }}@if ($tgl)<br><span class="tgl">{{ $tgl }}</span>@endif</th>
                @endfor
                <th>MID</th>
                <th>Smstr</th>
                <th>Rata-<br>Rata</th>
                <th>NTH</th>
                <th>NUH</th>
                <th>MID</th>
                <th>Smstr</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $row)
                @php $totals = $row->attitude_meeting_totals; @endphp
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td class="name">{{ $row->student?->name ?? '-' }}</td>

                    {{-- Sikap: total tiap pertemuan (D+T+A), lalu ujian & rata-rata. --}}
                    @for ($m = 0; $m < $pertemuan; $m++)
                        <td>{{ isset($totals[$m]) ? (int) $totals[$m] : '' }}</td>
                    @endfor
                    <td>{{ $bulat($row->attitude_mid_total) }}</td>
                    <td>{{ $bulat($row->attitude_semester_total) }}</td>
                    <td class="bold">{{ $angka($row->attitude_average) }}</td>

                    <td>{{ $angka($row->assignment_average) }}</td>
                    <td>{{ $angka($row->quiz_average) }}</td>
                    <td>{{ $ringkas($row->mid_score) }}</td>
                    <td>{{ $ringkas($row->semester_score) }}</td>

                    <td class="bold">{{ $angka($row->academic_computed) }}</td>
                    <td class="predikat">{{ OlahNilaiPredikat::labelFor($row->academic_computed) ?? '' }}</td>
                    {{-- Kolom perbaikan hanya terisi bila guru memang mengoreksi. --}}
                    <td>{{ $angka($row->academic_override, 1) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $pertemuan + 11 }}">Belum ada santri pada lembar ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="ket">
        <tr>
            <td style="width: 34%;">
                <div class="h">Nilai Sikap</div>
                Rata-rata nilai harian, nilai saat MID, dan nilai saat semester.
                Tiap pertemuan = D + T + A; saat ujian A diganti J.
            </td>
            <td style="width: 33%;">
                <div class="h">Nilai Akhir Akademik (NAK)</div>
                Tugas Harian {{ $sheet->weight_assignment }}% +
                Ulangan Harian {{ $sheet->weight_quiz }}% +
                MID {{ $sheet->weight_mid }}% +
                Semester {{ $sheet->weight_semester }}%
                <div style="margin-top: 5px;">
                    Kolom <span class="bold">NAK Perbaikan</span> dipakai bila nilai akademik dikoreksi;
                    nilai itulah yang dipakai pada rapot.
                </div>
            </td>
            <td style="width: 33%;">
                <div class="h">Keterangan Interval Nilai Akademik</div>
                <table class="legend">
                    <tr><th>Interval</th><th>Predikat</th></tr>
                    @foreach (OlahNilaiPredikat::legend() as $range => $label)
                        <tr><td class="center">{{ $range }}</td><td>{{ $label }}</td></tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
