/* Service worker do Programa de DVM.
 * Não guarda páginas autenticadas em cache. Só assets estáticos e uma
 * página offline neutra. As navegações usam rede primeiro.
 */
const CACHE = 'dvm-pwa-v1';
const PRECACHE = [
  '/pwa/offline.html',
  '/pwa/icon-192.png',
  '/pwa/icon-512.png',
  '/pwa/icon-maskable-512.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE)
      .then((cache) => cache.addAll(PRECACHE))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  // Páginas: rede primeiro; offline neutro se a conexão falhar.
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() => caches.match('/pwa/offline.html'))
    );
    return;
  }

  // Assets estáticos: cache primeiro com atualização em segundo plano.
  const isStatic = url.pathname.startsWith('/css/')
    || url.pathname.startsWith('/js/')
    || url.pathname.startsWith('/vendor/')
    || url.pathname.startsWith('/DataTables/')
    || url.pathname.startsWith('/favicons/')
    || url.pathname.startsWith('/pwa/');

  if (!isStatic) {
    return;
  }

  event.respondWith(
    caches.match(request).then((cached) => {
      const network = fetch(request).then((response) => {
        if (response && response.ok) {
          const copy = response.clone();
          caches.open(CACHE).then((cache) => cache.put(request, copy));
        }
        return response;
      }).catch(() => cached);

      return cached || network;
    })
  );
});
