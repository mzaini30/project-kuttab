<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 10mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; margin: 0; }
        .kop { text-align: center; margin-bottom: 8px; }
        .kop .t1 { font-size: 13px; font-weight: bold; text-transform: uppercase; }
        .kop .t2 { font-size: 12px; font-weight: bold; margin-top: 2px; }
        .kop .t3 { font-size: 10px; font-style: italic; font-weight: bold; margin-top: 2px; }
        .kop .t4 { font-size: 9px; margin-top: 2px; }

        table.leger { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.leger th, table.leger td { border: 1px solid #333; padding: 2.5px 4px; vertical-align: middle; }
        table.leger th { background: #e5e7eb; font-weight: bold; text-align: center; font-size: 8px; }
        table.leger th.cat { background: #d8d5c8; }
        .c { text-align: center; }
        .nowrap { white-space: nowrap; }
        .page-break { page-break-after: always; }

        table.stat td { font-weight: bold; background: #f2f2f2; }
        .stat-label { text-align: right; font-weight: bold; }

        .ttd { width: 100%; margin-top: 18px; }
        .ttd td { text-align: center; vertical-align: top; padding: 0 12px; }
        .ttd .space { height: 34px; }
        .bold { font-weight: bold; }
    </style>
</head>
<body>
    @forelse ($groups as $i => $group)
        <div class="{{ $loop->last ? '' : 'page-break' }}">
            <div class="kop">
                <div class="t1">Leger Nilai Semester {{ $semesterLabel }} {{ $academicYear }}</div>
                <div class="t2">{{ strtoupper($group['rombel']->name) }}</div>
                <div class="t3">Kuttab Baitul Izzah</div>
                <div class="t4">Samarinda, {{ $tanggal }}</div>
            </div>

            <table class="leger">
                <thead>
                    <tr>
                        <th rowspan="2" class="c" style="width: 20px;">NO</th>
                        <th rowspan="2" class="c" style="width: 44px;">NIS</th>
                        <th rowspan="2" style="width: 120px;">Nama</th>
                        @php
                            $catSpans = [];
                            foreach ($group['columns'] as $col) {
                                $catSpans[$col['category']] = ($catSpans[$col['category']] ?? 0) + 1;
                            }
                        @endphp
                        @foreach ($catSpans as $cat => $span)
                            <th colspan="{{ $span }}" class="cat">{{ strtoupper($cat) }}</th>
                        @endforeach
                        <th rowspan="2" class="c" style="width: 44px;">Jumlah</th>
                        <th rowspan="2" class="c" style="width: 44px;">Rata-rata</th>
                        <th rowspan="2" class="c" style="width: 40px;">Peringkat</th>
                        <th colspan="3" rowspan="2" class="cat" style="width: 60px;">Kehadiran</th>
                    </tr>
                    <tr>
                        @foreach ($group['columns'] as $col)
                            <th style="width: 44px;">{{ $col['label'] }}</th>
                        @endforeach
                        @foreach (['S', 'I', 'A'] as $k)
                            <th style="width: 18px;">{{ $k }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['rows'] as $n => $row)
                        <tr>
                            <td class="c">{{ $n + 1 }}</td>
                            <td class="c nowrap">{{ $row['student']->nis ?? '-' }}</td>
                            <td><strong>{{ $row['student']->name }}</strong></td>
                            @foreach ($row['scores'] as $score)
                                <td class="c">{{ $score !== null ? number_format($score, 2, ',', '') : '-' }}</td>
                            @endforeach
                            <td class="c"><strong>{{ $row['total'] !== null ? number_format($row['total'], 2, ',', '') : '-' }}</strong></td>
                            <td class="c"><strong>{{ $row['avg'] !== null ? number_format($row['avg'], 2, ',', '') : '-' }}</strong></td>
                            <td class="c">{{ $row['rank'] ?? '-' }}</td>
                            <td class="c">{{ $row['sick'] }}</td>
                            <td class="c">{{ $row['permit'] }}</td>
                            <td class="c">{{ $row['absent'] }}</td>
                        </tr>
                    @endforeach

                    @foreach ([
                        ['avg', 'total_avg', 'avg_avg', 'Rata-rata Kelas'],
                        ['min', 'total_min', 'avg_min', 'Nilai Terendah'],
                        ['max', 'total_max', 'avg_max', 'Nilai Tertinggi'],
                    ] as [$key, $tKey, $aKey, $label])
                        @php
                            $first = $group['stats']->first();
                        @endphp
                        <tr class="stat">
                            <td colspan="3" class="stat-label">{{ $label }}</td>
                            @foreach ($group['stats'] as $s)
                                <td class="c">{{ $s[$key] !== null ? number_format($s[$key], 2, ',', '') : '-' }}</td>
                            @endforeach
                            <td class="c">{{ $first[$tKey] !== null ? number_format($first[$tKey], 2, ',', '') : '-' }}</td>
                            <td class="c">{{ $first[$aKey] !== null ? number_format($first[$aKey], 2, ',', '') : '-' }}</td>
                            <td colspan="4"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="ttd">
                <tr>
                    <td style="width: 50%;">
                        <div>Mengetahui,</div>
                        <div>Kepala Kuttab Baitul Izzah</div>
                        <div class="space"></div>
                        <div class="bold">{{ $group['principal']?->name ?? '(...........................)' }}</div>
                        <div>{{ $group['principal']?->nip ? 'NITP. '.preg_replace('/^NITP\.?\s*/i', '', $group['principal']->nip) : '' }}</div>
                    </td>
                    <td style="width: 50%;">
                        <div>Samarinda, {{ $tanggal }}</div>
                        <div>Wali Kelas</div>
                        <div class="space"></div>
                        <div class="bold">{{ $group['wali']?->name ?? '(...........................)' }}</div>
                        <div>{{ $group['wali']?->nip ? 'NITP. '.preg_replace('/^NITP\.?\s*/i', '', $group['wali']->nip) : '' }}</div>
                    </td>
                </tr>
            </table>
        </div>
    @empty
        <p style="text-align: center; margin-top: 60px;">Belum ada data leger untuk dicetak.</p>
    @endforelse
</body>
</html>
