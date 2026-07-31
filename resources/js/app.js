import './bootstrap';

import Alpine from 'alpinejs';
import { pasangAntrian, jumlahTertunda, kirimAntrian } from './offline-queue';

window.Alpine = Alpine;
Alpine.start();

// Antrian offline hanya dipakai di aplikasi mobile guru.
const pengguna = document.body?.dataset.pengguna;
if (pengguna) {
    window.antrianNilai = {
        jumlah: () => jumlahTertunda(pengguna),
        kirim: () => kirimAntrian(pengguna),
    };
    pasangAntrian(pengguna);
}

// Daftarkan service worker agar aplikasi mobile bisa dipasang (PWA).
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Gagal mendaftar bukan hal fatal — aplikasi tetap jalan online.
        });
    });
}
