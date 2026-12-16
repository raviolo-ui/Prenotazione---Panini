// Service worker minimo: rende l'app installabile e tiene in cache CSS/JS/font.
const CACHE = 'panini-v1';

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()),
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;
  const url = new URL(request.url);

  const isAsset = url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.hostname.includes('fonts.g');
  if (isAsset) {
    event.respondWith(
      caches.open(CACHE).then(async (cache) => {
        const hit = await cache.match(request);
        const fresh = fetch(request).then((res) => {
          if (res.ok || res.type === 'opaque') cache.put(request, res.clone());
          return res;
        });
        return hit || fresh;
      }),
    );
    return;
  }

  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(
        () =>
          new Response(
            '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Offline</title><body style="font-family:system-ui;background:#0b0b0c;color:#f4f2ed;display:grid;place-items:center;height:100vh;margin:0;text-align:center"><div><h1 style="font-size:28px">Sei offline</h1><p style="color:#9b9aa0">Collegati a internet per prenotare.</p></div>',
            { headers: { 'Content-Type': 'text/html; charset=utf-8' } },
          ),
      ),
    );
  }
});
