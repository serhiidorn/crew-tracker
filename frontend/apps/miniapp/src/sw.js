// Lets the app open without a connection. Only the app itself is cached, API answers never are.
// __VERSION__ and __FILES__ are filled in by the build, see vite.config.ts.
const CACHE = 'crew-__VERSION__';
const FILES = __FILES__;
const TELEGRAM = 'https://telegram.org/js/telegram-web-app.js';

self.addEventListener('install', (event) => event.waitUntil((async () => {
    const cache = await caches.open(CACHE);
    await cache.addAll(FILES);
    await cache.put(TELEGRAM, await fetch(TELEGRAM, { mode: 'no-cors' })).catch(() => undefined);
    await self.skipWaiting();
})()));

self.addEventListener('activate', (event) => event.waitUntil((async () => {
    const names = await caches.keys();
    await Promise.all(names.filter((name) => name !== CACHE).map((name) => caches.delete(name)));
    await self.clients.claim();
})()));

self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);
    const isApp = url.origin === location.origin && url.pathname.startsWith('/app/');
    if (event.request.method !== 'GET' || !(isApp || url.href.startsWith(TELEGRAM))) return;

    event.respondWith((async () => {
        const cache = await caches.open(CACHE);
        const saved = await cache.match(event.request.mode === 'navigate' ? '/app/' : event.request, { ignoreSearch: true, ignoreVary: true });
        // Files in assets/ have a hash in the name and never change. Everything else is asked from the network first.
        if (saved && url.pathname.startsWith('/app/assets/')) return saved;
        try {
            return await fetch(event.request);
        } catch (error) {
            if (saved) return saved;
            throw error;
        }
    })());
});
