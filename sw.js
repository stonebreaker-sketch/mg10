// MG10 offline: Design und Symbole aus dem Speicher, Seiten erst aus dem Netz.
// Ohne Netz kommt die zuletzt geöffnete Seite oder ein Hinweis. Arbeitsblätter, die man schon
// einmal geöffnet hat, bleiben ohne Netz lesbar.
const SHELL = 'mg10-shell-v15';
const DATEIEN = 'mg10-dateien';
const START = ['assets/app.css?v=15', 'assets/app.js?v=15', 'assets/icons/icon-192.png?v=2', 'assets/icons/logo.jpg?v=2', 'manifest.webmanifest', 'offline.html'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(SHELL).then((c) => c.addAll(START)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k.startsWith('mg10-shell') && k !== SHELL).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;
  if (url.pathname.endsWith('/paket.php')) return;

  if (url.pathname.endsWith('/datei.php') && !url.search.includes('art=eingang')) {
    e.respondWith((async () => {
      const c = await caches.open(DATEIEN);
      try { const r = await fetch(req); if (r.ok) c.put(req, r.clone()); return r; }
      catch (err) { return (await c.match(req)) || caches.match('offline.html'); }
    })());
    return;
  }
  if (req.mode === 'navigate') {
    e.respondWith((async () => {
      const c = await caches.open(SHELL);
      try { const r = await fetch(req); if (r.ok && !url.search.includes('s=admin')) c.put(req, r.clone()); return r; }
      catch (err) { return (await c.match(req)) || (await c.match('offline.html')); }
    })());
    return;
  }
  if (url.pathname.includes('/assets/') || url.pathname.endsWith('manifest.webmanifest')) {
    e.respondWith(caches.match(req).then((r) => r || fetch(req)));
  }
});
