@php
    use App\Services\AttendanceRecap;
@endphp

<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @php $rekap = $this->rekap; @endphp

    @if (! $rekap)
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Pilih rombel dan bulan untuk melihat daftar hadir.
            </p>
        </x-filament::section>
    @else
        <x-filament::section>
            <x-slot name="heading">
                {{ $rekap['rombel']->name }} — {{ $rekap['start']->translatedFormat('F Y') }}
            </x-slot>

            <x-slot name="description">
                Seluruh isinya turunan dari presensi jurnal tiap pertemuan. Untuk mengubahnya,
                perbaiki jurnal pertemuan yang bersangkutan.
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
