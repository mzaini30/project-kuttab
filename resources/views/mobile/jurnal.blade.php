<x-mobile.layout title="Jurnal Pembelajaran">
    <x-slot:header>
        <a href="{{ route('m.dashboard') }}" class="-ml-1 p-1">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="leading-tight">
            <div class="text-sm font-semibold">Jurnal Pembelajaran</div>
            <div class="text-xs opacity-80">
                {{ $sheet->subject?->name }} · {{ $sheet->rombel?->name }}
            </div>
        </div>
    </x-slot:header>

    @include('mobile.partials.pertemuan', ['url' => route('m.jurnal', $sheet)])

    <div class="mb-4 flex items-baseline justify-between px-1">
        <h2 class="text-base font-bold text-slate-900">Pertemuan {{ $meetingNo }}</h2>
        <span class="text-xs text-slate-500">
            {{ $entry?->day_date_label ?? 'Belum diisi' }}
        </span>
    </div>

    {{-- data-antrian: bila jaringan mati, isian diantre di perangkat. --}}
    <form method="POST" action="{{ route('m.jurnal.simpan', $sheet) }}" data-antrian>
        @csrf
        <input type="hidden" name="pertemuan" value="{{ $meetingNo }}">

        <section class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
            <label class="mb-1.5 block text-xs font-medium text-slate-500" for="tanggal">
                Hari / Tanggal
            </label>
            <input type="date" id="tanggal" name="tanggal"
                   value="{{ old('tanggal', $entry?->held_on?->toDateString()) }}"
                   class="mb-4 w-full rounded-xl border border-slate-200 px-3 py-3 text-base text-slate-800">

            <label class="mb-1.5 block text-xs font-medium text-slate-500" for="materi">
                Judul / Poin Penting Materi Pembahasan
            </label>
            <textarea id="materi" name="materi" rows="4"
                      placeholder="Mis. Adab menuntut ilmu — poin 1 s.d. 3"
                      class="w-full rounded-xl border border-slate-200 px-3 py-3 text-base text-slate-800">{{ old('materi', $entry?->topic) }}</textarea>
        </section>

        <section class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
            <div class="mb-2.5 text-xs font-medium text-slate-500">Jenis Penilaian yang dilakukan</div>
            @php $terpilih = old('jenis', $entry?->assessment_types ?? []); @endphp

            <div class="grid grid-cols-2 gap-2">
                @foreach ($jenisPenilaian as $kunci => $label)
                    <label x-data="{ aktif: {{ in_array($kunci, $terpilih, true) ? 'true' : 'false' }} }"
                           :class="aktif
                               ? 'bg-kuttab-600 text-white border-kuttab-600'
                               : 'bg-white text-slate-600 border-slate-200'"
                           class="flex cursor-pointer items-center justify-center rounded-xl border px-2 py-3 text-center text-sm font-semibold transition-colors">
                        <input type="checkbox" name="jenis[]" value="{{ $kunci }}"
                               x-model="aktif" class="sr-only">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </section>

        <section class="mb-3 overflow-hidden rounded-2xl bg-white shadow-sm">
            {{-- Penanda presensi ikut terkirim: membedakan "semua hadir" dari
                 "belum diisi", sebab yang disimpan hanya yang tidak hadir. --}}
            <input type="hidden" name="presensi" value="1">

            <div class="border-b border-slate-100 px-4 py-3">
                <div class="text-sm font-bold text-slate-900">Presensi Santri</div>
                <div class="mt-0.5 text-xs text-slate-500">
                    Semua dianggap hadir. Ketuk S / I / A hanya untuk yang tidak hadir.
                </div>
            </div>

            @forelse ($students as $santri)
                @php $status = old('absen.'.$santri->id, $absensi[$santri->id] ?? 'hadir'); @endphp

                <div class="flex items-center gap-3 border-b border-slate-50 px-4 py-2.5 last:border-b-0"
                     x-data="{ status: '{{ $status }}' }">
                    <span class="min-w-0 flex-1 text-sm text-slate-800">{{ $santri->name }}</span>

                    <div class="flex shrink-0 gap-1">
                        @foreach (['hadir' => 'H', 'sakit' => 'S', 'izin' => 'I', 'alpha' => 'A'] as $nilai => $huruf)
                            <button type="button" @click="status = '{{ $nilai }}'"
                                    :class="status === '{{ $nilai }}'
                                        ? '{{ $nilai === 'hadir' ? 'bg-kuttab-600 border-kuttab-600' : 'bg-amber-500 border-amber-500' }} text-white'
                                        : 'bg-white text-slate-400 border-slate-200'"
                                    class="h-10 w-10 rounded-xl border text-sm font-bold transition-colors">
                                {{ $huruf }}
                            </button>
                        @endforeach
                    </div>

                    <input type="hidden" name="absen[{{ $santri->id }}]" :value="status">
                </div>
            @empty
                <div class="px-4 py-6 text-center text-sm text-slate-500">
                    Belum ada santri pada rombel lembar ini.
                </div>
            @endforelse
        </section>

        {{-- Tombol simpan mengambang agar terjangkau tanpa menggulir ke bawah. --}}
        <div class="fixed inset-x-0 bottom-[60px] z-20 px-4 pb-2">
            <div class="mx-auto max-w-lg">
                <button type="submit"
                        class="w-full rounded-xl bg-kuttab-600 px-4 py-3.5 text-base font-semibold text-white shadow-lg active:bg-kuttab-700">
                    Simpan Jurnal Pertemuan {{ $meetingNo }}
                </button>
            </div>
        </div>
        <div class="h-16"></div>
    </form>

    <p class="px-1 text-xs leading-relaxed text-slate-400">
        H = hadir · S = sakit · I = izin · A = tanpa keterangan.
        @if ($entry?->attendanceRecorded())
            Presensi pertemuan ini sudah tercatat {{ $entry->attendance_recorded_at->translatedFormat('d M Y, H:i') }}.
        @endif
    </p>
</x-mobile.layout>
