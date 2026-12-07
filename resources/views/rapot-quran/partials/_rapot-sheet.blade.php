<div class="kop">
    <div class="t1">LAPORAN HASIL BELAJAR KELAS QUR'AN</div>
    <div class="t2">KUTTAB BAITUL IZZAH</div>
    <div class="t3">SEMESTER {{ $sheet['semesterLabel'] }}</div>
    <div class="t3">TAHUN PELAJARAN {{ $sheet['academicYear'] }}</div>
</div>

<table class="ident">
    <tr><td class="lbl">NAMA SANTRI</td><td class="col">:</td><td class="bold">{{ $sheet['student']->name }}</td></tr>
    <tr><td class="lbl">NIS</td><td class="col">:</td><td>{{ $sheet['student']->nis ?? '-' }}</td></tr>
    <tr><td class="lbl">KUTTAB</td><td class="col">:</td><td>{{ $sheet['kuttabLabel'] }}</td></tr>
</table>

<table class="grid">
    <thead>
        <tr>
            <th colspan="2" style="width: 24%;">ASPEK PENILAIAN</th>
            <th style="width: 14%;">TARGET</th>
            <th style="width: 15%;">PENCAPAIAN</th>
            <th style="width: 8%;">NILAI</th>
            <th style="width: 13%;">KETERANGAN</th>
            <th style="width: 26%;">CATATAN</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td colspan="2" class="c bold">ADAB</td>
            <td class="shade"></td>
            <td class="shade"></td>
            <td class="shade"></td>
            <td class="shade"></td>
            <td class="catatan">{{ $sheet['adabNote'] ?: '-' }}</td>
        </tr>
        <tr>
            <td colspan="2" class="c bold">TAHSIN</td>
            <td class="c">{{ $sheet['tahsinTarget'] ?: '-' }}</td>
            <td class="c">{{ $sheet['tahsinAchievement'] ?: '-' }}</td>
            <td class="c bold">{{ $sheet['tahsinScore'] ?? '-' }}</td>
            <td class="c">{{ $sheet['tahsinPredikat'] ?: '-' }}</td>
            <td class="catatan">{{ $sheet['tahsinNote'] ?: '-' }}</td>
        </tr>
        <tr>
            <td colspan="2" class="c bold">TAHFIDZ</td>
            <td class="c">{{ $sheet['tahfidz']?->target ?: '-' }}</td>
            <td class="c">{{ $sheet['tahfidz']?->achievement ?: '-' }}</td>
            <td colspan="2" class="c bold">{{ $sheet['tahfidz']?->status_label ?: '-' }}</td>
            <td class="catatan">{{ $sheet['tahfidz']?->note ?: '-' }}</td>
        </tr>
        @if (($sheet['separateSurahCount'] ?? 0) > 0)
            <tr>
                <td colspan="7" class="c" style="font-style: italic; font-size: 10px; color: #333;">
                    Rincian nilai hafalan ({{ $sheet['separateSurahCount'] }} surah) terlampir pada halaman tersendiri.
                </td>
            </tr>
        @else
            @foreach ($sheet['surahs'] as $idx => $s)
                <tr>
                    <td class="c" style="width: 24px;">{{ $idx + 1 }}</td>
                    <td>{{ $s->surah }}</td>
                    <td class="shade"></td>
                    <td class="shade"></td>
                    <td class="c">{{ $s->score ?? '-' }}</td>
                    <td class="c">{{ $s->predikat_label ?? '-' }}</td>
                    <td></td>
                </tr>
            @endforeach
        @endif
    </tbody>
</table>

<table class="ttd">
    <tr>
        <td style="width: 50%;">
            <div>&nbsp;</div>
            <div>Koordinator Qur'an</div>
            <div class="space"></div>
            <div class="bold">{{ $sheet['coordinator']?->name ?? '(...........................)' }}</div>
            <div>{{ $sheet['coordinatorNitp'] }}</div>
        </td>
        <td style="width: 50%;">
            <div>Samarinda, {{ $tanggal }}</div>
            <div>Guru Al Qur'an</div>
            <div class="space"></div>
            <div class="bold">{{ $sheet['teacher']?->name ?? '(...........................)' }}</div>
            <div>{{ $sheet['teacherNitp'] }}</div>
        </td>
    </tr>
</table>
