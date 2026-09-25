@php
    use App\Models\ReportCard;
@endphp

<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @php $rombel = $this->rombel(); @endphp

    @if (! $rombel)
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Pilih rombel untuk mengisi nilai MID Tahsin dan Tahfidz.
            </p>
        </x-filament::section>
    @elseif ($this->students->isEmpty())
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Rombel ini belum memiliki santri.
            </p>
        </x-filament::section>
    @else
        <form wire:submit="simpan">
            <x-filament::section>
                <x-slot name="heading">
                    {{ $rombel->name }} — Tahun Ajaran {{ $rombel->academic_year }}
                </x-slot>

                <x-slot name="description">
                    Kuantitatif diisi bebas, mis. "UMMI Jilid 1 Hal 20" atau "Al Qori'ah".
                    Isian tercetak pada baris Qur'an rapot MID Semester.
                </x-slot>

                {{-- Tabel lebar: digulir sendiri agar halaman tidak ikut melebar. --}}
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800">
                                <th rowspan="2" class="border border-gray-200 px-2 py-1 text-left dark:border-gray-700">Nama</th>
                                <th colspan="2" class="border border-gray-200 px-2 py-1 dark:border-gray-700">Tahsin</th>
                                <th colspan="2" class="border border-gray-200 px-2 py-1 dark:border-gray-700">Tahfidz</th>
                            </tr>
                            <tr class="bg-gray-50 dark:bg-gray-800">
                                @foreach (['Tahsin', 'Tahfidz'] as $_)
                                    <th class="border border-gray-200 px-2 py-1 font-normal dark:border-gray-700">Kuantitatif</th>
                                    <th class="border border-gray-200 px-2 py-1 font-normal dark:border-gray-700">Kualitatif</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->students as $santri)
                                <tr wire:key="santri-{{ $santri->id }}">
                                    <td class="whitespace-nowrap border border-gray-200 px-2 py-1 dark:border-gray-700">
                                        {{ $santri->name }}
                                    </td>
                                    @foreach (['tahsin', 'tahfidz'] as $mapel)
                                        <td class="min-w-48 border border-gray-200 p-1 dark:border-gray-700">
                                            <x-filament::input.wrapper>
                                                <x-filament::input
                                                    type="text"
                                                    maxlength="255"
                                                    wire:model="nilai.{{ $santri->id }}.{{ $mapel }}_kuantitatif"
                                                />
                                            </x-filament::input.wrapper>
                                        </td>
                                        <td class="min-w-40 border border-gray-200 p-1 dark:border-gray-700">
                                            <x-filament::input.wrapper>
                                                <x-filament::input.select wire:model="nilai.{{ $santri->id }}.{{ $mapel }}_kualitatif">
                                                    <option value="">—</option>
                                                    @foreach (ReportCard::QURAN_KUALITATIF as $opsi)
                                                        <option value="{{ $opsi }}">{{ $opsi }}</option>
                                                    @endforeach
                                                </x-filament::input.select>
                                            </x-filament::input.wrapper>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    <x-filament::button type="submit" icon="heroicon-o-check">
                        Simpan
                    </x-filament::button>
                </div>
            </x-filament::section>
        </form>
    @endif
</x-filament-panels::page>
