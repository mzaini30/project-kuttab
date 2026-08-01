<x-mobile.layout title="Kehadiran Saya">
    <x-slot:header>
        <a href="{{ route('m.dashboard') }}" class="-ml-1 p-1">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="leading-tight">
            <div class="text-sm font-semibold">Kehadiran Saya</div>
            <div class="text-xs opacity-80">Periode {{ $period->range_label }}</div>
        </div>
    </x-slot:header>

    @php
        $kegiatanTerpilih = old('kegiatan', $day?->activities ?? []);
        $hariIni = now()->startOfDay();
    @endphp

    <div class="mb-4 grid grid-cols-3 gap-2">
        @foreach ([
            ['label' => 'Hari terisi', 'nilai' => $period->days()->count()],
            ['label' => 'Izin/Sakit', 'nilai' => $recap['izin_sakit']],
            ['label' => 'Terlambat', 'nilai' => $recap['terlambat']],
        ] as $kotak)
            <div class="rounded-2xl bg-white p-3 text-center shadow-sm">
                <div class="text-lg font-bold text-slate-900">{{ $kotak['nilai'] }}</div>
                <div class="text-[11px] text-slate-500">{{ $kotak['label'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- data-antrian: bila jaringan mati, isian diantre di perangkat. --}}
    <form method="POST" action="{{ route('m.kehadiran.simpan') }}" data-antrian>
        @csrf

        <section class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
            <label class="mb-1.5 block text-xs font-medium text-slate-500" for="tanggal">Hari / Tanggal</label>
            {{-- Jurnal diisi setelah hari dijalani, jadi tanggal ke depan ditutup. --}}
            <input type="date" id="tanggal" name="tanggal" max="{{ $hariIni->toDateString() }}"
                   value="{{ old('tanggal', $date->toDateString()) }}"
                   onchange="window.location = '{{ route('m.kehadiran') }}?tanggal=' + this.value"
                   class="w-full rounded-xl border border-slate-200 px-3 py-3 text-base text-slate-800">
            <p class="mt-1.5 text-xs text-slate-400">{{ $date->translatedFormat('l, d F Y') }}</p>
        </section>

        <section class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
            <div class="mb-2.5 text-xs font-medium text-slate-500">Kehadiran</div>

            <div x-data="{ status: '{{ old('status', $day?->status ?? 'hadir') }}' }">
                <div class="grid grid-cols-4 gap-2">
                    @foreach ($statuses as $nilai => $label)
                        <button type="button" @click="status = '{{ $nilai }}'"
                                :class="status === '{{ $nilai }}'
                                    ? 'bg-kuttab-600 text-white border-kuttab-600'
                                    : 'bg-white text-slate-600 border-slate-200'"
                                class="rounded-xl border py-3 text-sm font-semibold transition-colors">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
                <input type="hidden" name="status" :value="status">
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-500" for="tiba">Tiba</label>
                    <input type="time" id="tiba" name="tiba"
                           value="{{ old('tiba', \App\Models\TeacherAttendanceDay::hour($day?->arrived_at)) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-3 text-base text-slate-800">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-500" for="pulang">Pulang</label>
                    <input type="time" id="pulang" name="pulang"
                           value="{{ old('pulang', \App\Models\TeacherAttendanceDay::hour($day?->left_at)) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-3 text-base text-slate-800">
                </div>
            </div>

            <label class="mt-4 flex items-center gap-3"
                   x-data="{ telat: {{ old('terlambat', $day?->is_late) ? 'true' : 'false' }} }">
                <input type="checkbox" name="terlambat" value="1" x-model="telat" class="sr-only">
                <span :class="telat ? 'bg-amber-500' : 'bg-slate-200'"
                      class="relative h-6 w-11 shrink-0 rounded-full transition-colors">
                    <span :class="telat ? 'translate-x-5' : 'translate-x-0.5'"
                          class="absolute top-0.5 h-5 w-5 rounded-full bg-white transition-transform"></span>
                </span>
                <span class="text-sm text-slate-700">Terlambat</span>
            </label>
            <p class="mt-1 text-xs text-slate-400">
                Dihitung terpisah dari izin/sakit — yang terlambat tetap terhitung hadir.
            </p>
        </section>

        <section class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
            <div class="mb-3 text-xs font-medium text-slate-500">Kegiatan hari ini</div>

            @foreach ($activityGroups as $grup => $kegiatan)
                <div class="mb-3 last:mb-0">
                    <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                        {{ $grup }}
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($kegiatan as $kunci => $label)
                            <label x-data="{ aktif: {{ in_array($kunci, $kegiatanTerpilih, true) ? 'true' : 'false' }} }"
                                   :class="aktif
                                       ? 'bg-kuttab-600 text-white border-kuttab-600'
                                       : 'bg-white text-slate-600 border-slate-200'"
                                   class="flex cursor-pointer items-center justify-center rounded-xl border px-2 py-3 text-center text-xs font-semibold transition-colors">
                                <input type="checkbox" name="kegiatan[]" value="{{ $kunci }}"
                                       x-model="aktif" class="sr-only">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        <section class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
            <label class="mb-1.5 block text-xs font-medium text-slate-500" for="keterangan">Keterangan</label>
            <textarea id="keterangan" name="keterangan" rows="3"
                      class="w-full rounded-xl border border-slate-200 px-3 py-3 text-base text-slate-800">{{ old('keterangan', $day?->notes) }}</textarea>
        </section>

        {{-- Tombol simpan mengambang agar terjangkau tanpa menggulir ke bawah. --}}
        <div class="fixed inset-x-0 bottom-[60px] z-20 px-4 pb-2">
            <div class="mx-auto max-w-lg">
                <button type="submit"
                        class="w-full rounded-xl bg-kuttab-600 px-4 py-3.5 text-base font-semibold text-white shadow-lg active:bg-kuttab-700">
                    Simpan Kehadiran
                </button>
            </div>
        </div>
        <div class="h-16"></div>
    </form>
</x-mobile.layout>
