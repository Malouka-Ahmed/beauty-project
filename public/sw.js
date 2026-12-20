// AI Beauty service worker (simple on purpose).
// - Pages always come from the network (so Laravel CSRF tokens + login state stay fresh).
// - If the phone is offline, show offline.html instead of the browser's dino page.
// - App icons are cached so the offline page looks right.
// Bump VERSION whenever you change this file or the cached files.
const VERSION = 'v1';
const CACHE = 'ai-beauty-' + VERSION;
const BASE = self.registration.scope;
const PRECACHE = ['offline.html', 'icons/icon-192.png', 'icons/icon-512.png'].map(p => new URL(p, BASE).href);

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE).then(cache => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys()
      .then(keys => Promise.all(keys.filter(k => k.startsWith('ai-beauty-') && k !== CACHE).map(k => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET') return; // never touch form posts / uploads

  // Page navigations: network first, offline page as fallback
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match(new URL('offline.html', BASE).href))
    );
    return;
  }

  // App icons: cache first
  const url = new URL(req.url);
  if (url.origin === self.location.origin && url.pathname.includes('/icons/')) {
    event.respondWith(caches.match(req).then(hit => hit || fetch(req)));
  }
  // everything else (CDN scripts, fonts, uploads, JSON polling): let the browser handle it normally
});
