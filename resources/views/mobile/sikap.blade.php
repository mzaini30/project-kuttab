<x-mobile.layout title="Nilai Sikap">
    <x-slot:header>
        <a href="{{ route('m.dashboard') }}" class="-ml-1 p-1">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="leading-tight">
            <div class="text-sm font-semibold">Nilai Sikap</div>
            <div class="text-xs opacity-80">
                {{ $sheet->subject?->name }} · {{ $sheet->rombel?->name }}
            </div>
        </div>
    </x-slot:header>

    {{-- Arahan peruntukan 8 slot nilai sikap. --}}
    <div class="mb-3 rounded-2xl border border-kuttab-200 bg-white p-3.5 shadow-sm">
        <div class="mb-2 text-xs font-semibold text-slate-700">Arahan Pengisian Nilai Sikap</div>
        <div class="flex flex-wrap gap-1.5 text-[11px] font-medium">
            <span class="inline-flex items-center gap-1 rounded-lg bg-kuttab-50 px-2 py-1 text-kuttab-800">
                <span class="font-bold">1–6</span> Penilaian sikap harian
            </span>
            <span class="inline-flex items-center gap-1 rounded-lg bg-violet-50 px-2 py-1 text-violet-800">
                <span class="font-bold">7</span> Penilaian sikap MID semester
            </span>
            <span class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2 py-1 text-rose-800">
                <span class="font-bold">8</span> Penilaian sikap semester
            </span>
        </div>
    </div>

    {{-- Pemilih 1–8 dengan label singkat agar jelas antara Harian, MID, dan Semester. --}}
    <div class="mb-4 -mx-4 overflow-x-auto px-4">
        <div class="flex gap-2">
            @for ($i = 0; $i < $max; $i++)
                @php
                    $isMid = $i === 6;
                    $isSmt = $i === 7;
                    $subLabel = $isMid ? 'MID' : ($isSmt ? 'Smt' : 'Harian');
                    $aktif = $i === $index;
                @endphp
                <a href="{{ route('m.sikap', $sheet) }}?ke={{ $i }}"
                   @class([
                       'flex h-12 min-w-[46px] shrink-0 flex-col items-center justify-center rounded-xl px-2 leading-tight transition-colors',
                       'bg-violet-600 text-white shadow-sm' => $aktif && $isMid,
                       'bg-rose-600 text-white shadow-sm' => $aktif && $isSmt,
                       'bg-kuttab-600 text-white shadow-sm' => $aktif && ! $isMid && ! $isSmt,
                       'border border-violet-200 bg-violet-50 text-violet-700 shadow-sm' => ! $aktif && $isMid,
                       'border border-rose-200 bg-rose-50 text-rose-700 shadow-sm' => ! $aktif && $isSmt,
                       'bg-white text-slate-600 shadow-sm' => ! $aktif && ! $isMid && ! $isSmt,
                   ])>
                    <span class="text-sm font-bold">{{ $i + 1 }}</span>
                    <span @class([
                        'text-[10px] font-medium',
                        'text-white/85' => $aktif,
                        'text-violet-600' => ! $aktif && $isMid,
                        'text-rose-600' => ! $aktif && $isSmt,
                        'text-slate-400' => ! $aktif && ! $isMid && ! $isSmt,
                    ])>{{ $subLabel }}</span>
                </a>
            @endfor
        </div>
    </div>

    <div class="mb-4 flex items-baseline justify-between gap-2 px-1">
        <div>
            <h2 class="text-base font-bold text-slate-900">{{ $slot['judul'] }}</h2>
            <div @class([
                'text-xs font-medium',
                'text-violet-700' => $slot['jenis'] === 'mid',
                'text-rose-700' => $slot['jenis'] === 'semester',
                'text-kuttab-700' => $slot['jenis'] === 'harian',
            ])>{{ $slot['keterangan'] }}</div>
        </div>
        <span class="shrink-0 text-xs text-slate-500">{{ $tanggal ?? 'Tanggal belum diatur' }}</span>
    </div>

    @if ($rows->isEmpty())
        <div class="rounded-2xl bg-white p-6 text-center text-sm text-slate-500 shadow-sm">
            Belum ada santri pada lembar ini.
        </div>
    @else
        {{-- data-antrian: bila jaringan mati, isian diantre di perangkat. --}}
        <form method="POST" action="{{ route('m.sikap.simpan', $sheet) }}" data-antrian data-autosave x-data>
            @csrf
            <input type="hidden" name="index" value="{{ $index }}">

            @foreach ($rows as $no => $row)
                @php $nilai = $row->attitudeSlotAspects($index); @endphp

                <section class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-500">
                            {{ $no + 1 }}
                        </span>
                        <h3 class="text-sm font-bold text-slate-900">{{ $row->student?->name ?? 'Santri' }}</h3>
                    </div>

                    @foreach ($aspek as $key => $label)
                        <div class="mb-2.5 last:mb-0" x-data="{ nilai: '{{ $nilai[$key] ?? '' }}' }">
                            <div class="mb-1.5 text-xs font-medium text-slate-500">{{ $label }}</div>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach ($pilihan as $angka)
                                    {{-- Tombol besar: cukup sekali sentuh, tanpa mengetik. --}}
                                    <button type="button"
                                            @click="nilai = nilai === '{{ $angka }}' ? '' : '{{ $angka }}'; $nextTick(() => $el.form?.dispatchEvent(new Event('autosave')))"
                                            :class="nilai === '{{ $angka }}'
                                                ? 'bg-kuttab-600 text-white border-kuttab-600'
                                                : 'bg-white text-slate-600 border-slate-200'"
                                            class="rounded-xl border py-3 text-base font-semibold transition-colors">
                                        {{ $angka }}
                                    </button>
                                @endforeach
                            </div>
                            <input type="hidden" name="nilai[{{ $row->id }}][{{ $key }}]" :value="nilai">
                        </div>
                    @endforeach
                </section>
            @endforeach

            {{-- Tombol simpan mengambang agar terjangkau tanpa menggulir ke bawah. --}}
            <div class="fixed inset-x-0 bottom-[60px] z-20 px-4 pb-2">
                <div class="mx-auto max-w-lg">
                    <button type="submit"
                            class="w-full rounded-xl bg-kuttab-600 px-4 py-3.5 text-base font-semibold text-white shadow-lg active:bg-kuttab-700">
                        {{ $slot['tombol'] }}
                    </button>
                </div>
            </div>
            <div class="h-16"></div>
        </form>
    @endif

    <p class="px-1 text-xs leading-relaxed text-slate-400">
        30 = terpenuhi · 25 = sebagian terpenuhi · 20 = belum terpenuhi.
        Ketuk lagi tombol yang sama untuk mengosongkan.
    </p>
</x-mobile.layout>
