// MG10: kleine Helfer für Formulare und die App-Installation.
(() => {
  // Upload: Felder passend zur gewählten Art zeigen, nur Blätter anbieten, bei denen etwas fehlt
  const form = document.getElementById('uploadForm');
  if (form) {
    const blattSel = form.querySelector('select[name="blatt_id"]');
    const zeigen = () => {
      const art = form.querySelector('input[name="art"]:checked')?.value || 'neu';
      form.querySelectorAll('[data-fuer]').forEach((el) => {
        const an = el.dataset.fuer.split(' ').includes(art);
        el.hidden = !an;
        el.querySelectorAll('input, select').forEach((i) => { i.disabled = !an; });
      });
      if (blattSel) {
        [...blattSel.options].forEach((o) => {
          if (!o.value) return;
          const fehlt = art === 'loesung' ? o.dataset.loesung === '0' : o.dataset.leer === '0';
          o.hidden = !fehlt;
          o.disabled = !fehlt;
        });
        if (blattSel.selectedOptions[0]?.disabled) blattSel.value = '';
      }
      form.querySelector('select[name="fach_id"]').required = art === 'neu';
      form.querySelector('input[name="titel"]').required = art === 'neu';
      if (blattSel) blattSel.required = art !== 'neu';
      const lesbar = form.querySelector('input[name="lesbar"]');
      if (lesbar) lesbar.required = art === 'loesung';
    };
    form.querySelectorAll('input[name="art"]').forEach((r) => r.addEventListener('change', zeigen));
    zeigen();
    const datei = form.querySelector('input[type="file"]');
    form.addEventListener('submit', (e) => {
      const f = datei.files[0];
      if (f && f.size > 6 * 1024 * 1024) {
        e.preventDefault();
        alert('Die Datei ist größer als 6 MB. Bitte verkleinern.');
        return;
      }
      const knopf = form.querySelector('button');
      knopf.disabled = true;
      knopf.textContent = 'Wird hochgeladen …';
    });
  }

  // Admin: Freigabe-Formular je nach Ziel
  document.querySelectorAll('form.freigabe').forEach((f) => {
    const sel = f.querySelector('[data-ziel]');
    const zeigen = () => f.querySelectorAll('[data-ziel-fuer]').forEach((el) => {
      const an = el.dataset.zielFuer.split(' ').includes(sel.value);
      el.hidden = !an;
      el.querySelectorAll('input, select').forEach((i) => { i.disabled = !an; });
    });
    sel.addEventListener('change', zeigen);
    zeigen();
  });

  document.querySelectorAll('form[data-frage]').forEach((f) => f.addEventListener('submit', (e) => {
    if (!confirm(f.dataset.frage)) e.preventDefault();
  }));
  document.querySelectorAll('select[data-auto]').forEach((s) => s.addEventListener('change', () => s.form.submit()));
  document.querySelectorAll('[data-warten]').forEach((b) => b.form.addEventListener('submit', () => {
    setTimeout(() => { b.disabled = true; b.textContent = b.dataset.warten; }, 0);
  }));

  // Updates ohne Cache-Leeren: neue Version wird beim Öffnen oder Zurückkehren geholt und die Seite einmal still neu geladen
  if ('serviceWorker' in navigator) {
    const sw = navigator.serviceWorker;
    const hatteSw = !!sw.controller;
    let neuLaden = false, geladen = false;
    const beschaeftigt = () => document.body.classList.contains('seite-upload') || document.activeElement?.matches?.('input, textarea, select');
    const jetztNeu = () => { if (geladen) return; geladen = true; location.reload(); };
    sw.addEventListener('controllerchange', () => {
      if (!hatteSw) return;
      if (document.hidden || !beschaeftigt()) jetztNeu(); else neuLaden = true;
    });
    let zuletzt = 0;
    const pruefen = (r) => { if (Date.now() - zuletzt < 30000) return; zuletzt = Date.now(); r.update().catch(() => {}); };
    sw.register('sw.js', { updateViaCache: 'none' }).then((r) => {
      document.addEventListener('visibilitychange', () => {
        if (document.hidden) { if (neuLaden) jetztNeu(); } else pruefen(r);
      });
      addEventListener('pageshow', (e) => { if (e.persisted) pruefen(r); });
    }).catch(() => {});
  }
})();

