/**
 * Antrian penyimpanan nilai saat jaringan mati.
 *
 * Guru di kuttab sering kehilangan sinyal di tengah mengisi nilai. Formulir
 * yang gagal terkirim disimpan di IndexedDB, lalu dikirim ulang otomatis
 * begitu jaringan kembali — sehingga tidak ada nilai yang hilang.
 *
 * Memakai IndexedDB, bukan Background Sync API, karena Safari iOS belum
 * mendukungnya sementara sebagian guru memakai iPhone.
 */

const DB_NAME = 'erapot-guru';
const DB_VERSION = 1;
const STORE = 'antrian';

let dbPromise = null;

function openDb() {
    dbPromise ??= new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, DB_VERSION);

        req.onupgradeneeded = () => {
            const db = req.result;
            if (! db.objectStoreNames.contains(STORE)) {
                // autoIncrement menjaga urutan kirim sesuai urutan pengisian.
                db.createObjectStore(STORE, { keyPath: 'id', autoIncrement: true });
            }
        };

        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });

    return dbPromise;
}

async function tx(mode, jalankan) {
    const db = await openDb();

    return new Promise((resolve, reject) => {
        const transaction = db.transaction(STORE, mode);
        const store = transaction.objectStore(STORE);
        const req = jalankan(store);

        transaction.oncomplete = () => resolve(req?.result);
        transaction.onerror = () => reject(transaction.error);
    });
}

const simpan = (item) => tx('readwrite', (s) => s.add(item));
const hapus = (id) => tx('readwrite', (s) => s.delete(id));
const semua = () => tx('readonly', (s) => s.getAll());

/**
 * Token CSRF diambil saat MENGIRIM, bukan saat mengantre — halaman bisa saja
 * berasal dari cache service worker sehingga token di dalamnya sudah basi,
 * sedangkan cookie XSRF-TOKEN selalu yang terbaru.
 */
function tokenCsrf() {
    const cookie = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='));

    if (cookie) {
        return { 'X-XSRF-TOKEN': decodeURIComponent(cookie.split('=')[1]) };
    }

    const meta = document.querySelector('meta[name="csrf-token"]')?.content;

    return meta ? { 'X-CSRF-TOKEN': meta } : {};
}

async function kirim(url, pasangan) {
    return fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            ...tokenCsrf(),
        },
        body: new URLSearchParams(pasangan).toString(),
    });
}

function beritahu(rincian) {
    window.dispatchEvent(new CustomEvent('antrian:berubah', { detail: rincian }));
}

export async function jumlahTertunda(idPengguna) {
    const items = await semua();

    return items.filter((i) => i.pengguna === idPengguna).length;
}

/**
 * Kirim ulang seluruh antrian milik pengguna yang sedang login.
 *
 * Berhenti pada kegagalan jaringan agar urutan pengisian tetap terjaga;
 * item tetap tersimpan untuk percobaan berikutnya.
 */
export async function kirimAntrian(idPengguna) {
    if (! navigator.onLine) {
        return { terkirim: 0, sisa: await jumlahTertunda(idPengguna) };
    }

    const items = (await semua()).filter((i) => i.pengguna === idPengguna);
    let terkirim = 0;
    let ditolak = 0;

    for (const item of items) {
        let res;

        try {
            res = await kirim(item.url, item.pasangan);
        } catch {
            break; // jaringan mati lagi — sisanya menunggu.
        }

        if (res.ok) {
            await hapus(item.id);
            terkirim++;
            continue;
        }

        // Sesi habis: hentikan, jangan buang data. Guru cukup masuk lagi.
        if (res.status === 401 || res.status === 419 || res.redirected) {
            break;
        }

        // Data ditolak server (422) tidak akan pernah berhasil — buang, tapi
        // laporkan agar guru tahu ada yang perlu diisi ulang.
        if (res.status >= 400 && res.status < 500) {
            await hapus(item.id);
            ditolak++;
            continue;
        }

        break; // 5xx — coba lagi nanti.
    }

    const sisa = await jumlahTertunda(idPengguna);
    beritahu({ terkirim, ditolak, sisa });

    return { terkirim, ditolak, sisa };
}

/**
 * Pasang penanganan formulir bertanda data-antrian.
 */
export function pasangAntrian(idPengguna) {
    const antrekan = async (form) => {
        const pasangan = [...new FormData(form)].filter(([k]) => k !== '_token');

        await simpan({ url: form.action, pasangan, pengguna: idPengguna, waktu: Date.now() });
        beritahu({ sisa: await jumlahTertunda(idPengguna), baruDiantre: true });
    };

    document.addEventListener('submit', async (event) => {
        const form = event.target;

        if (! (form instanceof HTMLFormElement) || ! form.hasAttribute('data-antrian')) {
            return;
        }

        event.preventDefault();

        const tombol = form.querySelector('button[type="submit"]');
        const labelAsli = tombol?.textContent;
        if (tombol) {
            tombol.disabled = true;
            tombol.textContent = 'Menyimpan…';
        }

        const selesai = (pesan, nada) => {
            if (tombol) {
                tombol.disabled = false;
                tombol.textContent = labelAsli;
            }
            window.dispatchEvent(new CustomEvent('antrian:pesan', { detail: { pesan, nada } }));
        };

        if (! navigator.onLine) {
            await antrekan(form);
            selesai('Tidak ada koneksi. Nilai disimpan di perangkat dan akan terkirim otomatis.', 'tunggu');

            return;
        }

        try {
            const pasangan = [...new FormData(form)].filter(([k]) => k !== '_token');
            const res = await kirim(form.action, pasangan);

            if (res.ok) {
                const data = await res.json().catch(() => ({}));
                selesai(data.pesan ?? 'Nilai tersimpan.', 'sukses');
                // Sekalian susulkan antrian lama bila ada.
                kirimAntrian(idPengguna);

                return;
            }

            if (res.status === 401 || res.status === 419 || res.redirected) {
                await antrekan(form);
                selesai('Sesi berakhir. Nilai disimpan di perangkat — silakan masuk lagi.', 'tunggu');

                return;
            }

            const data = await res.json().catch(() => ({}));
            selesai(data.pesan ?? 'Nilai ditolak server. Periksa kembali isiannya.', 'gagal');
        } catch {
            // Jaringan putus di tengah kirim.
            await antrekan(form);
            selesai('Koneksi terputus. Nilai disimpan di perangkat dan akan terkirim otomatis.', 'tunggu');
        }
    });

    window.addEventListener('online', () => kirimAntrian(idPengguna));
    kirimAntrian(idPengguna);
}
