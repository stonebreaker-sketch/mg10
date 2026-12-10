// MG10 offline: Oberfläche, Seiten und Arbeitsblätter bleiben ohne Netz nutzbar.
// Seiten: erst Netz (max. 4 s), sonst gespeicherte Fassung. Blätter: einmal geöffnet oder
// per „Lernfeld offline speichern“ geladen, dann auch ohne Netz. Beim Abmelden wird alles gelöscht.
// __BUILD__ ersetzt der Upload-Workflow durch die Commit-Kennung: jede neue Version = neuer Service Worker,
// neue Datei-Adressen (?v=…), alter Oberflächen-Cache wird gelöscht. Niemand muss den Cache leeren.
const V = '__BUILD__';
const SHELL = 'mg10-shell-' + V;
const SEITEN = 'mg10-seiten';
const DATEIEN = 'mg10-dateien';
const PDFJS = 'mg10-pdfjs-1';
const START = ['assets/app.css', 'assets/app.js', 'assets/upload.js', 'assets/noten.css', 'assets/noten.js', 'assets/ansehen.js'].map((a) => a + '?v=' + V)
  .concat(['assets/icons/icon-192.png?v=2', 'assets/icons/logo.jpg?v=2', 'manifest.webmanifest', 'offline.html', 'ansehen.html']);
const PDF = ['assets/pdfjs/pdf.min.js', 'assets/pdfjs/pdf.worker.min.js'];

const frisch = (u) => new Request(u, { cache: 'reload' });
self.addEventListener('install', (e) => {
  e.waitUntil((async () => {
    const c = await caches.open(SHELL);
    await c.addAll(START.map(frisch));
    try { const p = await caches.open(PDFJS); for (const u of PDF) if (!(await p.match(u))) await p.add(u); } catch (_) {}
    await self.skipWaiting();
  })());
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys()
    .then((ks) => Promise.all(ks.filter((k) => (k.startsWith('mg10-shell') && k !== SHELL) || (k.startsWith('mg10-pdfjs') && k !== PDFJS)).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});

// Seitenschlüssel ohne Anker, damit ./?s=fach&id=2 immer dieselbe gespeicherte Seite trifft
const seitenKey = (url) => { const u = new URL(url); u.hash = ''; return u.href; };
const mitZeitlimit = (p, ms) => Promise.race([p, new Promise((_, nein) => setTimeout(() => nein(new Error('zeit')), ms))]);
const speicherbar = (url) => !url.search.includes('s=admin') && !url.search.includes('s=konto');

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;
  if (url.pathname.endsWith('/paket.php')) return;

  if (url.pathname.endsWith('/datei.php') && !url.search.includes('art=eingang')) {
    e.respondWith((async () => {
      const c = await caches.open(DATEIEN);
      const alt = await c.match(req);
      try { const r = await mitZeitlimit(fetch(req), alt ? 4000 : 30000); if (r.ok) c.put(req, r.clone()); return r; }
      catch (err) { return alt || caches.match('offline.html'); }
    })());
    return;
  }
  if (req.mode === 'navigate') {
    e.respondWith((async () => {
      const c = await caches.open(SEITEN);
      const alt = (await c.match(seitenKey(req.url))) || (await caches.match(seitenKey(req.url)));
      try {
        const r = await mitZeitlimit(fetch(req, { cache: 'no-cache' }), alt ? 4000 : 20000);
        if (r.ok && !r.redirected && speicherbar(url)) c.put(seitenKey(req.url), r.clone());
        return r;
      } catch (err) { return alt || (await caches.match('offline.html')); }
    })());
    return;
  }
  if (url.pathname.includes('/assets/pdfjs/')) {
    e.respondWith(caches.match(req).then((r) => r || fetch(req)));
    return;
  }
  if (url.pathname.includes('/assets/') || url.pathname.endsWith('manifest.webmanifest')) {
    // Mit Versionskennung (?v=…): Cache zuerst, die Adresse ändert sich bei jeder neuen Version.
    // Ohne Kennung: Netz zuerst. Offline: notfalls dieselbe Datei aus der aktuellen Version.
    const versioniert = url.searchParams.has('v');
    e.respondWith((async () => {
      if (versioniert) { const t = await caches.match(req); if (t) return t; }
      try {
        const r = await fetch(req, { cache: 'no-cache' });
        if (r.ok && versioniert && url.searchParams.get('v') === V) (await caches.open(SHELL)).put(req, r.clone());
        return r;
      } catch (err) {
        const t = (await caches.match(req)) || (await caches.match(req, { ignoreSearch: true }));
        if (t) return t;
        throw err;
      }
    })());
  }
});

// Aufträge von der Seite: Seiten oder Dateien vorab speichern, alles löschen
self.addEventListener('message', (e) => {
  const d = e.data || {};
  if (d.art === 'leeren') {
    e.waitUntil(Promise.all([caches.delete(SEITEN), caches.delete(DATEIEN)]));
  } else if (d.art === 'seiten' && Array.isArray(d.urls)) {
    e.waitUntil(caches.open(SEITEN).then((c) => Promise.all(d.urls.map(async (u) => {
      try { const r = await fetch(u, { credentials: 'same-origin', cache: 'no-cache' }); if (r.ok && !r.redirected) await c.put(seitenKey(r.url), r); } catch (_) {}
    }))));
  }
});
