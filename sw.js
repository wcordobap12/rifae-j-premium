const CACHE_NAME = 'rifas-E&J Premium-v1';
const urlsToCache = [
  './',
  './index.php',
  './login.php',
  './Logo.jpg'
];

// Instalar el Service Worker
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => cache.addAll(urlsToCache))
  );
});

// Estrategia de carga: Network First (Prioriza red para datos actualizados de las boletas)
self.addEventListener('fetch', event => {
  event.respondWith(
    fetch(event.request).catch(() => caches.match(event.request))
  );
});