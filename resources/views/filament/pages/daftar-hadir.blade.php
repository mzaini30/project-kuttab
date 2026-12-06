@php
    use App\Services\AttendanceRecap;

    $semesterLabel = ((int) ($this->data['semester'] ?? 1)) === 1 ? 'Ganjil' : 'Genap';
    $navRombels = $this->navRombels;
    $activeRombel = $this->rombelGroups->first();
    $rekap = $this->rekap;
@endphp

<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @if ($navRombels->isEmpty())
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Belum ada rombel yang tersedia untuk mengisi daftar hadir santri.
            </p>
        </x-filament::section>
    @else
        <div style="display: grid; grid-template-columns: minmax(210px, 240px) minmax(0, 1fr); gap: 1.25rem; align-items: start;" class="daftar-hadir-grid">
            {{-- Navbar Rombel di sisi kiri --}}
            <aside class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="position: sticky; top: 5rem;">
                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-white/10">
                    <span class="text-sm font-semibold text-gray-950 dark:text-white">Rombel / Kelas</span>
                    <x-filament::badge color="gray">{{ $navRombels->count() }}</x-filament::badge>
                </div>
                <nav class="flex flex-col gap-1 p-2" style="max-height: calc(100vh - 11rem); overflow-y: auto;" aria-label="Daftar Rombel">
                    @foreach ($navRombels as $navRombel)
                        @php $isActive = $activeRombel && $activeRombel->id === $navRombel->id; @endphp
                        <button
                            type="button"
                            wire:key="nav-rombel-{{ $navRombel->id }}"
                            wire:click="pilihRombel({{ $navRombel->id }})"
                            @class([
                                'flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium transition',
                                'bg-primary-600 text-white shadow-sm' => $isActive,
                                'text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/5' => ! $isActive,
                            ])
                        >
                            <span class="truncate">{{ $navRombel->name }}</span>
                            <span @class([
                                'shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold',
                                'bg-white/20 text-white' => $isActive,
                                'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' => ! $isActive,
                            ])>
                                {{ $navRombel->students_count }}
                            </span>
                        </button>
                    @endforeach
                </nav>
            </aside>

            {{-- Konten rombel aktif di sisi kanan --}}
            <div class="flex min-w-0 flex-col gap-6">
                @if ($activeRombel)
                    <form wire:submit="simpanAbsensi({{ $activeRombel->id }})" wire:key="rombel-group-{{ $activeRombel->id }}">
                        <x-filament::section>
                            <x-slot name="heading">
                                {{ $activeRombel->name }} — Semester {{ $semesterLabel }} ({{ $activeRombel->academic_year }})
                            </x-slot>

                            <x-slot name="description">
                                Input jumlah hari Sakit, Izin, dan Alpha selama satu semester ({{ $activeRombel->students->count() }} santri).
                                Gunakan tombol panah kanan/kiri/atas/bawah atau Enter untuk berpindah antar kotak.
                            </x-slot>

                            <x-slot name="headerEnd">
                                <x-filament::button
                                    type="button"
                                    color="gray"
                                    size="sm"
                                    icon="heroicon-o-arrow-path"
                                    wire:click="hitungDariJurnal({{ $activeRombel->id }})"
                                >
                                    Hitung dari Jurnal
                                </x-filament::button>
                            </x-slot>

                            @if ($activeRombel->students->isEmpty())
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    Rombel ini belum memiliki santri.
                                </p>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full border-collapse text-sm" data-absen-grid>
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
                                            @foreach ($activeRombel->students as $index => $santri)
                                                @php
                                                    $row = $this->absensi[$activeRombel->id][$santri->id] ?? ['sick_days' => 0, 'permit_days' => 0, 'absent_days' => 0];
                                                    $totalHari = (int) ($row['sick_days'] ?? 0) + (int) ($row['permit_days'] ?? 0) + (int) ($row['absent_days'] ?? 0);
                                                @endphp
                                                <tr wire:key="absensi-{{ $activeRombel->id }}-{{ $santri->id }}" data-absen-row>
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
                                                                type="tel"
                                                                inputmode="numeric"
                                                                pattern="[0-9]*"
                                                                maxlength="3"
                                                                autocomplete="off"
                                                                data-absen-col="sick_days"
                                                                wire:model="absensi.{{ $activeRombel->id }}.{{ $santri->id }}.sick_days"
                                                                class="text-center"
                                                            />
                                                        </x-filament::input.wrapper>
                                                    </td>
                                                    <td class="border border-gray-200 p-1.5 dark:border-gray-700">
                                                        <x-filament::input.wrapper>
                                                            <x-filament::input
                                                                type="tel"
                                                                inputmode="numeric"
                                                                pattern="[0-9]*"
                                                                maxlength="3"
                                                                autocomplete="off"
                                                                data-absen-col="permit_days"
                                                                wire:model="absensi.{{ $activeRombel->id }}.{{ $santri->id }}.permit_days"
                                                                class="text-center"
                                                            />
                                                        </x-filament::input.wrapper>
                                                    </td>
                                                    <td class="border border-gray-200 p-1.5 dark:border-gray-700">
                                                        <x-filament::input.wrapper>
                                                            <x-filament::input
                                                                type="tel"
                                                                inputmode="numeric"
                                                                pattern="[0-9]*"
                                                                maxlength="3"
                                                                autocomplete="off"
                                                                data-absen-col="absent_days"
                                                                wire:model="absensi.{{ $activeRombel->id }}.{{ $santri->id }}.absent_days"
                                                                class="text-center"
                                                            />
                                                        </x-filament::input.wrapper>
                                                    </td>
                                                    <td class="border border-gray-200 px-2 py-1.5 text-center font-medium text-gray-700 dark:border-gray-700 dark:text-gray-200" data-absen-total>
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
            </div>
        </div>
    @endif

    <style>
        @media (max-width: 960px) {
            .daftar-hadir-grid { grid-template-columns: 1fr !important; }
            .daftar-hadir-grid aside { position: static !important; }
            .daftar-hadir-grid aside nav { max-height: 220px !important; }
        }
    </style>

    <script>
        if (!window.__daftarHadirKeyNavBound) {
            window.__daftarHadirKeyNavBound = true;

            // Hanya izinkan digit & perbarui kolom Total baris secara langsung.
            document.addEventListener('input', (e) => {
                const el = e.target;
                if (!el || !el.matches('input[data-absen-col]')) return;

                const clean = el.value.replace(/\D/g, '');
                if (el.value !== clean) {
                    el.value = clean;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                }

                const row = el.closest('[data-absen-row]');
                const totalCell = row?.querySelector('[data-absen-total]');
                if (row && totalCell) {
                    const sum = Array.from(row.querySelectorAll('input[data-absen-col]'))
                        .reduce((acc, inp) => acc + (parseInt(inp.value, 10) || 0), 0);
                    totalCell.textContent = `${sum} hari`;
                }
            });

            // Navigasi keyboard kanan/kiri/atas/bawah + Enter/Shift+Enter antar kotak.
            document.addEventListener('keydown', (e) => {
                const el = e.target;
                if (!el || !el.matches('input[data-absen-col]')) return;

                const row = el.closest('[data-absen-row]');
                const grid = el.closest('[data-absen-grid]');
                if (!row || !grid) return;

                const atLeft = el.selectionStart === el.selectionEnd && el.selectionStart === 0;
                const atRight = el.selectionStart === el.selectionEnd && el.selectionStart === el.value.length;

                if (e.key === 'ArrowRight' && atRight) {
                    const cols = Array.from(row.querySelectorAll('input[data-absen-col]'));
                    const idx = cols.indexOf(el);
                    if (idx !== -1 && idx < cols.length - 1) {
                        e.preventDefault();
                        cols[idx + 1].focus();
                        try { cols[idx + 1].setSelectionRange(0, 0); } catch {}
                    }
                    return;
                }

                if (e.key === 'ArrowLeft' && atLeft) {
                    const cols = Array.from(row.querySelectorAll('input[data-absen-col]'));
                    const idx = cols.indexOf(el);
                    if (idx > 0) {
                        e.preventDefault();
                        const prev = cols[idx - 1];
                        prev.focus();
                        try { prev.setSelectionRange(prev.value.length, prev.value.length); } catch {}
                    }
                    return;
                }

                const isUp = e.key === 'ArrowUp' || (e.key === 'Enter' && e.shiftKey);
                const isDown = e.key === 'ArrowDown' || (e.key === 'Enter' && !e.shiftKey);

                if (isUp || isDown) {
                    const rows = Array.from(grid.querySelectorAll('[data-absen-row]'));
                    const rowIdx = rows.indexOf(row);
                    const targetRow = rows[isUp ? rowIdx - 1 : rowIdx + 1];

                    if (targetRow) {
                        const col = el.getAttribute('data-absen-col');
                        const target = targetRow.querySelector(`input[data-absen-col="${col}"]`);
                        if (target) {
                            e.preventDefault();
                            target.focus();
                            try { target.select(); } catch {}
                        }
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                    }
                }
            });
        }
    </script>
</x-filament-panels::page>
