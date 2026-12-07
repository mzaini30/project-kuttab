<x-mobile.layout title="Nilai Sikap">
    <x-slot:header>
        <a href="{{ route('m.dashboard') }}" class="-ml-1 p-1">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="leading-tight">
            <div class="text-sm font-semibold">Nilai Sikap Harian</div>
            <div class="text-xs opacity-80">
                {{ $sheet->subject?->name }} · {{ $sheet->rombel?->name }}
            </div>
        </div>
    </x-slot:header>

    @include('mobile.partials.pertemuan', ['url' => route('m.sikap', $sheet)])

    <div class="mb-4 flex items-baseline justify-between px-1">
        <h2 class="text-base font-bold text-slate-900">Pertemuan {{ $index + 1 }}</h2>
        <span class="text-xs text-slate-500">{{ $tanggal ?? 'Tanggal belum diatur' }}</span>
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
                @php $nilai = $row->meetingAspects($index); @endphp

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
                        Simpan Pertemuan {{ $index + 1 }}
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
