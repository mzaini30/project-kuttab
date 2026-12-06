<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @php
        $rombel = $this->rombel();
        $subject = $this->subject();
        $hasScoreSheet = $rombel && $subject && $this->matchingScoreSheet() !== null;
    @endphp

    @if (! $rombel || ! $subject)
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Pilih rombel, semester, dan mata pelajaran untuk mengisi deskripsi nilai santri.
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
                    {{ $subject->name }} — {{ $rombel->name }} ({{ $rombel->academic_year }})
                </x-slot>

                <x-slot name="description">
                    Isi deskripsi capaian belajar tiap santri untuk mata pelajaran ini.
                    Isian tersimpan pada rapot semester dan tercetak pada dokumen Deskripsi Hasil Belajar Santri.
                </x-slot>

                @if ($hasScoreSheet)
                    <x-slot name="headerEnd">
                        <x-filament::button
                            type="button"
                            color="gray"
                            size="sm"
                            icon="heroicon-o-arrow-down-tray"
                            wire:click="tarikDariOlahNilai"
                        >
                            Tarik dari Olah Nilai
                        </x-filament::button>
                    </x-slot>
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800">
                                <th class="w-12 border border-gray-200 px-2 py-2 text-center dark:border-gray-700">No</th>
                                <th class="w-56 border border-gray-200 px-3 py-2 text-left dark:border-gray-700">Santri</th>
                                <th class="w-32 border border-gray-200 px-2 py-2 text-center dark:border-gray-700">Nilai</th>
                                <th class="border border-gray-200 px-3 py-2 text-left dark:border-gray-700">Deskripsi Capaian</th>
                                <th class="w-32 border border-gray-200 px-2 py-2 text-center dark:border-gray-700">PDF</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->students as $index => $santri)
                                @php
                                    $info = $this->ringkasan[$santri->id] ?? ['score' => null, 'predikat' => null, 'report_card_id' => null];
                                    $score = $info['score'];
                                    $predikat = $info['predikat'];
                                    $cardId = $info['report_card_id'];
                                    $badgeColor = $score === null ? 'gray' : ($score >= 85 ? 'success' : ($score >= 70 ? 'warning' : 'danger'));
                                @endphp
                                <tr wire:key="deskripsi-santri-{{ $santri->id }}">
                                    <td class="border border-gray-200 px-2 py-2 text-center align-top text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                        {{ $santri->pivot->roll_number ?? ($index + 1) }}
                                    </td>
                                    <td class="border border-gray-200 px-3 py-2 align-top dark:border-gray-700">
                                        <div class="font-medium text-gray-900 dark:text-white">{{ $santri->name }}</div>
                                        @if ($santri->nis)
                                            <div class="text-xs text-gray-500 dark:text-gray-400">NIS: {{ $santri->nis }}</div>
                                        @endif
                                    </td>
                                    <td class="border border-gray-200 px-2 py-2 text-center align-top dark:border-gray-700">
                                        @if ($score !== null)
                                            <div class="flex flex-col items-center gap-1">
                                                <x-filament::badge :color="$badgeColor">
                                                    {{ $score }}
                                                </x-filament::badge>
                                                @if ($predikat)
                                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $predikat }}</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="min-w-80 border border-gray-200 p-2 align-top dark:border-gray-700">
                                        <textarea
                                            rows="3"
                                            maxlength="2000"
                                            wire:model="deskripsi.{{ $santri->id }}"
                                            placeholder="Tuliskan deskripsi capaian belajar santri..."
                                            class="block w-full rounded-lg border-gray-300 bg-white text-sm text-gray-950 shadow-sm transition duration-75 focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5 dark:text-white dark:placeholder-gray-500"
                                        ></textarea>
                                        @error("deskripsi.{$santri->id}")
                                            <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="border border-gray-200 px-2 py-2 text-center align-top dark:border-gray-700">
                                        @if ($cardId)
                                            <x-filament::button
                                                tag="a"
                                                href="{{ route('raport.deskripsi', $cardId) }}"
                                                target="_blank"
                                                size="xs"
                                                color="gray"
                                                icon="heroicon-o-printer"
                                            >
                                                Cetak PDF
                                            </x-filament::button>
                                        @else
                                            <span class="text-xs text-gray-400">Simpan dulu</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex items-center gap-3">
                    <x-filament::button type="submit" icon="heroicon-o-check">
                        Simpan Deskripsi
                    </x-filament::button>
                </div>
            </x-filament::section>
        </form>
    @endif
</x-filament-panels::page>
