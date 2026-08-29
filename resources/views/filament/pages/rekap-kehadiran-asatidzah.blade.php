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
            <div class="flex gap-2">
                <x-filament::button tag="a" href="{{ $this->excelUrl }}"
                                    icon="heroicon-o-table-cells" color="success" size="sm">
                    Unduh Excel
                </x-filament::button>
                <x-filament::button tag="a" href="{{ $this->printUrl }}" target="_blank"
                                    icon="heroicon-o-arrow-down-tray" color="gray" size="sm">
                    Unduh PDF
                </x-filament::button>
            </div>
        </x-slot>

        @if ($rekap['rows']->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Belum ada jurnal kehadiran yang terisi pada siklus ini.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-gray-800">
                            <th class="border border-gray-200 px-2 py-1 text-left dark:border-gray-700">Nama Asatidzah</th>
                            @foreach ($rekap['columns'] as $label)
                                <th class="border border-gray-200 px-2 py-1 text-center align-bottom text-xs dark:border-gray-700">
                                    {{ $label }}
                                </th>
                            @endforeach
                            <th class="border border-gray-200 px-2 py-1 text-left align-bottom text-xs dark:border-gray-700">
                                Keterangan
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rekap['rows'] as $row)
                            <tr>
                                <td class="whitespace-nowrap border border-gray-200 px-2 py-1 dark:border-gray-700">
                                    {{ $row['nama'] }}
                                </td>
                                @foreach ($rekap['columns'] as $key => $label)
                                    <td class="border border-gray-200 px-2 py-1 text-center dark:border-gray-700">
                                        @php $angka = $row['angka'][$key]; @endphp
                                        <span @class([
                                            'font-semibold text-warning-600 dark:text-warning-400' => $key === 'izin_sakit' && $angka > 0,
                                            'font-semibold text-danger-600 dark:text-danger-400' => $key === 'terlambat' && $angka > 0,
                                            'text-gray-300 dark:text-gray-600' => $angka === 0,
                                        ])>{{ $angka }}</span>
                                    </td>
                                @endforeach
                                <td class="border border-gray-200 px-2 py-1 text-xs dark:border-gray-700">
                                    {{ $row['keterangan'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-gray-50 font-semibold dark:bg-gray-800">
                            <td class="border border-gray-200 px-2 py-1 dark:border-gray-700">Jumlah</td>
                            @foreach ($rekap['columns'] as $key => $label)
                                <td class="border border-gray-200 px-2 py-1 text-center dark:border-gray-700">
                                    {{ $rekap['totals'][$key] }}
                                </td>
                            @endforeach
                            <td class="border border-gray-200 px-2 py-1 dark:border-gray-700"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
