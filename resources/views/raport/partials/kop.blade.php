{{-- Kop rapot Qur'an. Var: $title (judul), $report (untuk semester & tahun) --}}
<div class="kop">
    @if (is_file(public_path('logo.jpg')))
        <img src="{{ public_path('logo.jpg') }}" alt="Logo" style="height: 52px; width: 52px; object-fit: cover; margin-bottom: 4px;">
    @endif
    <div class="title">{{ $title }}</div>
    <div class="sub">KUTTAB BAITUL IZZAH</div>
    <div class="period">
        SEMESTER {{ strtoupper($report->semester_label) }} &mdash; TAHUN PELAJARAN {{ $report->academic_year }}
    </div>
</div>
<hr class="rule">
