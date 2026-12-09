@php
    $inputAngka = function ($v): string {
        if ($v === null) {
            return '';
        }

        $formatted = number_format((float) $v, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    };
@endphp

<x-mobile.layout :title="$judul">
    <x-slot:header>
        <a href="{{ route('m.dashboard') }}" class="-ml-1 p-1">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="leading-tight">
            <div class="text-sm font-semibold">{{ $judul }}</div>
            <div class="text-xs opacity-80">
                {{ $sheet->subject?->name }} · {{ $sheet->rombel?->name }}
            </div>
        </div>
    </x-slot:header>

    @include('mobile.partials.pertemuan', ['url' => route('m.akademik', [$sheet, $jenis])])

    <div class="mb-4 flex items-baseline justify-between px-1">
        <h2 class="text-base font-bold text-slate-900">{{ $judul }} ke-{{ $index + 1 }}</h2>
        <span class="text-xs text-slate-500">{{ $tanggal ?? 'Tanggal belum diatur' }}</span>
    </div>

    @if ($rows->isEmpty())
        <div class="rounded-2xl bg-white p-6 text-center text-sm text-slate-500 shadow-sm">
            Belum ada santri pada lembar ini.
        </div>
    @else
        {{-- data-antrian: bila jaringan mati, isian diantre di perangkat. --}}
        <form method="POST" action="{{ route('m.akademik.simpan', [$sheet, $jenis]) }}" data-antrian>
            @csrf
            <input type="hidden" name="index" value="{{ $index }}">

            <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
                @foreach ($rows as $no => $row)
                    <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-2.5 last:border-b-0">
                        <span class="w-5 shrink-0 text-xs font-semibold text-slate-400">{{ $no + 1 }}</span>
                        <span class="flex-1 truncate text-sm font-medium text-slate-800">
                            {{ $row->student?->name ?? 'Santri' }}
                        </span>
                        {{-- type tel + inputmode decimal: keyboard desimal di HP, terima koma atau titik. --}}
                        <input type="tel" name="nilai[{{ $row->id }}]" inputmode="decimal"
                               autocomplete="off" data-nav-nilai="decimal"
                               value="{{ $inputAngka($row->scoreAt($jenis, $index)) }}"
                               placeholder="—"
                               class="w-20 rounded-xl border-slate-200 py-2.5 text-center text-base font-semibold
                                      focus:border-kuttab-500 focus:ring-kuttab-500">
                    </div>
                @endforeach
            </div>

            <div class="fixed inset-x-0 bottom-[60px] z-20 px-4 pb-2">
                <div class="mx-auto max-w-lg">
                    <button type="submit"
                            class="w-full rounded-xl bg-kuttab-600 px-4 py-3.5 text-base font-semibold text-white shadow-lg active:bg-kuttab-700">
                        Simpan Nilai
                    </button>
                </div>
            </div>
            <div class="h-16"></div>
        </form>
    @endif
</x-mobile.layout>
