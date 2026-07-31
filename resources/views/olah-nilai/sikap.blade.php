@php
    use App\Models\ScoreSheet;

    /** @var ScoreSheet $sheet */
    /** @var \Illuminate\Support\Collection<int, \App\Models\ScoreSheetStudent> $rows */
    $pertemuan = ScoreSheet::MAX_ATTITUDE_MEETINGS;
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
        table.grid th, table.grid td { padding: 2px 3px; font-size: 8px; text-align: center; }
        table.grid td.name { text-align: left; width: 118px; font-size: 8.5px; }
        table.grid td.no { width: 18px; }
        table.grid th.grup { font-size: 9px; }
        .tgl { font-weight: normal; font-size: 6.5px; }
        table.ket { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 8.5px; }
        table.ket td { vertical-align: top; padding-right: 14px; }
        table.ket .h { font-weight: bold; margin-bottom: 2px; }
    </style>
</head>
<body>
    @include('olah-nilai.partials.kop', ['judul' => 'DAFTAR NILAI SIKAP SANTRI'])

    <table class="grid">
        <thead>
            <tr>
                <th rowspan="3">NO</th>
                <th rowspan="3">Nama Santri</th>
                <th class="grup" colspan="{{ $pertemuan * 3 }}">Nilai Sikap Harian</th>
                <th class="grup" colspan="6">Nilai Sikap Ujian</th>
            </tr>
            <tr>
                @for ($i = 0; $i < $pertemuan; $i++)
                    @php $tgl = $sheet->dateLabel('meeting_dates', $i); @endphp
                    <th colspan="3">
                        {{ $i + 1 }}
                        @if ($tgl)<br><span class="tgl">{{ $tgl }}</span>@endif
                    </th>
                @endfor
                <th colspan="3">Mid</th>
                <th colspan="3">Semester</th>
            </tr>
            <tr>
                @for ($i = 0; $i < $pertemuan; $i++)
                    <th>D</th><th>T</th><th>A</th>
                @endfor
                <th>D</th><th>T</th><th>J</th>
                <th>D</th><th>T</th><th>J</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td class="name">{{ $row->student?->name ?? '-' }}</td>

                    @for ($m = 0; $m < $pertemuan; $m++)
                        @php $a = $row->meetingAspects($m); @endphp
                        <td>{{ $a['d'] ?? '' }}</td>
                        <td>{{ $a['t'] ?? '' }}</td>
                        <td>{{ $a['a'] ?? '' }}</td>
                    @endfor

                    @foreach ([$row->attitude_mid, $row->attitude_semester] as $ujian)
                        <td>{{ $ujian['d'] ?? '' }}</td>
                        <td>{{ $ujian['t'] ?? '' }}</td>
                        <td>{{ $ujian['j'] ?? '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ $pertemuan * 3 + 8 }}">Belum ada santri pada lembar ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- Keterangan penilaian, disalin dari catatan pada sheet Sikap. --}}
    <table class="ket">
        <tr>
            <td style="width: 26%;">
                <div class="h">Nilai Sikap adalah akumulasi dari aspek:</div>
                D = Kedisiplinan<br>
                T = Ketertiban<br>
                A = Keaktifan<br>
                J = Kejujuran<br>
                <br>
                Nilai untuk setiap aspek 20, 25, atau 30.
            </td>
            <td style="width: 25%;">
                <div class="h">Nilai Kedisiplinan</div>
                1. Mengerjakan tugas<br>
                2. Kelengkapan alat belajar<br>
                Jika keduanya terpenuhi = 30<br>
                Jika salah satu terpenuhi = 25<br>
                Jika belum terpenuhi = 20
            </td>
            <td style="width: 24%;">
                <div class="h">Nilai Ketertiban</div>
                1. Menjaga adab tanpa diingatkan = 30<br>
                2. Menjaga adab diingatkan 1&ndash;2 kali = 25<br>
                3. Menjaga adab 3x lebih diingatkan = 20
                <div class="h" style="margin-top: 6px;">Nilai Keaktifan</div>
                1. Aktif bertanya<br>
                2. Aktif menjawab pertanyaan<br>
                Keduanya = 30 &middot; salah satu = 25 &middot; belum = 20
            </td>
            <td style="width: 25%;">
                <div class="h">Nilai Kejujuran</div>
                Khusus saat ujian, Keaktifan tidak ada &mdash; diganti Kejujuran.<br>
                1. Mengerjakan secara mandiri = 30<br>
                2. Mengerjakan dengan bertanya pada guru = 25<br>
                3. Mengerjakan bertanya/melihat pekerjaan teman = 20
            </td>
        </tr>
    </table>
</body>
</html>
