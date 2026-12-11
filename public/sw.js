/*
 * Service worker dasar Suroboyo Sport.
 * - Halaman: selalu ambil dari jaringan (jadwal slot harus real-time), tampilkan /offline.html kalau offline.
 * - Aset build (/build/*), ikon, dan font: cache dulu, karena namanya sudah ber-hash.
 * - Panel /admin, /mitra, dan request Livewire tidak disentuh.
 */
const VERSION = 'ss-v2';
const SHELL = ['/offline.html', '/icons/icon.svg', '/icons/icon-192.png', '/manifest.webmanifest'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll(SHELL)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((key) => key !== VERSION).map((key) => caches.delete(key)))),
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) return;
    if (/^\/(admin|mitra|livewire)/.test(url.pathname)) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
        return;
    }

    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(request).then(
                (cached) =>
                    cached ||
                    fetch(request).then((response) => {
                        const copy = response.clone();
                        caches.open(VERSION).then((cache) => cache.put(request, copy));
                        return response;
                    }),
            ),
        );
    }
});
