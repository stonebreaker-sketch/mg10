// Datei-Ansicht mit Zurück-Knopf: PDF (alle Seiten, über pdf.js) oder Bild. Adresse: ansehen.html#id=3&art=leer&t=Titel
const p = new URLSearchParams(location.hash.slice(1));
const id = parseInt(p.get('id') || '0', 10);
const art = ['leer', 'loesung', 'termin', 'eingang', 'ka'].includes(p.get('art')) ? p.get('art') : 'leer';
const titel = (p.get('t') || '').slice(0, 150) || 'Blatt';
const quelle = `datei.php?id=${id}&art=${art}`;
const $ = (s) => document.querySelector(s);
const flaeche = $('#flaeche'), laedt = $('#laedt');

$('#titel').textContent = titel;
$('#untertitel').textContent = { leer: 'Leeres Blatt', loesung: 'Lösung', termin: 'Datei zum Termin', eingang: 'Upload im Eingang', ka: 'Klassenarbeit' }[art];
document.title = titel + ' · MG10';

// Zurück: in der App-Geschichte zurück, sonst zur Startseite
$('#zurueck').addEventListener('click', () => {
  const vonHier = document.referrer && new URL(document.referrer).origin === location.origin;
  if (history.length > 1 && vonHier) history.back(); else location.href = './';
});

function fehler(text) {
  laedt.innerHTML = `<span class="ansehen-fehler">${text}</span>`;
}

async function teilenEinrichten(blob, typ) {
  const endung = typ === 'application/pdf' ? 'pdf' : typ === 'image/png' ? 'png' : 'jpg';
  const name = titel.replace(/[\\/:*?"<>|]+/g, ' ').trim() + (art === 'loesung' ? ' (Lösung)' : '') + '.' + endung;
  const datei = new File([blob], name, { type: typ });
  const knopf = $('#teilen');
  knopf.hidden = false;
  knopf.addEventListener('click', async () => {
    if (navigator.canShare && navigator.canShare({ files: [datei] })) {
      try { await navigator.share({ files: [datei], title: titel }); } catch (_) {}
    } else {
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob); a.download = name;
      document.body.append(a); a.click(); a.remove();
    }
  });
}

async function pdfZeigen(daten) {
  const pdfjs = await import('./pdfjs/pdf.min.js');
  pdfjs.GlobalWorkerOptions.workerSrc = new URL('./pdfjs/pdf.worker.min.js', import.meta.url).href;
  const doc = await pdfjs.getDocument({ data: daten, isEvalSupported: false }).promise;
  laedt.remove();
  const seiten = [];
  for (let n = 1; n <= doc.numPages; n++) {
    const s = await doc.getPage(n);
    const vp = s.getViewport({ scale: 1 });
    const box = document.createElement('div');
    box.className = 'ansehen-seite';
    box.style.aspectRatio = `${vp.width} / ${vp.height}`;
    box.dataset.n = n;
    flaeche.append(box);
    seiten.push([box, s]);
  }
  if (doc.numPages > 1) $('#untertitel').textContent += ` · ${doc.numPages} Seiten`;
  const zeichnen = async (box, s) => {
    if (box.dataset.fertig) return;
    box.dataset.fertig = '1';
    const breite = box.clientWidth * Math.min(window.devicePixelRatio || 1, 2) * 1.5;   // etwas mehr, damit Zoomen scharf bleibt
    const vp = s.getViewport({ scale: breite / s.getViewport({ scale: 1 }).width });
    const c = document.createElement('canvas');
    c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
    box.append(c);
    await s.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise;
  };
  const beobachter = new IntersectionObserver((eintraege) => {
    for (const e of eintraege) if (e.isIntersecting) { const [box, s] = seiten[e.target.dataset.n - 1]; zeichnen(box, s); }
  }, { rootMargin: '600px 0px' });
  seiten.forEach(([box]) => beobachter.observe(box));
}

(async () => {
  if (!id) return fehler('Datei nicht gefunden.');
  let r;
  try { r = await fetch(quelle, { credentials: 'same-origin' }); } catch (_) { return fehler('Keine Verbindung. Offline gespeicherte Blätter gehen trotzdem.'); }
  if (r.status === 403) { location.href = './'; return; }
  if (!r.ok) return fehler('Datei nicht gefunden.');
  const typ = (r.headers.get('Content-Type') || '').split(';')[0];
  const blob = await r.blob();
  teilenEinrichten(blob, typ);
  if (typ.startsWith('image/')) {
    const img = new Image();
    img.alt = titel;
    img.className = 'ansehen-bild';
    img.src = URL.createObjectURL(blob);
    laedt.remove();
    flaeche.append(img);
    return;
  }
  try { await pdfZeigen(new Uint8Array(await blob.arrayBuffer())); }
  catch (e) {
    // Notlösung: eingebauter Betrachter des Geräts
    laedt.remove();
    const o = document.createElement('iframe');
    o.className = 'ansehen-notfall'; o.src = URL.createObjectURL(blob); o.title = titel;
    flaeche.append(o);
  }
})();
