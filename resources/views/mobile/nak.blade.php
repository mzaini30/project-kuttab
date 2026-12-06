@php
    $angka = fn ($v) => $v === null ? '—' : number_format((float) $v, 1);
    $inputAngka = function ($v): string {
        if ($v === null) {
            return '';
        }

        $formatted = number_format((float) $v, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    };
    $warna = function ($v): string {
        if ($v === null) {
            return 'text-slate-400';
        }

        return $v >= 88
            ? 'text-kuttab-700'
            : ($v >= 76 ? 'text-sky-700' : ($v >= 65 ? 'text-amber-700' : 'text-red-600'));
    };
@endphp

<x-mobile.layout title="Nilai Akhir (NAK)">
    <x-slot:header>
        <a href="{{ route('m.dashboard') }}" class="-ml-1 p-1">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="leading-tight">
            <div class="text-sm font-semibold">Nilai Akhir (NAK)</div>
            <div class="text-xs opacity-80">
                {{ $sheet->subject?->name }} · {{ $sheet->rombel?->name }}
            </div>
        </div>
    </x-slot:header>

    <div class="mb-4 rounded-2xl border border-kuttab-200 bg-kuttab-50 px-4 py-3 text-xs leading-relaxed text-kuttab-800">
        <div class="font-semibold">
            Rumus NAK Akademik (tanpa sikap):
            NTH {{ $sheet->weight_assignment }}% + NUH {{ $sheet->weight_quiz }}% + MID {{ $sheet->weight_mid }}% + Semester {{ $sheet->weight_semester }}%
        </div>
        <div class="mt-1 opacity-80">
            Kolom <strong>Remidi</strong> otomatis terisi nilai NAK dan bisa langsung diedit. Nilai di kolom Remidi inilah yang dipakai sebagai nilai akhir akademik untuk <strong>Nilai Rapot</strong> (Sikap {{ $sheet->weight_attitude }}% + Remidi {{ $sheet->weight_academic }}%).
        </div>
    </div>

    @if ($rows->isEmpty())
        <div class="rounded-2xl bg-white p-6 text-center text-sm text-slate-500 shadow-sm">
            Belum ada santri pada lembar ini.
        </div>
    @else
        {{-- data-antrian: bila jaringan mati, isian diantre di perangkat. --}}
        <form method="POST" action="{{ route('m.nak.simpan', $sheet) }}" data-antrian>
            @csrf

            <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                    <span class="w-5 shrink-0">#</span>
                    <span class="flex-1">Santri</span>
                    <span class="w-16 shrink-0 text-center">NAK</span>
                    <span class="w-20 shrink-0 text-center">Remidi</span>
                </div>

                @foreach ($rows as $no => $row)
                    @php
                        $nakHitung = $row->academic_computed;
                        $pakaiRemidi = $row->academic_override !== null;
                        $nilaiRemidi = $pakaiRemidi
                            ? $row->academic_override
                            : ($nakHitung !== null ? round($nakHitung, 1) : null);
                    @endphp
                    <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-2.5 last:border-b-0">
                        <span class="w-5 shrink-0 text-xs font-semibold text-slate-400">{{ $no + 1 }}</span>

                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-medium text-slate-800">
                                {{ $row->student?->name ?? 'Santri' }}
                            </div>
                            <div class="mt-0.5 text-[10px] text-slate-400">
                                NTH {{ $angka($row->assignment_average) }}
                                · NUH {{ $angka($row->quiz_average) }}
                                · MID {{ $angka($row->mid_score) }}
                                · Smt {{ $angka($row->semester_score) }}
                            </div>
                        </div>

                        <div class="w-16 shrink-0 text-center">
                            <div class="text-sm font-bold {{ $warna($nakHitung) }}">
                                {{ $angka($nakHitung) }}
                            </div>
                            @if ($pakaiRemidi)
                                <div class="text-[10px] font-medium text-amber-700">Remidi</div>
                            @elseif ($row->academic_predikat)
                                <div class="text-[10px] text-slate-400">{{ $row->academic_predikat }}</div>
                            @endif
                        </div>

                        <input type="number"
                               name="remidi[{{ $row->id }}]"
                               inputmode="decimal"
                               min="0" max="100" step="0.1"
                               value="{{ $inputAngka($nilaiRemidi) }}"
                               placeholder="—"
                               class="w-20 shrink-0 rounded-xl border-slate-200 py-2.5 text-center text-base font-semibold
                                      focus:border-kuttab-500 focus:ring-kuttab-500">
                    </div>
                @endforeach
            </div>

            <div class="fixed inset-x-0 bottom-[60px] z-20 px-4 pb-2">
                <div class="mx-auto max-w-lg">
                    <button type="submit"
                            class="w-full rounded-xl bg-kuttab-600 px-4 py-3.5 text-base font-semibold text-white shadow-lg active:bg-kuttab-700">
                        Simpan Nilai Remidi
                    </button>
                </div>
            </div>
            <div class="h-16"></div>
        </form>
    @endif
</x-mobile.layout>
