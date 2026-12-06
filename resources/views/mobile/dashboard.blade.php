<x-mobile.layout title="Beranda">
    <x-slot:header>
        <img src="{{ asset('logo-dark.png') }}" alt="" class="h-8">
        <div class="ml-auto text-right text-xs leading-tight">
            <div class="opacity-80">Assalamu'alaikum</div>
            <div class="font-semibold">{{ $user->name }}</div>
        </div>
    </x-slot:header>

    <div class="mb-5 rounded-2xl bg-white p-4 shadow-sm">
        <div class="text-xs uppercase tracking-wide text-slate-400">Hari ini</div>
        <div class="mt-0.5 text-lg font-semibold text-slate-900">
            {{ now()->translatedFormat('l, d F Y') }}
        </div>
    </div>

    {{-- Kehadiran diisi tiap hari, terlepas dari ada tidaknya lembar nilai. --}}
    <a href="{{ route('m.kehadiran') }}"
       class="mb-5 flex items-center gap-3 rounded-2xl bg-white p-4 shadow-sm active:bg-slate-50">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </span>
        <span class="min-w-0">
            <span class="block text-sm font-bold text-slate-900">Kehadiran Saya</span>
            <span class="block text-xs text-slate-500">Jam tiba &amp; pulang, piket, rapat, kegiatan lain</span>
        </span>
    </a>

    <h2 class="mb-3 px-1 text-sm font-semibold uppercase tracking-wide text-slate-500">
        Lembar Nilai Saya
    </h2>

    @forelse ($sheets as $sheet)
        <section class="mb-4 overflow-hidden rounded-2xl bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-3">
                <div class="text-base font-bold text-slate-900">{{ $sheet->subject?->name ?? 'Mapel' }}</div>
                <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
                    <span class="rounded-full bg-kuttab-50 px-2 py-0.5 font-medium text-kuttab-700">
                        {{ $sheet->rombel?->name ?? 'Tanpa rombel' }}
                    </span>
                    <span>Semester {{ $sheet->semester_label }}</span>
                    <span>·</span>
                    <span>{{ $sheet->academic_year }}</span>
                    <span>·</span>
                    <span>{{ $sheet->rows_count }} santri</span>
                </div>
            </div>

            {{-- Jurnal dipisah dari menu nilai: dibuka tiap selesai mengajar,
                 sedangkan nilai hanya sesekali. --}}
            <a href="{{ route('m.jurnal', $sheet) }}"
               class="flex items-center gap-3 border-b border-slate-100 px-4 py-3 active:bg-slate-50">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-kuttab-600 text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-bold text-slate-900">Jurnal &amp; Presensi</span>
                    <span class="block text-xs text-slate-500">Materi, jenis penilaian, dan santri tidak hadir</span>
                </span>
            </a>

            <div class="grid grid-cols-3 gap-px bg-slate-100">
                @php
                    $menu = [
                        ['label' => 'Nilai Sikap', 'url' => route('m.sikap', $sheet), 'tone' => 'bg-kuttab-50 text-kuttab-700'],
                        ['label' => 'Tugas Harian', 'url' => route('m.akademik', [$sheet, 'assignments']), 'tone' => 'bg-amber-50 text-amber-700'],
                        ['label' => 'Ulangan Harian', 'url' => route('m.akademik', [$sheet, 'quizzes']), 'tone' => 'bg-sky-50 text-sky-700'],
                        ['label' => 'Nilai MID', 'url' => route('m.ujian', [$sheet, 'mid']), 'tone' => 'bg-violet-50 text-violet-700'],
                        ['label' => 'Nilai Semester', 'url' => route('m.ujian', [$sheet, 'semester']), 'tone' => 'bg-rose-50 text-rose-700'],
                        ['label' => 'Nilai Akhir (NAK)', 'url' => route('m.nak', $sheet), 'tone' => 'bg-kuttab-600 text-white'],
                    ];
                @endphp

                @foreach ($menu as $item)
                    <a href="{{ $item['url'] }}"
                       class="flex min-h-[76px] flex-col items-center justify-center gap-1.5 bg-white px-2 py-3 text-center active:bg-slate-50">
                        <span class="rounded-lg px-2 py-1 text-[11px] font-semibold {{ $item['tone'] }}">
                            {{ $item['label'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <a href="{{ route('m.rekap', $sheet) }}"
               class="flex items-center justify-between border-t border-slate-100 px-4 py-3 text-xs font-semibold text-slate-700 active:bg-slate-50">
                <span>Rekap Nilai &amp; Cetak</span>
                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </section>
    @empty
        <div class="rounded-2xl bg-white p-6 text-center shadow-sm">
            <p class="text-sm text-slate-500">
                Belum ada lembar nilai untuk Anda. Lembar dibuat lewat portal guru
                di menu <span class="font-medium">Olah Nilai Mapel</span>.
            </p>
            <a href="/guru" class="mt-4 inline-block rounded-xl bg-kuttab-600 px-4 py-2.5 text-sm font-semibold text-white">
                Buka Portal Guru
            </a>
        </div>
    @endforelse
</x-mobile.layout>
