<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Leger Akademik — Kuttab Baitul Izzah</title>
    @include('partials.brand-head')
    <style>
        :root { color-scheme: light; }
        body { font-family: system-ui, sans-serif; background: #f7f6f1; color: #1c1a15; margin: 0; padding: 24px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        .sub { color: #57534e; font-size: 13px; margin: 0 0 20px; }
        .filters { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; background: #fff; border: 1px solid #e3e0d8; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; }
        .filters label { font-size: 12px; font-weight: 600; display: block; margin-bottom: 4px; }
        .filters select { padding: 7px 10px; border: 1px solid #d6d3d1; border-radius: 7px; font: inherit; min-width: 160px; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; border: 1px solid #1d4ed8; background: #1d4ed8; color: #fff; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn:hover { background: #1e40af; }
        .group { background: #fff; border: 1px solid #e3e0d8; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px; overflow-x: auto; }
        .group h2 { font-size: 15px; margin: 0 0 10px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #d6d3d1; padding: 5px 6px; text-align: center; }
        th { background: #f4f2ec; }
        td.nama, td.label { text-align: left; }
        tr.stat td { background: #f7f6f1; font-weight: 600; }
        .cat-head th { background: #eceadf; font-size: 11px; }
        .empty { color: #57534e; font-size: 13px; }
    </style>
</head>
<body>
    <h1>Leger Akademik</h1>
    <p class="sub">Rekap nilai semester per rombel — format Leger (sama dengan lembar Leger 2A).</p>

    <form class="filters" method="get" action="">
        <div>
            <label for="tahun_ajaran">Tahun Ajaran</label>
            <select name="tahun_ajaran" id="tahun_ajaran" onchange="this.form.submit()">
                @foreach ($academicYears as $year)
                    <option value="{{ $year }}" @selected($year === $academicYear)>{{ $year }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="semester">Semester</label>
            <select name="semester" id="semester" onchange="this.form.submit()">
                <option value="1" @selected($semester === 1)>Ganjil</option>
                <option value="2" @selected($semester === 2)>Genap</option>
            </select>
        </div>
        <div>
            <label for="rombel">Rombel</label>
            <select name="rombel" id="rombel" onchange="this.form.submit()">
                <option value="">Semua Rombel</option>
                @foreach ($rombels as $rombel)
                    <option value="{{ $rombel->id }}" @selected($rombelId === $rombel->id)>{{ $rombel->name }} ({{ $rombel->academic_year }})</option>
                @endforeach
            </select>
        </div>
        <a class="btn" target="_blank"
           href="{{ route('rapot-akademik.leger.cetak', ['tahun_ajaran' => $academicYear, 'semester' => $semester] + ($rombelId ? ['rombel' => $rombelId] : [])) }}">
            Cetak Leger (PDF)
        </a>
    </form>

    @forelse ($groups as $group)
        <div class="group">
            <h2>{{ $group['rombel']->name }} <span style="font-weight: 400; color: #57534e;">({{ $group['rombel']->academic_year }})</span></h2>
            <table>
                <thead>
                    <tr class="cat-head">
                        <th rowspan="2">NO</th>
                        <th rowspan="2">NIS</th>
                        <th rowspan="2">Nama</th>
                        @php
                            $catSpans = [];
                            foreach ($group['columns'] as $col) {
                                $catSpans[$col['category']] = ($catSpans[$col['category']] ?? 0) + 1;
                            }
                        @endphp
                        @foreach ($catSpans as $cat => $span)
                            <th colspan="{{ $span }}">{{ strtoupper($cat) }}</th>
                        @endforeach
                        <th rowspan="2">Jumlah</th>
                        <th rowspan="2">Rata-rata</th>
                        <th rowspan="2">Peringkat</th>
                        <th colspan="3" rowspan="2">Kehadiran (S/I/A)</th>
                    </tr>
                    <tr>
                        @foreach ($group['columns'] as $col)
                            <th>{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['rows'] as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $row['student']->nis ?? '-' }}</td>
                            <td class="nama">{{ $row['student']->name }}</td>
                            @foreach ($row['scores'] as $score)
                                <td>{{ $score !== null ? number_format($score, 2, ',', '') : '-' }}</td>
                            @endforeach
                            <td><strong>{{ $row['total'] !== null ? number_format($row['total'], 2, ',', '') : '-' }}</strong></td>
                            <td><strong>{{ $row['avg'] !== null ? number_format($row['avg'], 2, ',', '') : '-' }}</strong></td>
                            <td>{{ $row['rank'] ?? '-' }}</td>
                            <td>{{ $row['sick'] }}</td>
                            <td>{{ $row['permit'] }}</td>
                            <td>{{ $row['absent'] }}</td>
                        </tr>
                    @endforeach
                    @foreach (['avg' => 'Rata-rata Kelas', 'min' => 'Nilai Terendah', 'max' => 'Nilai Tertinggi'] as $key => $label)
                        <tr class="stat">
                            <td colspan="3" class="label">{{ $label }}</td>
                            @foreach ($group['stats'] as $s)
                                <td>{{ $s[$key] !== null ? number_format($s[$key], 2, ',', '') : '-' }}</td>
                            @endforeach
                            <td>{{ $key === 'avg' ? ($group['stats']->first()['total_avg'] !== null ? number_format($group['stats']->first()['total_avg'], 2, ',', '') : '-') : '-' }}</td>
                            <td>{{ $key === 'avg' ? ($group['stats']->first()['avg_avg'] !== null ? number_format($group['stats']->first()['avg_avg'], 2, ',', '') : '-') : '-' }}</td>
                            <td colspan="4"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="empty">Belum ada data leger akademik untuk periode ini.</p>
    @endforelse
</body>
</html>