// Logo auf der Anmeldeseite folgt Finger oder Maus
(() => {
  const box = document.querySelector('.logo-mystisch');
  if (!box || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const karte = box.querySelector('img');
  const neigen = (x, y) => {
    const r = karte.getBoundingClientRect();
    const dx = Math.max(-1, Math.min(1, (x - r.left - r.width / 2) / r.width));
    const dy = Math.max(-1, Math.min(1, (y - r.top - r.height / 2) / r.height));
    box.classList.add('aktiv');
    karte.style.transform = `rotateX(${(-dy * 12).toFixed(1)}deg) rotateY(${(dx * 14).toFixed(1)}deg)`;
  };
  const zurueck = () => { box.classList.remove('aktiv'); karte.style.transform = ''; };
  (box.closest('.login, .start-buehne') || box).addEventListener('pointermove', (e) => neigen(e.clientX, e.clientY));
  box.addEventListener('pointerleave', zurueck);
  box.addEventListener('touchend', zurueck);
})();

// Kopieren und Hell/Dunkel
(() => {
  // Einladungstext in die Zwischenablage
  document.querySelectorAll('[data-kopieren]').forEach((b) => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.kopieren); } catch (_) {
      const t = document.createElement('textarea'); t.value = b.dataset.kopieren; document.body.append(t); t.select(); document.execCommand('copy'); t.remove();
    }
    const alt = b.textContent; b.textContent = 'Kopiert ✓'; setTimeout(() => { b.textContent = alt; }, 1600);
  }));
  // Hell / Dunkel / Wie Gerät
  const themaAnwenden = () => {
    const w = localStorage.getItem('mg10-thema') || 'hell';
    const dunkel = w === 'dunkel' || (w === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.dataset.thema = dunkel ? 'dunkel' : 'hell';
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dunkel ? '#15161c' : '#f7f6fb');
    document.querySelectorAll('[data-thema]').forEach((b) => { if (b.tagName === 'BUTTON') b.setAttribute('aria-pressed', String(b.dataset.thema === w)); });
  };
  document.querySelectorAll('button[data-thema]').forEach((b) => b.addEventListener('click', () => {
    try { localStorage.setItem('mg10-thema', b.dataset.thema); } catch (_) {}
    themaAnwenden();
  }));
  matchMedia('(prefers-color-scheme: dark)').addEventListener?.('change', themaAnwenden);
  themaAnwenden();
  // Stundenplan-Zoom: drei Stufen, per Knopf oder mit zwei Fingern
  const huelle = document.querySelector('.raster-huelle');
  if (huelle) {
    const knopfMinus = document.querySelector('[data-zoom="-1"]');
    const knopfPlus = document.querySelector('[data-zoom="1"]');
    let gemerkt = null;
    try { gemerkt = parseInt(localStorage.getItem('mg10-zoom'), 10); } catch (_) {}
    let stufe = gemerkt >= 1 && gemerkt <= 3 ? gemerkt : (innerWidth < 600 ? 1 : innerWidth < 900 ? 2 : 3);
    const setzen = (n, merken) => {
      stufe = Math.max(1, Math.min(3, n));
      huelle.dataset.stufe = String(stufe);
      knopfMinus.disabled = stufe === 1;
      knopfPlus.disabled = stufe === 3;
      if (merken) try { localStorage.setItem('mg10-zoom', String(stufe)); } catch (_) {}
      const heute = huelle.querySelector('.raster-kopf.heute');
      if (heute && stufe > 1) huelle.scrollLeft = Math.max(0, heute.offsetLeft - 70);
    };
    knopfMinus.addEventListener('click', () => setzen(stufe - 1, true));
    knopfPlus.addEventListener('click', () => setzen(stufe + 1, true));
    let start = 0;
    const abstand = (t) => Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY);
    huelle.addEventListener('touchstart', (e) => { if (e.touches.length === 2) start = abstand(e.touches); }, { passive: true });
    huelle.addEventListener('touchmove', (e) => {
      if (e.touches.length !== 2 || !start) return;
      e.preventDefault();
      const r = abstand(e.touches) / start;
      if (r > 1.25) { setzen(stufe + 1, true); start = abstand(e.touches); }
      else if (r < 0.8) { setzen(stufe - 1, true); start = abstand(e.touches); }
    }, { passive: false });
    huelle.addEventListener('touchend', () => { start = 0; });
    setzen(stufe, false);
  }
  // Termin per Tipp auf Stunde oder Tag
  const dlg = document.getElementById('terminDialog');
  if (dlg && dlg.showModal) {
    const oeffnen = (el) => {
      dlg.querySelector('[name="datum"]').value = el.dataset.datum;
      dlg.querySelector('[name="fach"]').value = el.dataset.fach;
      dlg.querySelector('[data-titel]').textContent = el.dataset.titel;
      dlg.querySelector('[data-info]').textContent = el.dataset.info || '';
      dlg.querySelector('[name="text"]').value = '';
      dlg.showModal();
    };
    document.querySelectorAll('[data-termin]').forEach((el) => {
      el.addEventListener('click', () => oeffnen(el));
      el.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); oeffnen(el); } });
    });
    dlg.querySelector('[data-schliessen]').addEventListener('click', () => dlg.close());
    dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
  }
})();

