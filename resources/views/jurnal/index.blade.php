@php
    /** @var \App\Models\ScoreSheet $sheet */
    /** @var \Illuminate\Support\Collection<int, \App\Models\JournalEntry> $entries */
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('raport.partials.style')
    <style>
        @page { margin: 14mm 12mm; }
        .kop { text-align: center; margin-bottom: 8px; }
        table.ident { font-size: 10.5px; margin-bottom: 8px; }
        table.ident td { padding: 1px 0; }

        /* Lebar kolom mengikuti proporsi tabel pada berkas asli. */
        table.grid th, table.grid td { font-size: 9.5px; padding: 4px 5px; }
        table.grid th { font-size: 9.5px; }
        table.grid td.no { width: 8%; text-align: center; }
        table.grid td.tgl { width: 14%; }
        table.grid td.materi { width: 44%; }
        table.grid td.jenis { width: 14%; }
        table.grid td.absen { width: 20%; }
        table.grid td { height: 30px; }
        .kosong { color: #999; }
    </style>
</head>
<body>
    <div class="kop">
        @if (is_file(public_path('logo.png')))
            {{-- Lebar dibiarkan mengikuti rasio agar logo tidak gepeng. --}}
            <img src="{{ public_path('logo.png') }}" alt="Logo" style="height: 48px; margin-bottom: 4px;">
        @endif
        <div class="title">JURNAL PEMBELAJARAN KELAS IMAN KUTTAB BAITUL IZZAH</div>
        <div class="period">
            SEMESTER {{ strtoupper($sheet->semester_label) }} TP. {{ $sheet->academic_year }}
        </div>
    </div>
    <hr class="rule">

    <table class="ident">
        <tr>
            <td style="width: 34%;">NAMA ASATIDZAH : <b>{{ $sheet->tutor?->name ?? '..............................' }}</b></td>
            <td style="width: 36%;">MATA PELAJARAN : <b>{{ $sheet->subject?->name ?? '..............................' }}</b></td>
            <td style="width: 30%;">KUTTAB : <b>{{ $sheet->rombel?->name ?? '....................' }}</b></td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>Pertemuan</th>
                <th>Hari / Tanggal</th>
                <th>Judul / Poin Penting Materi Pembahasan</th>
                <th>Jenis Penilaian yang dilakukan</th>
                <th>Nama santri yang tidak hadir</th>
            </tr>
        </thead>
        <tbody>
            @for ($no = 1; $no <= $rows; $no++)
                @php $entry = $entries[$no] ?? null; @endphp
                <tr>
                    <td class="no">{{ $no }}</td>
                    <td class="tgl">{{ $entry?->day_date_label }}</td>
                    <td class="materi">{{ $entry?->topic }}</td>
                    <td class="jenis">{{ $entry?->assessment_label }}</td>
                    <td class="absen">
                        @if ($entry?->attendanceRecorded())
                            {{-- Kosong berarti seluruh santri hadir; ditulis
                                 tegas agar tidak terbaca sebagai belum diisi. --}}
                            {{ $entry->absence_label ?: 'Nihil' }}
                        @endif
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td style="width: 60%;"></td>
            <td style="width: 40%;">
                <div class="role">Samarinda, ...... {{ $signDate }}</div>
                <div class="role">Guru Mapel</div>
                <div class="name">{{ $sheet->tutor?->name ?? '(............................)' }}</div>
                @if ($sheet->tutor?->nip)
                    <div class="nip">NIP. {{ $sheet->tutor->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
