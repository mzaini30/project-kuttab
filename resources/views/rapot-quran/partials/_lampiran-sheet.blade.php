<div class="kop">
    <div class="t1">LAMPIRAN LAPORAN HASIL BELAJAR KELAS QUR'AN</div>
    <div class="t2">KUTTAB BAITUL IZZAH</div>
    <div class="t3">SEMESTER {{ $sheet['semesterLabel'] }}</div>
    <div class="t3">TAHUN PELAJARAN {{ $sheet['academicYear'] }}</div>
    <div class="t4">TAHFIDZUL QUR'AN{{ $sheet['juz'] ? ' — JUZ ' . $sheet['juz'] : '' }}</div>
</div>

<table class="ident">
    <tr><td class="lbl-sm">NAMA</td><td class="col">:</td><td class="bold">{{ $sheet['student']->name }}</td></tr>
    <tr><td class="lbl-sm">NIS</td><td class="col">:</td><td>{{ $sheet['student']->nis ?? '-' }}</td></tr>
    <tr><td class="lbl-sm">KUTTAB</td><td class="col">:</td><td>{{ $sheet['student']->kuttab ?? '-' }}</td></tr>
</table>

<table class="grid grid-compact">
    <thead>
        <tr>
            <th style="width: 36px;">NO</th>
            <th>{{ $sheet['juz'] && $sheet['juz'] <= 28 ? 'Halaman' : 'Nama Surah' }}</th>
            <th style="width: 72px;">Nilai</th>
            <th style="width: 130px;">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($sheet['details'] as $idx => $d)
            <tr>
                <td class="c">{{ $idx + 1 }}</td>
                <td class="c">{{ $d->surah }}</td>
                <td class="c">{{ $d->score ?? '-' }}</td>
                <td class="c">{{ $d->predikat_label ?? '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="c">Belum ada nilai yang diisi.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<table class="ttd">
    <tr>
        <td style="width: 55%;"></td>
        <td style="width: 45%;">
            <div>Samarinda, {{ $tanggal }}</div>
            <div>Guru Al Qur'an</div>
            <div class="space"></div>
            <div class="bold">{{ $sheet['teacher']?->name ?? '(...........................)' }}</div>
            @if ($sheet['teacher']?->nip)
                <div>NITP. {{ $sheet['teacher']->nip }}</div>
            @endif
        </td>
    </tr>
</table>
