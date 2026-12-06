<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 10mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #111; line-height: 1.3; }
        .kop { text-align: center; margin-bottom: 10px; }
        .kop .t1 { font-size: 11px; font-weight: bold; text-transform: uppercase; }
        .kop .t2 { font-size: 10px; font-weight: bold; margin-top: 2px; }
        .kop .t3 { font-size: 9px; margin-top: 2px; }
        .group-title {
            font-size: 9.5px; font-weight: bold; margin: 10px 0 4px;
            padding: 3px 6px; background: #eefbf3; border-left: 3px solid #166534;
        }
        table.leger { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.leger th, table.leger td { border: 1px solid #333; padding: 3px 4px; vertical-align: top; }
        table.leger th { background: #e5e7eb; text-align: center; font-weight: bold; font-size: 8px; }
        table.leger th.h-tahsin { background: #fef08a; }
        table.leger th.h-tahfidz { background: #bbf7d0; }
        .c { text-align: center; }
        .nowrap { white-space: nowrap; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    @forelse ($groups as $group)
        <div class="{{ ! $loop->last ? 'page-break' : '' }}">
            <div class="kop">
                <div class="t1">REKAPITULASI NILAI KELAS QUR'AN — KUTTAB BAITUL IZZAH</div>
                <div class="t2">SEMESTER {{ $semesterLabel }} · TAHUN PELAJARAN {{ $academicYear }}</div>
                <div class="t3">Guru Al-Qur'an: {{ $group['teacher_name'] }}{{ $group['halaqahs']->isNotEmpty() ? ' (Halaqah: ' . $group['halaqahs']->implode(', ') . ')' : '' }}</div>
            </div>

            <table class="leger">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 20px;">NO</th>
                        <th rowspan="2" style="width: 46px;">NIS</th>
                        <th rowspan="2" style="width: 95px;">NAMA SANTRI</th>
                        <th rowspan="2" style="width: 115px;">DESKRIPSI ADAB</th>
                        <th colspan="5" class="h-tahsin">TAHSIN</th>
                        <th colspan="5" class="h-tahfidz">TAHFIDZ</th>
                    </tr>
                    <tr>
                        <th class="h-tahsin" style="width: 65px;">Target</th>
                        <th class="h-tahsin" style="width: 65px;">Capaian</th>
                        <th class="h-tahsin" style="width: 28px;">Nilai</th>
                        <th class="h-tahsin" style="width: 50px;">Ket.</th>
                        <th class="h-tahsin">Catatan</th>
                        <th class="h-tahfidz" style="width: 65px;">Target</th>
                        <th class="h-tahfidz" style="width: 65px;">Pencapaian</th>
                        <th class="h-tahfidz" style="width: 52px;">Status</th>
                        <th class="h-tahfidz" style="width: 110px;">Surah Setoran</th>
                        <th class="h-tahfidz">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['rows'] as $i => $row)
                        @php
                            $filledSurahs = collect($row['surahs'])
                                ->filter(fn ($s) => filled($s['surah']))
                                ->map(fn ($s) => $s['surah'] . ($s['score'] !== null ? ' (' . $s['score'] . ')' : ''))
                                ->implode(', ');
                        @endphp
                        <tr>
                            <td class="c">{{ $i + 1 }}</td>
                            <td class="c nowrap">{{ $row['student']->nis ?? '-' }}</td>
                            <td>
                                <strong>{{ $row['student']->name }}</strong>
                                @if ($row['kuttab_label'] !== '-')
                                    <div style="color: #555;">{{ $row['kuttab_label'] }}</div>
                                @endif
                            </td>
                            <td>{{ $row['adab_note'] ?: '-' }}</td>
                            <td>{{ $row['tahsin_target'] ?: '-' }}</td>
                            <td>{{ $row['tahsin_achievement'] ?: '-' }}</td>
                            <td class="c"><strong>{{ $row['tahsin_score'] ?? '-' }}</strong></td>
                            <td class="c">{{ $row['tahsin_predikat'] ?: '-' }}</td>
                            <td>{{ $row['tahsin_note'] ?: '-' }}</td>
                            <td>{{ $row['tahfidz_target'] ?: '-' }}</td>
                            <td>{{ $row['tahfidz_achievement'] ?: '-' }}</td>
                            <td class="c">{{ $statusOptions[$row['tahfidz_status']] ?? '-' }}</td>
                            <td>{{ $filledSurahs ?: '-' }}</td>
                            <td>{{ $row['tahfidz_note'] ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="c" style="margin-top: 40px;">Belum ada data leger untuk dicetak.</p>
    @endforelse
</body>
</html>
