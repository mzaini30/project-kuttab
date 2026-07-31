{{-- Kop lembar olah nilai, mengikuti kepala tiap sheet pada berkas Excel.
     Var: $sheet, $judul --}}
<div class="kop">
    <div class="title">{{ $judul }}</div>
    <div class="period">SEMESTER {{ strtoupper($sheet->semester_label) }}</div>
    <div class="period">TAHUN PELAJARAN {{ $sheet->academic_year }}</div>
</div>

<table class="ident">
    <tr>
        <td class="label">MATA PELAJARAN</td>
        <td class="colon">:</td>
        <td class="bold">{{ strtoupper($sheet->subject?->name ?? '-') }}</td>
    </tr>
    <tr>
        <td class="label">PENGAMPU</td>
        <td class="colon">:</td>
        <td>{{ strtoupper($sheet->tutor?->name ?? '-') }}</td>
    </tr>
    <tr>
        <td class="label">KELAS</td>
        <td class="colon">:</td>
        <td>{{ strtoupper($sheet->rombel?->name ?? '-') }}</td>
    </tr>
</table>
