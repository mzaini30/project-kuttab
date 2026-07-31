@php
    $angka = fn ($v) => $v === null ? '—' : number_format((float) $v, 1);
    $warna = function ($v): string {
        if ($v === null) return 'text-slate-400';
        return $v >= 88 ? 'text-kuttab-700' : ($v >= 76 ? 'text-sky-700' : ($v >= 65 ? 'text-amber-700' : 'text-red-600'));
    };
@endphp

<x-mobile.layout title="Rekap Nilai">
    <x-slot:header>
        <a href="{{ route('m.dashboard') }}" class="-ml-1 p-1">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="leading-tight">
            <div class="text-sm font-semibold">Rekap Nilai</div>
            <div class="text-xs opacity-80">
                {{ $sheet->subject?->name }} · {{ $sheet->rombel?->name }}
            </div>
        </div>
    </x-slot:header>

    @forelse ($rows as $no => $row)
        <section class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
            <div class="mb-3 flex items-start justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-500">
                        {{ $no + 1 }}
                    </span>
                    <h3 class="text-sm font-bold text-slate-900">{{ $row->student?->name ?? 'Santri' }}</h3>
                </div>
                <div class="text-right">
                    <div class="text-xl font-extrabold {{ $warna($row->report_score) }}">
                        {{ $angka($row->report_score) }}
                    </div>
                    <div class="text-[11px] text-slate-500">{{ $row->report_predikat ?? 'Belum dinilai' }}</div>
                </div>
            </div>

            <div class="grid grid-cols-5 gap-1 text-center">
                @foreach ([
                    'Sikap' => $row->attitude_average,
                    'NTH' => $row->assignment_average,
                    'NUH' => $row->quiz_average,
                    'MID' => $row->mid_score,
                    'Smt' => $row->semester_score,
                ] as $label => $value)
                    <div class="rounded-lg bg-slate-50 py-1.5">
                        <div class="text-[10px] uppercase tracking-wide text-slate-400">{{ $label }}</div>
                        <div class="text-sm font-semibold text-slate-700">{{ $angka($value) }}</div>
                    </div>
                @endforeach
            </div>

            <div class="mt-2 text-center text-[11px] text-slate-500">
                Nilai akhir akademik (NAK): <span class="font-semibold">{{ $angka($row->academic_final) }}</span>
                @if ($row->academic_predikat)
                    · {{ $row->academic_predikat }}
                @endif
            </div>
        </section>
    @empty
        <div class="rounded-2xl bg-white p-6 text-center text-sm text-slate-500 shadow-sm">
            Belum ada santri pada lembar ini.
        </div>
    @endforelse

    @if ($rows->isNotEmpty())
        <div class="mt-5 grid grid-cols-2 gap-3">
            <a href="{{ route('olah-nilai.rekap', $sheet) }}" target="_blank"
               class="rounded-xl bg-white px-4 py-3 text-center text-sm font-semibold text-slate-700 shadow-sm">
                Cetak Rekap
            </a>
            <a href="{{ route('olah-nilai.raport', $sheet) }}" target="_blank"
               class="rounded-xl bg-kuttab-600 px-4 py-3 text-center text-sm font-semibold text-white shadow-sm">
                Cetak Nilai Rapot
            </a>
        </div>
        <p class="mt-3 px-1 text-xs text-slate-400">
            Nilai rapot = rata-rata sikap {{ $sheet->weight_attitude }}% + NAK {{ $sheet->weight_academic }}%.
        </p>
    @endif
</x-mobile.layout>
