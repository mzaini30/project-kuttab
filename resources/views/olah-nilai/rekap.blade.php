@php
    use App\Support\OlahNilaiPredikat;

    /** @var \App\Models\ScoreSheet $sheet */
    /** @var \Illuminate\Support\Collection<int, \App\Models\ScoreSheetStudent> $rows */
    $nilai = fn ($v) => $v === null ? '-' : number_format((float) $v, 2);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        @page { margin: 14mm 12mm; }
        table.grid th, table.grid td { padding: 3px 4px; font-size: 9.5px; }
        table.grid td.name { width: 150px; }
    </style>
</head>
<body>
    @include('raport.partials.kop', ['title' => 'REKAP NILAI RAPORT', 'report' => $sheet])

    <table class="ident">
        <tr><td class="label">Mata Pelajaran</td><td class="colon">:</td><td class="bold">{{ $sheet->subject?->name ?? '-' }}</td></tr>
        <tr><td class="label">Pengampu</td><td class="colon">:</td><td>{{ $sheet->tutor?->name ?? '-' }}</td></tr>
        <tr><td class="label">Kelas / Rombel</td><td class="colon">:</td><td>{{ $sheet->rombel?->name ?? '-' }}</td></tr>
    </table>

    @php
        $tglTugas = collect($sheet->assignment_dates ?? [])
            ->map(fn ($row, $i) => $sheet->dateLabel('assignment_dates', $i))
            ->filter()->values();
        $tglUlangan = collect($sheet->quiz_dates ?? [])
            ->map(fn ($row, $i) => $sheet->dateLabel('quiz_dates', $i))
            ->filter()->values();
    @endphp
    @if ($tglTugas->isNotEmpty() || $tglUlangan->isNotEmpty())
        <table class="ident">
            @if ($tglTugas->isNotEmpty())
                <tr><td class="label">Tanggal Tugas</td><td class="colon">:</td><td>{{ $tglTugas->implode(' · ') }}</td></tr>
            @endif
            @if ($tglUlangan->isNotEmpty())
                <tr><td class="label">Tanggal Ulangan</td><td class="colon">:</td><td>{{ $tglUlangan->implode(' · ') }}</td></tr>
            @endif
        </table>
    @endif

    <table class="grid">
        <thead>
            <tr>
                <th rowspan="2">NO</th>
                <th rowspan="2">Nama Santri</th>
                <th colspan="{{ \App\Models\ScoreSheet::MAX_ATTITUDE_MEETINGS + 3 }}">NILAI SIKAP</th>
                <th colspan="4">NILAI AKADEMIK</th>
                <th rowspan="2">NAK</th>
                <th rowspan="2">Predikat</th>
            </tr>
            <tr>
                @for ($i = 1; $i <= \App\Models\ScoreSheet::MAX_ATTITUDE_MEETINGS; $i++)
                    @php $tgl = $sheet->dateLabel('meeting_dates', $i - 1); @endphp
                    <th>{{ $i }}@if ($tgl)<br><span style="font-weight: normal; font-size: 7.5px;">{{ $tgl }}</span>@endif</th>
                @endfor
                <th>MID</th>
                <th>Smt</th>
                <th>Rata</th>
                <th>NTH</th>
                <th>NUH</th>
                <th>MID</th>
                <th>Smt</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $row)
                @php $totals = $row->attitude_meeting_totals; @endphp
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td class="name">{{ $row->student?->name ?? '-' }}</td>
                    @for ($m = 0; $m < \App\Models\ScoreSheet::MAX_ATTITUDE_MEETINGS; $m++)
                        <td class="c">{{ isset($totals[$m]) ? (int) $totals[$m] : '' }}</td>
                    @endfor
                    <td class="c">{{ $row->attitude_mid_total !== null ? (int) $row->attitude_mid_total : '' }}</td>
                    <td class="c">{{ $row->attitude_semester_total !== null ? (int) $row->attitude_semester_total : '' }}</td>
                    <td class="c bold">{{ $nilai($row->attitude_average) }}</td>
                    <td class="c">{{ $nilai($row->assignment_average) }}</td>
                    <td class="c">{{ $nilai($row->quiz_average) }}</td>
                    <td class="c">{{ $nilai($row->mid_score) }}</td>
                    <td class="c">{{ $nilai($row->semester_score) }}</td>
                    <td class="c bold">{{ $nilai($row->academic_final) }}</td>
                    <td class="c">{{ $row->academic_predikat ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ \App\Models\ScoreSheet::MAX_ATTITUDE_MEETINGS + 9 }}" class="c">Belum ada santri pada lembar ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table style="width: 100%; margin-top: 10px; border-collapse: collapse;">
        <tr>
            <td style="width: 45%; vertical-align: top; padding-right: 12px;">
                <div class="bold" style="margin-bottom: 4px;">Keterangan Interval Nilai Akademik</div>
                <table class="legend">
                    <tr><th>Interval</th><th>Predikat</th></tr>
                    @foreach (OlahNilaiPredikat::legend() as $range => $label)
                        <tr><td class="center">{{ $range }}</td><td>{{ $label }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td style="width: 55%; vertical-align: top;">
                <div class="box" style="margin-top: 0;">
                    <div class="h">Bobot Perhitungan</div>
                    <div>
                        Nilai Akhir Akademik (NAK) = Tugas Harian {{ $sheet->weight_assignment }}%
                        + Ulangan Harian {{ $sheet->weight_quiz }}%
                        + MID {{ $sheet->weight_mid }}%
                        + Semester {{ $sheet->weight_semester }}%.<br>
                        Nilai Rapot = Rata-rata Sikap {{ $sheet->weight_attitude }}% + NAK {{ $sheet->weight_academic }}%.<br>
                        Nilai sikap tiap pertemuan = Kedisiplinan + Ketertiban + Keaktifan (tiap aspek 20/25/30);
                        saat ujian Keaktifan diganti Kejujuran.
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
