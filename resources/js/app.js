import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

// Daftarkan service worker agar aplikasi mobile bisa dipasang (PWA).
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Gagal mendaftar bukan hal fatal — aplikasi tetap jalan online.
        });
    });
}
