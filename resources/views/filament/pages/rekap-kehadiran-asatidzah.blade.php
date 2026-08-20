<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @php $rekap = $this->rekap; @endphp

    <x-filament::section>
        <x-slot name="heading">
            Siklus {{ $rekap['start']->translatedFormat('j F Y') }} &ndash; {{ $rekap['end']->translatedFormat('j F Y') }}
        </x-slot>

        <x-slot name="description">
            Satu baris per guru, dihitung otomatis dari jurnal harian pada siklus ini.
        </x-slot>

        <x-slot name="headerEnd">
            <x-filament::button tag="a" href="{{ $this->printUrl }}" target="_blank"
                                icon="heroicon-o-arrow-down-tray" color="gray" size="sm">
                Unduh PDF
            </x-filament::button>
        </x-slot>

        @if ($rekap['periods']->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Belum ada jurnal kehadiran yang terisi pada siklus ini.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-gray-800">
                            <th class="border border-gray-200 px-2 py-1 text-left dark:border-gray-700">Nama Asatidzah</th>
                            <th class="border border-gray-200 px-2 py-1 text-center dark:border-gray-700">Hari Terisi</th>
                            <th class="border border-gray-200 px-2 py-1 text-center dark:border-gray-700">Hadir</th>
                            <th class="border border-gray-200 px-2 py-1 text-center dark:border-gray-700">Izin/Sakit</th>
                            <th class="border border-gray-200 px-2 py-1 text-center dark:border-gray-700">Terlambat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rekap['periods'] as $period)
                            @php $r = $period->recap(); @endphp
                            <tr>
                                <td class="border border-gray-200 px-2 py-1 dark:border-gray-700">{{ $period->user?->name ?? '—' }}</td>
                                <td class="border border-gray-200 px-2 py-1 text-center dark:border-gray-700">{{ $period->days->count() }}</td>
                                <td class="border border-gray-200 px-2 py-1 text-center dark:border-gray-700">{{ $r['hadir'] }}</td>
                                <td class="border border-gray-200 px-2 py-1 text-center dark:border-gray-700">
                                    <span @class(['font-semibold text-warning-600 dark:text-warning-400' => $r['izin_sakit'] > 0])>
                                        {{ $r['izin_sakit'] }}
                                    </span>
                                </td>
                                <td class="border border-gray-200 px-2 py-1 text-center dark:border-gray-700">
                                    <span @class(['font-semibold text-danger-600 dark:text-danger-400' => $r['terlambat'] > 0])>
                                        {{ $r['terlambat'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
