<x-mobile.layout title="Nilai Sikap">
    <x-slot:header>
        <a href="{{ route('m.dashboard') }}" class="-ml-1 p-1">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="leading-tight">
            <div class="text-sm font-semibold">Nilai Sikap</div>
            <div class="text-xs opacity-80">
                {{ $sheet->subject?->name }} · {{ $sheet->rombel?->name }}
            </div>
        </div>
    </x-slot:header>

    {{-- Arahan peruntukan 8 slot nilai sikap + tombol isi cepat semua 30 (nomor 1–8). --}}
    <div class="mb-3 rounded-2xl border border-kuttab-200 bg-white p-3.5 shadow-sm"
         x-data="{
            otherFilled: {{ (int) $otherSlotsFilled }},
            otherNon30: {{ (int) $otherSlotsNon30 }},
            otherEmpty: {{ (int) $otherSlotsEmpty }},
            bukaModal: false,
            memproses: false,
            totalFilled: 0,
            totalNon30: 0,
            totalEmpty: 0,

            hitungStatus() {
                const form = document.getElementById('form-nilai-sikap');
                let curFilled = 0;
                let curNon30 = 0;
                let curEmpty = 0;

                if (form) {
                    form.querySelectorAll('input[type=hidden]').forEach((el) => {
                        if (! el.name.startsWith('nilai[')) return;
                        const v = (el.value ?? '').trim();
                        if (v === '') {
                            curEmpty++;
                        } else {
                            curFilled++;
                            if (v !== '30') curNon30++;
                        }
                    });
                }

                this.totalFilled = this.otherFilled + curFilled;
                this.totalNon30 = this.otherNon30 + curNon30;
                this.totalEmpty = this.otherEmpty + curEmpty;
            },

            klikIsiSemua30() {
                if (this.memproses) return;
                this.hitungStatus();

                if (this.totalFilled === 0) {
                    this.kirimIsiSemua('all');
                    return;
                }

                this.bukaModal = true;
            },

            kirimIsiSemua(mode) {
                if (this.memproses) return;
                this.memproses = true;
                this.bukaModal = false;

                const mainForm = document.getElementById('form-nilai-sikap');
                if (mainForm) {
                    mainForm.dispatchEvent(new Event('autosave:cancel'));
                }

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route('m.sikap.isi-semua', $sheet) }}';
                form.style.display = 'none';

                const tambah = (name, value) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value;
                    form.appendChild(input);
                };

                if (mainForm) {
                    for (const [k, v] of new FormData(mainForm).entries()) {
                        tambah(k, v);
                    }
                } else {
                    tambah('_token', '{{ csrf_token() }}');
                }

                tambah('mode', mode);
                document.body.appendChild(form);
                form.submit();
            },
         }">
        <div class="mb-2 text-xs font-semibold text-slate-700">Arahan Pengisian Nilai Sikap</div>
        <div class="flex flex-wrap gap-1.5 text-[11px] font-medium">
            <span class="inline-flex items-center gap-1 rounded-lg bg-kuttab-50 px-2 py-1 text-kuttab-800">
                <span class="font-bold">1–6</span> Penilaian sikap harian
            </span>
            <span class="inline-flex items-center gap-1 rounded-lg bg-violet-50 px-2 py-1 text-violet-800">
                <span class="font-bold">7</span> Penilaian sikap MID semester
            </span>
            <span class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2 py-1 text-rose-800">
                <span class="font-bold">8</span> Penilaian sikap semester
            </span>
        </div>

        @if ($rows->isNotEmpty())
            <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5">
                <span class="text-[11px] text-slate-500">Isi cepat seluruh santri (nomor 1–8)</span>
                <button type="button"
                        @click="klikIsiSemua30()"
                        :disabled="memproses"
                        class="shrink-0 rounded-xl border border-kuttab-300 bg-kuttab-50 px-3 py-1.5 text-xs font-semibold text-kuttab-800 transition-colors active:bg-kuttab-100 disabled:opacity-60">
                    <span x-text="memproses ? 'Memproses…' : 'Semua 30 (1–8)'"></span>
                </button>
            </div>

            {{-- Modal konfirmasi bila sebagian/seluruh nilai sikap (1–8) sudah terisi. --}}
            <template x-if="bukaModal">
                <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-4 sm:items-center"
                     @click.self="bukaModal = false"
                     @keydown.escape.window="bukaModal = false">
                    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl" role="dialog" aria-modal="true">
                        <h3 class="text-base font-bold text-slate-900">Sebagian nilai sikap sudah terisi</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">
                            <template x-if="totalNon30 > 0">
                                <span>
                                    Ada <strong x-text="totalFilled"></strong> isian sikap (nomor 1–8) yang sudah terisi
                                    (<strong x-text="totalNon30"></strong> di antaranya bukan 30).
                                    Apakah ingin sekalian diubah menjadi <strong>30</strong> juga?
                                </span>
                            </template>
                            <template x-if="totalNon30 === 0 && totalEmpty > 0">
                                <span>
                                    Ada <strong x-text="totalFilled"></strong> isian sikap (nomor 1–8) yang sudah terisi dan
                                    <strong x-text="totalEmpty"></strong> yang masih kosong.
                                    Mau ubah semuanya menjadi <strong>30</strong> atau isi yang kosong saja?
                                </span>
                            </template>
                            <template x-if="totalNon30 === 0 && totalEmpty === 0">
                                <span>
                                    Seluruh nilai sikap (nomor 1–8) sudah terisi <strong>30</strong>.
                                    Tetap simpan ulang semua menjadi 30?
                                </span>
                            </template>
                        </p>

                        <div class="mt-4 flex flex-col gap-2">
                            <button type="button"
                                    @click="kirimIsiSemua('all')"
                                    class="w-full rounded-xl bg-kuttab-600 px-4 py-3 text-sm font-semibold text-white shadow-sm active:bg-kuttab-700">
                                Ya, ubah semua jadi 30
                            </button>
                            <button type="button"
                                    x-show="totalEmpty > 0"
                                    @click="kirimIsiSemua('empty_only')"
                                    class="w-full rounded-xl border border-kuttab-300 bg-kuttab-50 px-4 py-3 text-sm font-semibold text-kuttab-800 active:bg-kuttab-100">
                                Tidak, isi yang kosong saja
                            </button>
                            <button type="button"
                                    @click="bukaModal = false"
                                    class="w-full rounded-xl px-4 py-2.5 text-sm font-medium text-slate-500 active:bg-slate-100">
                                Batal
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        @endif
    </div>

    {{-- Pemilih 1–8 dengan label singkat agar jelas antara Harian, MID, dan Semester. --}}
    <div class="mb-4 -mx-4 overflow-x-auto px-4">
        <div class="flex gap-2">
            @for ($i = 0; $i < $max; $i++)
                @php
                    $isMid = $i === 6;
                    $isSmt = $i === 7;
                    $subLabel = $isMid ? 'MID' : ($isSmt ? 'Smt' : 'Harian');
                    $aktif = $i === $index;
                @endphp
                <a href="{{ route('m.sikap', $sheet) }}?ke={{ $i }}"
                   @class([
                       'flex h-12 min-w-[46px] shrink-0 flex-col items-center justify-center rounded-xl px-2 leading-tight transition-colors',
                       'bg-violet-600 text-white shadow-sm' => $aktif && $isMid,
                       'bg-rose-600 text-white shadow-sm' => $aktif && $isSmt,
                       'bg-kuttab-600 text-white shadow-sm' => $aktif && ! $isMid && ! $isSmt,
                       'border border-violet-200 bg-violet-50 text-violet-700 shadow-sm' => ! $aktif && $isMid,
                       'border border-rose-200 bg-rose-50 text-rose-700 shadow-sm' => ! $aktif && $isSmt,
                       'bg-white text-slate-600 shadow-sm' => ! $aktif && ! $isMid && ! $isSmt,
                   ])>
                    <span class="text-sm font-bold">{{ $i + 1 }}</span>
                    <span @class([
                        'text-[10px] font-medium',
                        'text-white/85' => $aktif,
                        'text-violet-600' => ! $aktif && $isMid,
                        'text-rose-600' => ! $aktif && $isSmt,
                        'text-slate-400' => ! $aktif && ! $isMid && ! $isSmt,
                    ])>{{ $subLabel }}</span>
                </a>
            @endfor
        </div>
    </div>

    <div class="mb-4 flex items-baseline justify-between gap-2 px-1">
        <div>
            <h2 class="text-base font-bold text-slate-900">{{ $slot['judul'] }}</h2>
            <div @class([
                'text-xs font-medium',
                'text-violet-700' => $slot['jenis'] === 'mid',
                'text-rose-700' => $slot['jenis'] === 'semester',
                'text-kuttab-700' => $slot['jenis'] === 'harian',
            ])>{{ $slot['keterangan'] }}</div>
        </div>
        <span class="shrink-0 text-xs text-slate-500">{{ $tanggal ?? 'Tanggal belum diatur' }}</span>
    </div>

    @if ($rows->isEmpty())
        <div class="rounded-2xl bg-white p-6 text-center text-sm text-slate-500 shadow-sm">
            Belum ada santri pada lembar ini.
        </div>
    @else
        {{-- data-antrian: bila jaringan mati, isian diantre di perangkat. --}}
        <form id="form-nilai-sikap" method="POST" action="{{ route('m.sikap.simpan', $sheet) }}" data-antrian data-autosave x-data>
            @csrf
            <input type="hidden" name="index" value="{{ $index }}">

            @foreach ($rows as $no => $row)
                @php $nilai = $row->attitudeSlotAspects($index); @endphp

                <section class="mb-3 rounded-2xl bg-white p-4 shadow-sm">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-500">
                            {{ $no + 1 }}
                        </span>
                        <h3 class="text-sm font-bold text-slate-900">{{ $row->student?->name ?? 'Santri' }}</h3>
                    </div>

                    @foreach ($aspek as $key => $label)
                        <div class="mb-2.5 last:mb-0" x-data="{ nilai: '{{ $nilai[$key] ?? '' }}' }">
                            <div class="mb-1.5 text-xs font-medium text-slate-500">{{ $label }}</div>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach ($pilihan as $angka)
                                    {{-- Tombol besar: cukup sekali sentuh, tanpa mengetik. --}}
                                    <button type="button"
                                            @click="nilai = nilai === '{{ $angka }}' ? '' : '{{ $angka }}'; $nextTick(() => $el.form?.dispatchEvent(new Event('autosave')))"
                                            :class="nilai === '{{ $angka }}'
                                                ? 'bg-kuttab-600 text-white border-kuttab-600'
                                                : 'bg-white text-slate-600 border-slate-200'"
                                            class="rounded-xl border py-3 text-base font-semibold transition-colors">
                                        {{ $angka }}
                                    </button>
                                @endforeach
                            </div>
                            <input type="hidden" name="nilai[{{ $row->id }}][{{ $key }}]" :value="nilai">
                        </div>
                    @endforeach
                </section>
            @endforeach

            {{-- Tombol simpan mengambang agar terjangkau tanpa menggulir ke bawah. --}}
            <div class="fixed inset-x-0 bottom-[60px] z-20 px-4 pb-2">
                <div class="mx-auto max-w-lg">
                    <button type="submit"
                            class="w-full rounded-xl bg-kuttab-600 px-4 py-3.5 text-base font-semibold text-white shadow-lg active:bg-kuttab-700">
                        {{ $slot['tombol'] }}
                    </button>
                </div>
            </div>
            <div class="h-16"></div>
        </form>
    @endif

    <p class="px-1 text-xs leading-relaxed text-slate-400">
        30 = terpenuhi · 25 = sebagian terpenuhi · 20 = belum terpenuhi.
        Ketuk lagi tombol yang sama untuk mengosongkan.
    </p>
</x-mobile.layout>