(() => {
  // Dateiauswahl: im Formular sofort senden bzw. den Namen anzeigen
  document.querySelectorAll('input[type=file][data-autosenden]').forEach((i) => i.addEventListener('change', () => {
    if (!i.files.length) return;
    const s = i.closest('label').querySelector('span'); if (s) s.textContent = 'Wird hochgeladen …';
    i.form.submit();
  }));
  document.querySelectorAll('[data-dateiname]').forEach((s) => {
    const i = s.parentElement.querySelector('input[type=file]'); const t = s.textContent;
    i.addEventListener('change', () => { s.textContent = i.files.length === 1 ? i.files[0].name : i.files.length > 1 ? i.files.length + ' Dateien gewählt' : t; });
  });
})();

// Offline: Hinweis, Senden sperren, Seiten und Lernfelder vorab speichern, beim Abmelden alles löschen
(() => {
  const body = document.body;
  const angemeldet = body.classList.contains('mit-nav');
  let leiste = null;
  const zeigen = () => {
    const off = !navigator.onLine;
    body.classList.toggle('ist-offline', off);
    if (off && !leiste) {
      leiste = document.createElement('div');
      leiste.className = 'offline-leiste'; leiste.setAttribute('role', 'status');
      leiste.innerHTML = '<span class="offline-punkt"></span><span><strong>Offline</strong> Du siehst gespeicherte Inhalte. Hochladen und Eintragen gehen wieder, sobald du Netz hast.</span>';
      body.prepend(leiste);
    } else if (!off && leiste) { leiste.remove(); leiste = null; }
  };
  addEventListener('online', zeigen); addEventListener('offline', zeigen); zeigen();

  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.matches('form[data-cache-leeren], form:has([data-cache-leeren])')) {
      try { navigator.serviceWorker?.controller?.postMessage({ art: 'leeren' }); } catch (_) {}
      if (window.caches) { caches.delete('mg10-seiten'); caches.delete('mg10-dateien'); }
      try { localStorage.removeItem('mg10-vorab'); localStorage.removeItem('mg10-faecher'); } catch (_) {}
    }
    if (!navigator.onLine && (f.method || '').toLowerCase() === 'post') {
      e.preventDefault(); e.stopImmediatePropagation();
      zeigen(); leiste?.classList.remove('wackeln'); void leiste?.offsetWidth; leiste?.classList.add('wackeln');
    }
  }, true);

  if (!angemeldet || !('serviceWorker' in navigator)) return;

  // Hauptseiten und alle Lernfelder im Hintergrund speichern (höchstens alle 30 Minuten)
  const faecher = [...document.querySelectorAll('a.fachzeile-gross')].map((a) => a.href);
  try { if (faecher.length) localStorage.setItem('mg10-faecher', JSON.stringify(faecher)); } catch (_) {}
  const vorab = () => {
    if (!navigator.onLine) return;
    let zuletzt = 0; try { zuletzt = +localStorage.getItem('mg10-vorab') || 0; } catch (_) {}
    if (Date.now() - zuletzt < 30 * 60 * 1000 && !faecher.length) return;
    let liste = []; try { liste = JSON.parse(localStorage.getItem('mg10-faecher') || '[]'); } catch (_) {}
    const urls = [...new Set([new URL('./', location.href).href, new URL('./?s=stundenplan', location.href).href, ...liste])].filter((u) => u.split('#')[0] !== location.href.split('#')[0]);
    navigator.serviceWorker.ready.then((r) => { r.active?.postMessage({ art: 'seiten', urls }); try { localStorage.setItem('mg10-vorab', String(Date.now())); } catch (_) {} });
  };
  setTimeout(vorab, 1500);

  // „Lernfeld offline speichern“
  const knopf = document.querySelector('[data-offline-fach]');
  if (!knopf || !window.caches) return;
  const links = [...new Set([...document.querySelectorAll('a.datei[data-datei]')].map((a) => new URL(a.dataset.datei, location.href).href))];
  const text = knopf.querySelector('span');
  if (!links.length) return;
  knopf.hidden = false;
  const pruefen = async () => {
    const c = await caches.open('mg10-dateien');
    const da = (await Promise.all(links.map((u) => c.match(u)))).filter(Boolean).length;
    knopf.classList.toggle('fertig', da === links.length);
    text.textContent = da === links.length ? `Offline verfügbar · ${links.length} Dateien` : da ? `Offline speichern · ${da} von ${links.length} da` : `Offline speichern · ${links.length} Dateien`;
    return da;
  };
  pruefen();
  knopf.addEventListener('click', async () => {
    if (knopf.classList.contains('laeuft') || knopf.classList.contains('fertig')) return;
    if (!navigator.onLine) { zeigen(); return; }
    knopf.classList.add('laeuft');
    const c = await caches.open('mg10-dateien');
    let n = 0, fehler = 0;
    for (const u of links) {
      text.textContent = `Speichere … ${n} von ${links.length}`;
      if (!(await c.match(u))) {
        try { const r = await fetch(u, { credentials: 'same-origin' }); if (r.ok) await c.put(u, r); else fehler++; } catch (_) { fehler++; }
      }
      n++;
    }
    knopf.classList.remove('laeuft');
    await pruefen();
    if (fehler) text.textContent = `${links.length - fehler} von ${links.length} gespeichert · nochmal tippen`;
  });
})();

