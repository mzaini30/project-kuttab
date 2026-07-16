{{-- Kop rapot Qur'an. Var: $title (judul), $report (untuk semester & tahun) --}}
<div class="kop">
    <div class="title">{{ $title }}</div>
    <div class="sub">KUTTAB BAITUL IZZAH</div>
    <div class="period">
        SEMESTER {{ strtoupper($report->semester_label) }} &mdash; TAHUN PELAJARAN {{ $report->academic_year }}
    </div>
</div>
<hr class="rule">
