@php
    use App\Services\AttendanceRecap;

    $semesterLabel = ((int) ($this->data['semester'] ?? 1)) === 1 ? 'Ganjil' : 'Genap';
    $groups = $this->rombelGroups;
    $rekap = $this->rekap;
@endphp

<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    {{-- Input Rekap Ketidakhadiran Semester — dikelompokkan per rombel tanpa pagination --}}
    @if ($groups->isEmpty())
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Belum ada rombel yang tersedia untuk mengisi daftar hadir santri.
            </p>
        </x-filament::section>
    @else
        @foreach ($groups as $rombel)
            <form wire:submit="simpanAbsensi({{ $rombel->id }})" wire:key="rombel-group-{{ $rombel->id }}">
                <x-filament::section collapsible>
                    <x-slot name="heading">
                        {{ $rombel->name }} — Semester {{ $semesterLabel }} ({{ $rombel->academic_year }})
                    </x-slot>

                    <x-slot name="description">
                        Input jumlah hari Sakit, Izin, dan Alpha selama satu semester ({{ $rombel->students->count() }} santri).
                        Data langsung tersimpan ke rapot semester santri.
                    </x-slot>

                    <x-slot name="headerEnd">
                        <x-filament::button
                            type="button"
                            color="gray"
                            size="sm"
                            icon="heroicon-o-arrow-path"
                            wire:click="hitungDariJurnal({{ $rombel->id }})"
                        >
                            Hitung dari Jurnal
                        </x-filament::button>
                    </x-slot>

                    @if ($rombel->students->isEmpty())
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Rombel ini belum memiliki santri.
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-sm">
                                <thead>
                                    <tr class="bg-gray-50 dark:bg-gray-800">
                                        <th class="w-12 border border-gray-200 px-2 py-2 text-center dark:border-gray-700">No</th>
                                        <th class="border border-gray-200 px-3 py-2 text-left dark:border-gray-700">Nama Santri</th>
                                        <th class="w-28 border border-gray-200 px-2 py-2 text-center dark:border-gray-700">Sakit</th>
                                        <th class="w-28 border border-gray-200 px-2 py-2 text-center dark:border-gray-700">Izin</th>
                                        <th class="w-28 border border-gray-200 px-2 py-2 text-center dark:border-gray-700">Alpha</th>
                                        <th class="w-24 border border-gray-200 px-2 py-2 text-center dark:border-gray-700">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rombel->students as $index => $santri)
                                        @php
                                            $row = $this->absensi[$rombel->id][$santri->id] ?? ['sick_days' => 0, 'permit_days' => 0, 'absent_days' => 0];
                                            $totalHari = (int) ($row['sick_days'] ?? 0) + (int) ($row['permit_days'] ?? 0) + (int) ($row['absent_days'] ?? 0);
                                        @endphp
                                        <tr wire:key="absensi-{{ $rombel->id }}-{{ $santri->id }}">
                                            <td class="border border-gray-200 px-2 py-1.5 text-center text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                                {{ $santri->pivot->roll_number ?? ($index + 1) }}
                                            </td>
                                            <td class="border border-gray-200 px-3 py-1.5 dark:border-gray-700">
                                                <div class="font-medium text-gray-900 dark:text-white">{{ $santri->name }}</div>
                                                @if ($santri->nis)
                                                    <div class="text-xs text-gray-500 dark:text-gray-400">NIS: {{ $santri->nis }}</div>
                                                @endif
                                            </td>
                                            <td class="border border-gray-200 p-1.5 dark:border-gray-700">
                                                <x-filament::input.wrapper>
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="365"
                                                        wire:model="absensi.{{ $rombel->id }}.{{ $santri->id }}.sick_days"
                                                        class="text-center"
                                                    />
                                                </x-filament::input.wrapper>
                                            </td>
                                            <td class="border border-gray-200 p-1.5 dark:border-gray-700">
                                                <x-filament::input.wrapper>
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="365"
                                                        wire:model="absensi.{{ $rombel->id }}.{{ $santri->id }}.permit_days"
                                                        class="text-center"
                                                    />
                                                </x-filament::input.wrapper>
                                            </td>
                                            <td class="border border-gray-200 p-1.5 dark:border-gray-700">
                                                <x-filament::input.wrapper>
                                                    <x-filament::input
                                                        type="number"
                                                        min="0"
                                                        max="365"
                                                        wire:model="absensi.{{ $rombel->id }}.{{ $santri->id }}.absent_days"
                                                        class="text-center"
                                                    />
                                                </x-filament::input.wrapper>
                                            </td>
                                            <td class="border border-gray-200 px-2 py-1.5 text-center font-medium text-gray-700 dark:border-gray-700 dark:text-gray-200">
                                                {{ $totalHari }} hari
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            <x-filament::button type="submit" icon="heroicon-o-check">
                                Simpan Daftar Hadir
                            </x-filament::button>
                        </div>
                    @endif
                </x-filament::section>
            </form>
        @endforeach
    @endif

    {{-- Matriks Presensi Bulanan (turunan jurnal) --}}
    @if ($rekap)
        <x-filament::section collapsible collapsed>
            <x-slot name="heading">
                Matriks Presensi Bulanan — {{ $rekap['rombel']->name }} ({{ $rekap['start']->translatedFormat('F Y') }})
            </x-slot>

            <x-slot name="description">
                Turunan dari presensi jurnal tiap pertemuan. Untuk mengubahnya, perbaiki jurnal pertemuan yang bersangkutan.
            </x-slot>

            <x-slot name="headerEnd">
                @if ($this->printUrl)
                    <x-filament::button tag="a" href="{{ $this->printUrl }}" target="_blank"
                                        icon="heroicon-o-printer" color="gray" size="sm">
                        Cetak
                    </x-filament::button>
                @endif
            </x-slot>

            @if ($rekap['dates'] === [])
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Belum ada pertemuan berpresensi pada bulan ini. Presensi terhitung setelah
                    guru menandai <span class="font-medium">Presensi sudah diisi</span> pada jurnal.
                </p>
            @else
                {{-- Tabel lebar: digulir sendiri agar halaman tidak ikut melebar. --}}
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800">
                                <th class="border border-gray-200 px-2 py-1 text-left dark:border-gray-700">Nama</th>
                                @for ($d = 1; $d <= $rekap['days']; $d++)
                                    <th class="border border-gray-200 px-1 py-1 text-center font-normal dark:border-gray-700">
                                        {{ $d }}
                                    </th>
                                @endfor
                                <th class="border border-gray-200 px-1 py-1 text-center dark:border-gray-700">S</th>
                                <th class="border border-gray-200 px-1 py-1 text-center dark:border-gray-700">I</th>
                                <th class="border border-gray-200 px-1 py-1 text-center dark:border-gray-700">A</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rekap['students'] as $santri)
                                @php $total = $rekap['totals'][$santri->id]; @endphp
                                <tr>
                                    <td class="whitespace-nowrap border border-gray-200 px-2 py-1 dark:border-gray-700">
                                        {{ $santri->name }}
                                    </td>

                                    @for ($d = 1; $d <= $rekap['days']; $d++)
                                        @php
                                            $tanggal = $rekap['start']->copy()->day($d)->toDateString();
                                            $status = $rekap['status'][$santri->id][$tanggal] ?? null;
                                            $sebagian = $rekap['partial'][$santri->id][$tanggal] ?? false;
                                        @endphp
                                        <td @class([
                                                'border border-gray-200 px-1 py-1 text-center dark:border-gray-700',
                                                'text-gray-300 dark:text-gray-600' => $status === AttendanceRecap::PRESENT,
                                                'font-semibold text-danger-600 dark:text-danger-400' => $status && $status !== AttendanceRecap::PRESENT && ! $sebagian,
                                                'text-warning-600 dark:text-warning-400' => $sebagian,
                                            ])>
                                            {{ AttendanceRecap::symbol($status, $sebagian) }}
                                        </td>
                                    @endfor

                                    <td class="border border-gray-200 px-1 py-1 text-center dark:border-gray-700">{{ $total['sakit'] ?: '' }}</td>
                                    <td class="border border-gray-200 px-1 py-1 text-center dark:border-gray-700">{{ $total['izin'] ?: '' }}</td>
                                    <td class="border border-gray-200 px-1 py-1 text-center dark:border-gray-700">{{ $total['alpha'] ?: '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                    S = sakit · I = izin · A = tanpa keterangan · &middot; = hadir · kosong = tidak ada KBM tercatat.
                    <br>
                    Huruf kecil berarti tidak hadir hanya di sebagian pertemuan hari itu — tampil di sini,
                    tetapi tidak dihitung sebagai satu hari pada rapot.
                </p>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
