/**
 * Service worker aplikasi E-Rapot Guru.
 *
 * Strategi sengaja konservatif agar tidak merusak sesi login & CSRF:
 *  - Permintaan selain GET (POST simpan nilai) selalu lewat jaringan.
 *  - Halaman privat selalu lewat jaringan; saat offline hanya tampil shell.
 *  - Aset statis (bundel Vite, ikon, logo) memakai cache-first karena
 *    namanya ber-hash sehingga aman disimpan lama.
 */
const VERSION = 'v2';
const SHELL_CACHE = `erapot-shell-${VERSION}`;
const ASSET_CACHE = `erapot-asset-${VERSION}`;

const SHELL = [
    '/offline.html',
    '/icon-192.png',
    '/icon-512.png',
    '/logo.png',
    '/manifest.webmanifest',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(SHELL_CACHE)
            .then((cache) => cache.addAll(SHELL))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    const keep = [SHELL_CACHE, ASSET_CACHE];

    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key.startsWith('erapot-') && ! keep.includes(key)).map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

function isStaticAsset(url) {
    return url.pathname.startsWith('/build/')
        || SHELL.includes(url.pathname)
        || url.pathname === '/favicon.png';
}

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Penyimpanan nilai tidak boleh disentuh cache.
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (isStaticAsset(url)) {
        event.respondWith(
            caches.match(request).then((hit) => hit || fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(ASSET_CACHE).then((cache) => cache.put(request, copy));
                }

                return response;
            }))
        );

        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .catch(() => caches.match('/offline.html'))
        );
    }
});
