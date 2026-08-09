@php
    /** @var \App\Models\BboActivity $activity */
    /** @var \Illuminate\Support\Collection<int, \App\Models\BboReport> $reports */

    $tasks = $activity->tasks;
    // Kolom bagian B dan sub-bagian "Belajar Bersama" di bagian C mengikuti
    // daftar yang sama, persis seperti lembar aslinya.
    $lebarKolom = count($tasks) > 0 ? round(100 / count($tasks), 2) : 100;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        @page { margin: 14mm 13mm; }
        body { font-size: 11px; }

        .kop .title { font-size: 15px; }
        .kop .period { color: #b91c1c; font-weight: bold; }
        .kop .kelas { font-weight: bold; margin-top: 2px; }
        .kop .mapel { font-style: italic; color: #b91c1c; font-size: 10.5px; }

        h2.bagian {
            font-size: 11.5px;
            font-weight: bold;
            text-decoration: underline;
            margin: 12px 0 6px;
        }

        ol.pembiasaan { margin: 0 0 4px 16px; padding: 0; }
        ol.pembiasaan > li { margin-bottom: 7px; }
        ol.pembiasaan .judul { font-weight: bold; display: block; }
        ol.pembiasaan .isi { display: block; }

        table.tugas { width: 100%; border-collapse: collapse; }
        table.tugas th, table.tugas td { border: 1px solid #333; padding: 6px 7px; vertical-align: top; }
        table.tugas th { background: #fff; text-align: center; color: #b91c1c; font-size: 11px; }
        table.tugas td { height: 220px; }
        /* Butir dirender manual, bukan <ol>, karena satu kolom bisa memuat
           campuran judul, kotak centang, dan tugas bernomor. */
        .butir { margin-bottom: 4px; padding-left: 15px; text-indent: -15px; }
        .butir.teks { padding-left: 0; text-indent: 0; }

        .penutup { margin-top: 10px; font-weight: bold; font-size: 10.5px; }
        .penutup .tanggal { color: #b91c1c; }

        table.catatan { width: 100%; border-collapse: collapse; }
        table.catatan th, table.catatan td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
        table.catatan th { text-align: center; font-size: 10.5px; }
        table.catatan td { height: 300px; }
        table.catatan .sub { font-weight: bold; text-decoration: underline; font-size: 10px; margin-bottom: 2px; }
        table.catatan .sub + .isi { margin-bottom: 12px; min-height: 46px; }
        .isi { white-space: pre-line; }

        .saran { margin-top: 12px; }
        .saran .garis { border-bottom: 1px solid #666; height: 20px; }

        .ttd-ortu { width: 100%; margin-top: 26px; border-collapse: collapse; }
        .ttd-ortu td { text-align: center; font-size: 11px; width: 50%; }
        .ttd-ortu .nama { margin-top: 52px; }
    </style>
</head>
<body>
@foreach ($reports as $report)
    @php $santri = $report->student; @endphp

    <div class="kop">
        @if (is_file(public_path('logo.png')))
            {{-- Lebar dibiarkan mengikuti rasio agar logo tidak gepeng. --}}
            <img src="{{ public_path('logo.png') }}" alt="Logo" style="height: 46px; margin-bottom: 2px;">
        @endif
        <div class="title">{{ $activity->title ?: 'Belajar Bersama Orangtua' }}</div>
        <div class="sub">KUTTAB BAITUL IZZAH</div>
        <div class="period">{{ $activity->period_label }}</div>
        <div class="kelas">{{ $activity->class_label }}</div>
        @if (filled($activity->subject_line))
            <div class="mapel">(Mapel {{ $activity->subject_line }})</div>
        @endif
    </div>

    <h2 class="bagian">A. Bentuk Kegiatan Bersama Orangtua:</h2>
    <ol class="pembiasaan">
        @foreach (\App\Models\BboActivity::PEMBIASAAN as $i => $poin)
            {{-- Poin Tahsin menyebut nama ananda beserta targetnya sendiri. --}}
            <li><span class="judul">{{ $poin['judul'] }}</span><span
                    class="isi">{{ $i === 1 ? $report->pembiasaanTahsin() : $poin['isi'] }}</span></li>
        @endforeach
    </ol>

    <h2 class="bagian">B. Catatan Ustadz Ustadzah:</h2>
    @if ($tasks->isEmpty())
        <table class="tugas">
            <tr><td class="center" style="height: 120px; color: #777;">Belum ada tugas yang dicatat.</td></tr>
        </table>
    @else
        <table class="tugas">
            <tr>
                @foreach ($tasks as $task)
                    <th style="width: {{ $lebarKolom }}%">{{ $task->heading }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach ($tasks as $task)
                    <td>
                        @foreach ($task->items() as $butir)
                            <div class="butir {{ $butir['tipe'] }}">@switch($butir['tipe'])
                                @case('nomor'){{ $butir['nomor'] }}. @break
                                @case('centang')&#9744; @break
                            @endswitch{{ $butir['teks'] }}</div>
                        @endforeach
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <p class="penutup">
        Orangtua diminta untuk menuliskan laporan di kolom C terkait tugas-tugas yang diberikan
        (apakah sudah dijalankan atau belum, apakah ada kendala, beri komentar dan saran)
        @if ($activity->due_on)
            dan dimohon untuk mengembalikan lembar BBO ini pada hari
            <span class="tanggal">{{ $activity->due_on->translatedFormat('l, j F Y') }}</span>.
        @else
            dan dimohon untuk mengembalikan lembar BBO ini tepat waktu.
        @endif
    </p>

    <div style="page-break-after: always;"></div>

    <h2 class="bagian">C. Catatan Orang Tua</h2>
    <table class="catatan">
        <tr>
            <th colspan="4">Catatan</th>
        </tr>
        <tr>
            <th style="width: 22%">Sholat 5 Waktu</th>
            <th style="width: 26%">Tahsin &amp; Muroja'ah/Ziyadah</th>
            <th style="width: 22%">Adab Keseharian</th>
            <th style="width: 30%">Belajar Bersama &amp; Dialog Iman</th>
        </tr>
        <tr>
            <td><div class="isi">{{ $report->note_sholat }}</div></td>
            <td><div class="isi">{{ $report->note_tahsin }}</div></td>
            <td><div class="isi">{{ $report->note_adab }}</div></td>
            <td>
                {{-- Catatan yang sudah diketik tampil lebih dulu; sub-judul di
                     bawahnya tetap menyisakan ruang tulis tangan per mapel. --}}
                @if (filled($report->note_learning))
                    <div class="isi" style="margin-bottom: 8px;">{{ $report->note_learning }}</div>
                @endif
                @foreach ($tasks as $task)
                    <div class="sub">{{ $task->heading }}</div>
                    <div class="isi"></div>
                @endforeach
            </td>
        </tr>
    </table>

    <div class="saran">
        Saran :
        <div class="garis"></div>
        <div class="garis"></div>
    </div>

    <table class="ttd-ortu">
        <tr>
            <td>Ayah</td>
            <td>Ibu</td>
        </tr>
        <tr>
            <td class="nama">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</td>
            <td class="nama">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</td>
        </tr>
    </table>

    @if (! $loop->last)
        <div style="page-break-after: always;"></div>
    @endif
@endforeach
</body>
</html>