// „Neu“-Abzeichen auf den Fachkarten. Was schon gesehen wurde, merkt sich nur dieses Gerät (localStorage).
// Der Stand je Fach kommt frisch vom Server (stand.php), damit es auch stimmt, wenn die Seite aus dem Cache kommt.
(() => {
  const KEY = 'mg10-gesehen';
  const lesen = () => { try { const g = JSON.parse(localStorage.getItem(KEY) || 'null'); return g && typeof g === 'object' ? g : null; } catch (_) { return null; } };
  const schreiben = (g) => { try { localStorage.setItem(KEY, JSON.stringify(g)); } catch (_) {} };

  // Fachseite geöffnet: alles bis zum Stand dieser Seite gilt als gesehen
  const kopf = document.querySelector('[data-fach-gesehen]');
  if (kopf && kopf.dataset.stand) {
    const g = lesen() || {}; g.f = g.f || {};
    const id = kopf.dataset.fachGesehen;
    if (!g.f[id] || kopf.dataset.stand > g.f[id]) { g.f[id] = kopf.dataset.stand; schreiben(g); }
  }

  const karten = [...document.querySelectorAll('a.fachzeile-gross[data-fach]')];
  if (!karten.length) return;
  const anwenden = (staende) => {
    const g = lesen() || {}; g.f = g.f || {};
    const ersterBesuch = !g.basis;   // neues Gerät: der jetzige Stand gilt als gesehen
    karten.forEach((a) => {
      const id = a.dataset.fach;
      if (staende && staende[id] && staende[id] > (a.dataset.stand || '')) a.dataset.stand = staende[id];
      const t = a.dataset.stand || '';
      if (ersterBesuch && t && !g.f[id]) g.f[id] = t;
      const neu = !!t && !(g.f[id] && g.f[id] >= t);
      const zeichen = a.querySelector('.neu-abzeichen');
      if (zeichen) zeichen.hidden = !neu;
      a.classList.toggle('ist-neu', neu);
    });
    if (ersterBesuch) { g.basis = 1; schreiben(g); }
  };
  const holen = () => {
    if (!navigator.onLine) return;
    fetch('stand.php', { cache: 'no-store', credentials: 'same-origin' })
      .then((r) => (r.ok ? r.json() : null))
      .then((d) => { if (d && d.staende) anwenden(d.staende); })
      .catch(() => {});
  };
  anwenden(null);
  holen();
  addEventListener('pageshow', (e) => { if (e.persisted) { anwenden(null); holen(); } });
  document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') holen(); });
})();

