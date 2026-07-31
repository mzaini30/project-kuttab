<x-mobile.layout title="Santri">
    <x-slot:header>
        <div class="text-sm font-semibold">Santri Binaan</div>
    </x-slot:header>

    @forelse ($rombels as $rombel)
        <section class="mb-4 overflow-hidden rounded-2xl bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <div>
                    <div class="text-sm font-bold text-slate-900">{{ $rombel->name }}</div>
                    <div class="text-xs text-slate-500">{{ $rombel->campus?->name }}</div>
                </div>
                <span class="rounded-full bg-kuttab-50 px-2.5 py-1 text-xs font-semibold text-kuttab-700">
                    {{ $rombel->students->count() }} santri
                </span>
            </div>

            @foreach ($rombel->students as $no => $student)
                <div class="flex items-center gap-3 border-b border-slate-50 px-4 py-2.5 last:border-b-0">
                    <span class="w-5 shrink-0 text-xs font-semibold text-slate-400">{{ $no + 1 }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-medium text-slate-800">{{ $student->name }}</div>
                        @if ($student->nis)
                            <div class="text-[11px] text-slate-400">NIS {{ $student->nis }}</div>
                        @endif
                    </div>
                    <span class="text-xs text-slate-400">Kelas {{ $student->grade_level }}</span>
                </div>
            @endforeach
        </section>
    @empty
        <div class="rounded-2xl bg-white p-6 text-center text-sm text-slate-500 shadow-sm">
            Belum ada rombel pada lembar nilai Anda.
        </div>
    @endforelse
</x-mobile.layout>
