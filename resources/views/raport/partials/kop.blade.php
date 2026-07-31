{{-- Kop rapot Qur'an. Var: $title (judul), $report (untuk semester & tahun) --}}
<div class="kop">
    @if (is_file(public_path('logo.png')))
        {{-- Lebar dibiarkan mengikuti rasio agar logo tidak gepeng. --}}
        <img src="{{ public_path('logo.png') }}" alt="Logo" style="height: 52px; margin-bottom: 4px;">
    @endif
    <div class="title">{{ $title }}</div>
    <div class="sub">KUTTAB BAITUL IZZAH</div>
    <div class="period">
        SEMESTER {{ strtoupper($report->semester_label) }} &mdash; TAHUN PELAJARAN {{ $report->academic_year }}
    </div>
</div>
<hr class="rule">
