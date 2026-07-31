{{-- Status jaringan & antrian nilai yang belum terkirim. --}}
<div x-data="{
        online: navigator.onLine,
        sisa: 0,
        pesan: null,
        nada: 'sukses',
        mengirim: false,

        init() {
            window.addEventListener('online', () => this.online = true);
            window.addEventListener('offline', () => this.online = false);

            window.addEventListener('antrian:berubah', (e) => {
                this.sisa = e.detail.sisa ?? this.sisa;
                if (e.detail.terkirim) {
                    this.tampilkan(e.detail.terkirim + ' isian tersimpan ke server.', 'sukses');
                }
                if (e.detail.ditolak) {
                    this.tampilkan(e.detail.ditolak + ' isian ditolak server dan perlu diisi ulang.', 'gagal');
                }
            });

            window.addEventListener('antrian:pesan', (e) => this.tampilkan(e.detail.pesan, e.detail.nada));

            window.antrianNilai?.jumlah().then((n) => this.sisa = n);
        },

        tampilkan(pesan, nada) {
            this.pesan = pesan;
            this.nada = nada ?? 'sukses';
            clearTimeout(this.jeda);
            this.jeda = setTimeout(() => this.pesan = null, 5000);
        },

        async kirimSekarang() {
            this.mengirim = true;
            await window.antrianNilai?.kirim();
            this.mengirim = false;
        },
     }"
     x-cloak
     class="sticky top-0 z-20">

    {{-- Pita status: hanya muncul saat offline atau masih ada yang tertunda. --}}
    <template x-if="! online || sisa > 0">
        <div class="mx-auto flex max-w-lg items-center gap-2 px-4 py-2 text-xs font-medium"
             :class="online ? 'bg-amber-100 text-amber-900' : 'bg-slate-700 text-white'">
            <span class="flex h-2 w-2 shrink-0 rounded-full"
                  :class="online ? 'bg-amber-500' : 'bg-slate-300'"></span>

            <span x-show="! online">Mode luring — nilai disimpan di perangkat.</span>
            <span x-show="online && sisa > 0" x-text="sisa + ' isian menunggu terkirim'"></span>

            <button x-show="online && sisa > 0" @click="kirimSekarang()" :disabled="mengirim"
                    class="ml-auto rounded-lg bg-amber-900/10 px-2.5 py-1 font-semibold"
                    x-text="mengirim ? 'Mengirim…' : 'Kirim sekarang'"></button>
        </div>
    </template>

    {{-- Notifikasi hasil simpan. --}}
    <template x-if="pesan">
        <div class="px-4 pt-3">
            <div class="mx-auto flex max-w-lg items-start gap-2 rounded-xl px-4 py-3 text-sm shadow-sm"
                 :class="{
                    'bg-kuttab-50 text-kuttab-800 border border-kuttab-200': nada === 'sukses',
                    'bg-amber-50 text-amber-900 border border-amber-200': nada === 'tunggu',
                    'bg-red-50 text-red-700 border border-red-200': nada === 'gagal',
                 }">
                <span x-text="pesan"></span>
            </div>
        </div>
    </template>
</div>