// Fachseite: Suchen und Sortieren der Zeilenlisten (Blätter, Klassenarbeiten). Die Sortierwahl merkt sich nur dieses Gerät.
(() => {
  const werkzeug = document.querySelector('[data-listen-werkzeug]');
  if (!werkzeug) return;
  const listen = [...document.querySelectorAll('[data-sortierbar]')];
  const feld = werkzeug.querySelector('[data-listen-suche]');
  const knoepfe = [...werkzeug.querySelectorAll('[data-sort]')];
  const zahl = document.querySelector('[data-zeilen-zahl]');
  const KEY = 'mg10-sortierung';
  const norm = (s) => (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ß/g, 'ss');
  const abc = new Intl.Collator('de', { numeric: true, sensitivity: 'base' });
  const zeilen = (l) => [...l.querySelectorAll(':scope > .zeile')];
  listen.forEach((l) => zeilen(l).forEach((z) => { z.dataset.n = norm(z.dataset.such); }));

  const sortieren = (art) => {
    knoepfe.forEach((k) => k.setAttribute('aria-pressed', String(k.dataset.sort === art)));
    const vgl = (a, b) => {
      if (art === 'abc') return abc.compare(a.dataset.titel, b.dataset.titel);
      const da = a.dataset.datum || '', db = b.dataset.datum || '';
      if (da !== db) { if (!da) return 1; if (!db) return -1; return art === 'neu' ? (da < db ? 1 : -1) : (da < db ? -1 : 1); }
      return abc.compare(a.dataset.titel, b.dataset.titel);
    };
    listen.forEach((l) => { const ende = l.querySelector('.zeilen-leer'); zeilen(l).sort(vgl).forEach((z) => l.insertBefore(z, ende)); });
  };
  const filtern = () => {
    const teile = norm(feld.value).split(/\s+/).filter(Boolean);
    let da = 0, alle = 0;
    listen.forEach((l, i) => {
      let sichtbar = 0;
      zeilen(l).forEach((z) => { const ok = teile.every((t) => z.dataset.n.includes(t)); z.hidden = !ok; if (ok) sichtbar++; if (i === 0) { alle++; if (ok) da++; } });
      const leer = l.querySelector('.zeilen-leer'); if (leer) leer.hidden = sichtbar > 0;
    });
    if (zahl) { zahl.hidden = !teile.length; zahl.textContent = `${da} von ${alle} ${alle === 1 ? 'Blatt' : 'Blättern'}`; }
  };

  let art = 'neu';
  try { const g = localStorage.getItem(KEY); if (['neu', 'alt', 'abc'].includes(g)) art = g; } catch (_) {}
  sortieren(art);
  knoepfe.forEach((k) => k.addEventListener('click', () => { sortieren(k.dataset.sort); try { localStorage.setItem(KEY, k.dataset.sort); } catch (_) {} }));
  feld.addEventListener('input', filtern);
  feld.addEventListener('keydown', (e) => { if (e.key === 'Escape') { feld.value = ''; filtern(); } if (e.key === 'Enter') feld.blur(); });
  if (feld.value) filtern();
})();
