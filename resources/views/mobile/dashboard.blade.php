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

            <div class="grid grid-cols-3 gap-px bg-slate-100">
                @php
                    $menu = [
                        ['label' => 'Nilai Sikap', 'url' => route('m.sikap', $sheet), 'tone' => 'bg-kuttab-50 text-kuttab-700'],
                        ['label' => 'Tugas Harian', 'url' => route('m.akademik', [$sheet, 'assignments']), 'tone' => 'bg-amber-50 text-amber-700'],
                        ['label' => 'Ulangan Harian', 'url' => route('m.akademik', [$sheet, 'quizzes']), 'tone' => 'bg-sky-50 text-sky-700'],
                        ['label' => 'Nilai MID', 'url' => route('m.ujian', [$sheet, 'mid']), 'tone' => 'bg-violet-50 text-violet-700'],
                        ['label' => 'Nilai Semester', 'url' => route('m.ujian', [$sheet, 'semester']), 'tone' => 'bg-rose-50 text-rose-700'],
                        ['label' => 'Rekap Nilai', 'url' => route('m.rekap', $sheet), 'tone' => 'bg-slate-100 text-slate-700'],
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
