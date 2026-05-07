// service-worker.js — PWA Azhar Tani Mandiri
const CACHE_NAME = 'atm-cache-v3';
const ASSETS = [
  '/azhar-tani/',
  '/azhar-tani/index.php',
  '/azhar-tani/pages/dashboard.php',
  '/azhar-tani/pages/upload.php',
  '/azhar-tani/pages/proses.php',
  '/azhar-tani/pages/hasil.php',
  '/azhar-tani/pages/laporan.php',
  '/azhar-tani/pages/riwayat.php',
  '/azhar-tani/pages/centroid.php',
  '/azhar-tani/assets/css/style.css',
  '/azhar-tani/assets/img/icon-192.png',
  '/azhar-tani/assets/img/icon-512.png',
  '/azhar-tani/manifest.json',
];

self.addEventListener('install', e => {
  e.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS))
  );
  self.skipWaiting(); // langsung aktif tanpa tunggu tab lama tutup
});

self.addEventListener('activate', e => {
  e.waitUntil(
    caches.keys().then(keys =>
      Promise.all(keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', e => {
  if (e.request.method !== 'GET') return;
  if (!e.request.url.startsWith('http')) return;
  
  // Skip PHP files — jangan di-cache, biar selalu fresh dari server
  if (e.request.url.includes('.php')) return;

  e.respondWith(
    caches.match(e.request).then(cached => {
      return cached || fetch(e.request).then(res => {
        // Hanya cache response yang OK dan bukan redirect
        if (!res || res.status !== 200 || res.type === 'opaqueredirect') {
          return res;
        }
        const clone = res.clone();
        caches.open(CACHE_NAME).then(c => c.put(e.request, clone));
        return res;
      });
    })
  );
});