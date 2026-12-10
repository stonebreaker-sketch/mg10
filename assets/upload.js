// Upload: einzelne Dateien oder ganze Ordner (auch mit Unterordnern).
// 1. Auf dem Gerät Prüfsummen bilden, 2. mit dem Server abgleichen, 3. nur Fehlendes hochladen,
// 4. der Server ordnet zu (KI + Ordnernamen) und reicht ein; nur Unklares kommt als Rückfrage.
(() => {
  const D = window.MG10;
  if (!D) return;
  const $ = (s, el = document) => el.querySelector(s);
  const MAX = 6 * 1024 * 1024;
  const GLEICHZEITIG = 3;
  const TYPEN = { pdf: 'application/pdf', jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png' };

  const abgleich = $('#abgleich'), balken = $('#balken'), abgleichTitel = $('#abgleichTitel'), abgleichText = $('#abgleichText');
  const liste = $('#liste'), ablage = $('#ablage');
  const ueber = $('#uebersprungen'), ueberText = $('#uebersprungenText'), ueberListe = $('#uebersprungenListe');
  const abschluss = $('#abschluss'), abschlussText = $('#abschlussText'), abschlussKnopf = $('#abschlussKnopf');

  const z = { gefunden: 0, da: 0, neu: 0, eingeordnet: 0, pruefen: 0, fehler: 0 };
  const gesehen = new Set();      // Prüfsummen, die in dieser Sitzung schon dran waren
  const eintraege = [];
  let warteschlange = [], laufend = 0, phase = '', abgebrochen = false;
  // Kennung dieses Upload-Durchgangs: damit lässt sich alles auf einmal zurücknehmen
  const lauf = (crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random()).replace(/[^a-z0-9]/g, '').slice(0, 32);
  const stopp = new AbortController();
  const abbrechenKnopf = $('#abbrechenKnopf');

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fachVon = (id) => D.faecher.find((f) => f.id === Number(id));
  const blattVon = (id) => D.blaetter.find((b) => b.id === Number(id));
  const fachOptionen = (gewaehlt) => '<option value="">Bitte wählen</option>' + D.faecher.map((f) =>
    `<option value="${f.id}" ${f.id === gewaehlt ? 'selected' : ''}>${esc(f.kuerzel)} · ${esc(f.name)}</option>`).join('');
  const blattOptionen = (art, gewaehlt) => '<option value="">Bitte wählen</option>' + D.blaetter
    .filter((b) => (art === 'loesung' ? !b.loesung : !b.leer) || b.id === gewaehlt)
    .map((b) => `<option value="${b.id}" ${b.id === gewaehlt ? 'selected' : ''}>${esc(b.kuerzel)} · ${esc(b.titel)}</option>`).join('');

  async function senden(daten, signal) {
    daten.append('csrf', D.csrf);
    const r = await fetch('api.php', { method: 'POST', body: daten, credentials: 'same-origin', signal });
    let j = {};
    try { j = await r.json(); } catch (e) { j = { fehler: 'Keine Antwort vom Server (' + r.status + ').' }; }
    if (!r.ok || j.fehler) throw new Error(j.fehler || 'Fehler ' + r.status);
    return j;
  }

  // ---------- Anzeige ----------
  function zahlen() {
    for (const k of ['gefunden', 'da', 'neu', 'eingeordnet']) $(`[data-z="${k}"]`).textContent = z[k];
    const fertig = z.eingeordnet + z.fehler;
    const anteil = phase === 'hochladen' ? (z.neu ? fertig / z.neu : 1) : Number(balken.dataset.anteil || 0);
    balken.style.width = Math.round(Math.min(1, anteil) * 100) + '%';
    const n = ueberListe.children.length;
    ueber.hidden = !n;
    ueberText.textContent = n === 1 ? '1 Datei übersprungen' : `${n} Dateien übersprungen`;
    liste.hidden = !eintraege.length;

    const offen = 0;
    const aktiv = laufend + warteschlange.length;
    abschluss.hidden = !eintraege.length && phase !== 'pruefen';
    abbrechenKnopf.textContent = (phase === 'hochladen' && !aktiv) ? 'Alles zurücknehmen' : 'Abbrechen';
    abbrechenKnopf.hidden = !z.eingeordnet && !aktiv && phase !== 'pruefen';
    if (phase === 'pruefen') {
      abschlussText.textContent = 'Wird geprüft …';
      abschlussKnopf.hidden = true;
    } else if (phase === 'hochladen' && aktiv) {
      abgleichTitel.textContent = 'Wird hochgeladen und einsortiert …';
      abgleichText.textContent = `${fertig} von ${z.neu} fertig. Bitte die Seite offen lassen.`;
      abschlussText.textContent = `${fertig} von ${z.neu} fertig …`;
      abschlussKnopf.hidden = true;
    } else if (phase === 'hochladen') {
      abgleichTitel.textContent = z.neu ? 'Fertig einsortiert' : 'Alles schon da';
      abgleichText.textContent = z.neu
        ? `${z.eingeordnet} eingereicht und einsortiert${offen ? `, ${offen} ${offen === 1 ? 'braucht' : 'brauchen'} dich noch` : ''}${z.fehler ? `, ${z.fehler} mit Fehler` : ''}.`
        : 'Es fehlt nichts. Danke!';
      abschlussText.textContent = offen ? `${offen} ${offen === 1 ? 'Blatt braucht' : 'Blätter brauchen'} dich`
        : z.fehler ? `${z.fehler} ${z.fehler === 1 ? 'Datei' : 'Dateien'} mit Fehler` : (z.neu ? 'Fertig, danke! ✓' : 'Nichts Neues dabei');
      abschlussKnopf.hidden = false;
      abschlussKnopf.textContent = offen || z.fehler ? 'Ansehen' : 'Fertig';
      abschluss.hidden = !eintraege.length && !z.gefunden;
    }
  }

  function ueberspringen(name, pfad, grund) {
    const li = document.createElement('li');
    li.innerHTML = `<strong>${esc(name)}</strong><small>${pfad ? esc(pfad) + ' · ' : ''}${esc(grund)}</small>`;
    ueberListe.append(li);
  }

  function zeileBauen(e) {
    const li = document.createElement('li');
    li.className = 'datei-zeile laedt';
    const bild = e.datei.type.startsWith('image/') ? `<img src="${URL.createObjectURL(e.datei)}" alt="">` : '<span class="pdf">PDF</span>';
    li.innerHTML = `<span class="dz-bild">${bild}</span>
      <span class="dz-text"><strong>${esc(e.datei.name)}</strong><small>${esc(e.pfad || 'wartet …')}</small></span>
      <span class="dz-status"><span class="kreisel" aria-label="lädt"></span></span>
      <div class="dz-mehr" hidden></div>`;
    liste.append(li);
    return li;
  }

  function zeileEingereicht(e) {
    const f = e.formDaten || e.v;
    const fach = f.art === 'neu' ? fachVon(f.fach_id) : null;
    const b = f.art !== 'neu' ? blattVon(f.blatt_id) : null;
    const kuerzel = fach ? fach.kuerzel : (b ? b.kuerzel : '');
    const farbe = (fach || D.faecher.find((x) => x.kuerzel === kuerzel) || {}).farbe || ['#5a51b8', '#e3e0f8'];
    const was = f.art === 'neu' ? (f.als === 'loesung' ? 'Neues Blatt mit Lösung' : 'Neues Blatt') : (f.art === 'loesung' ? 'Fehlende Lösung' : 'Fehlende leere Fassung');
    e.el.className = 'datei-zeile fertig';
    e.el.style.cssText = `--f:${farbe[0]};--fh:${farbe[1]}`;
    $('.dz-text', e.el).innerHTML = `<strong>${esc(b ? b.titel : f.titel)}</strong><small><span class="fach-chip">${esc(kuerzel || '?')}</span> ${was}</small>`;
    if (e.pruefen) {
      $('.dz-text small', e.el).insertAdjacentHTML('beforeend', ' <span class="dz-jonas">· Jonas schaut drüber</span>');
    }
    $('.dz-status', e.el).innerHTML = '<span class="haken" aria-label="eingereicht">✓</span>';
  }

  function zeileFehler(e, text) {
    e.status = 'fehler';
    e.el.className = 'datei-zeile abgewiesen';
    $('.dz-text small', e.el).textContent = text;
    $('.dz-status', e.el).innerHTML = '<button type="button" class="knopf pille klein" data-nochmal>Nochmal</button>';
    $('[data-nochmal]', e.el).addEventListener('click', () => {
      z.fehler--;
      e.status = 'laedt'; e.versuche = 0;
      e.el.className = 'datei-zeile laedt';
      $('.dz-status', e.el).innerHTML = '<span class="kreisel" aria-label="lädt"></span>';
      warteschlange.push(e);
      weiter();
    });
  }

  // ---------- Hochladen ----------
  async function hochladen(e) {
    $('.dz-text small', e.el).textContent = e.pfad || (D.ki ? 'Wird gelesen …' : 'Wird hochgeladen …');
    const d = new FormData();
    d.append('aktion', 'hochladen');
    d.append('auto', '1');
    d.append('pfad', e.pfad);
    d.append('lauf', lauf);
    try {
      // Inhalt selbst einlesen und als neue Datei schicken: robuster bei Ordnern und Namen mit Umlauten
      let teil = e.datei;
      try { teil = new File([await e.datei.arrayBuffer()], e.datei.name, { type: typVon(e.datei) }); } catch (err) { teil = e.datei; }
      d.append('datei', teil, e.datei.name);
      if (abgebrochen) return;
      const j = await senden(d, stopp.signal);
      if (j.abgebrochen || abgebrochen) return;
      if (j.doppelt) {
        z.neu--; z.da++;   // gleicher Inhalt schon in der Datenbank: still weg, steht in der Übersicht
        ueberspringen(e.datei.name, e.pfad, j.doppelt.replace(/\.$/, ''));
        e.el.remove();
        eintraege.splice(eintraege.indexOf(e), 1);
        return;
      }
      e.id = j.id;
      e.v = j.vorschlag;
      e.pruefen = !!j.pruefen;
      e.status = 'eingereicht'; z.eingeordnet++;
      const b = blattVon(e.v.blatt_id);
      if (b && e.v.art === 'loesung') b.loesung = true;
      if (b && e.v.art === 'leer') b.leer = true;
      zeileEingereicht(e);
    } catch (err) {
      if (abgebrochen) return;
      // Verbindung kurz weg (z. B. im Funkloch): bis zu zweimal neu versuchen
      if (err instanceof TypeError && (e.versuche = (e.versuche || 0) + 1) <= 2) {
        await new Promise((ok) => setTimeout(ok, 1500 * e.versuche));
        return hochladen(e);
      }
      z.fehler++;
      zeileFehler(e, err instanceof TypeError ? 'Verbindung unterbrochen. Bitte nochmal versuchen.' : err.message);
    }
  }

  function weiter() {
    while (laufend < GLEICHZEITIG && warteschlange.length) {
      const e = warteschlange.shift();
      laufend++;
      hochladen(e).finally(() => { laufend--; zahlen(); weiter(); });
    }
    zahlen();
  }

  // ---------- Dateien sammeln ----------
  const ignorieren = (name, pfad) => name.startsWith('.') || name.startsWith('~$') || /^(thumbs\.db|desktop\.ini|icon\r?)$/i.test(name) || /(^|\/)__MACOSX(\/|$)/.test(pfad);

  function typVon(datei) {
    if (Object.values(TYPEN).includes(datei.type)) return datei.type;
    const endung = (datei.name.split('.').pop() || '').toLowerCase();
    return TYPEN[endung] || '';
  }

  function grundFuer(datei) {
    const endung = (datei.name.split('.').pop() || '').toLowerCase();
    if (['heic', 'heif'].includes(endung)) return 'HEIC-Foto, bitte als JPG speichern';
    if (['doc', 'docx', 'pages', 'odt'].includes(endung)) return 'Textdatei, bitte als PDF exportieren';
    if (['numbers', 'xls', 'xlsx', 'key', 'ppt', 'pptx'].includes(endung)) return 'bitte als PDF exportieren';
    return 'Dateityp geht nicht (nur PDF, JPG, PNG)';
  }

  async function pruefsumme(datei) {
    const puffer = await datei.arrayBuffer();
    const h = await crypto.subtle.digest('SHA-256', puffer);
    return [...new Uint8Array(h)].map((b) => b.toString(16).padStart(2, '0')).join('');
  }

  async function starten(funde) {
    funde = funde.filter((x) => !ignorieren(x.datei.name, x.pfad));
    if (!funde.length) return;
    funde.sort((a, b) => (a.pfad + '/' + a.datei.name).localeCompare(b.pfad + '/' + b.datei.name, 'de', { numeric: true }));
    abgleich.hidden = false;
    abgleich.scrollIntoView({ behavior: 'smooth', block: 'start' });
    phase = 'pruefen';
    z.gefunden += funde.length;
    abgleichTitel.textContent = `${funde.length} ${funde.length === 1 ? 'Datei' : 'Dateien'} gefunden`;
    abgleichText.textContent = 'Wird mit dem Server abgeglichen …';

    // 1. Typ und Größe, 2. Prüfsumme auf dem Gerät
    const kandidaten = [];
    const imOrdner = new Map();
    let i = 0;
    for (const x of funde) {
      if (abgebrochen) return;
      i++;
      balken.dataset.anteil = String(i / funde.length * 0.9);
      zahlen();
      const typ = typVon(x.datei);
      if (!typ) { ueberspringen(x.datei.name, x.pfad, grundFuer(x.datei)); continue; }
      if (x.datei.size > MAX) { ueberspringen(x.datei.name, x.pfad, 'größer als 6 MB, bitte verkleinern'); continue; }
      let sha = '';
      try { if (crypto.subtle) sha = await pruefsumme(x.datei); } catch (err) { sha = ''; }
      if (sha && (imOrdner.has(sha) || gesehen.has(sha))) {
        z.da++;
        ueberspringen(x.datei.name, x.pfad, imOrdner.has(sha) ? 'doppelt, gleich wie „' + imOrdner.get(sha) + '“' : 'eben schon dabei gewesen');
        continue;
      }
      if (sha) { imOrdner.set(sha, x.datei.name); gesehen.add(sha); }
      kandidaten.push({ ...x, sha });
    }

    // 3. Abgleich mit dem Server
    let bekannt = {};
    const shas = kandidaten.map((k) => k.sha).filter(Boolean);
    if (shas.length) {
      try {
        const d = new FormData();
        d.append('aktion', 'abgleich');
        d.append('shas', JSON.stringify(shas));
        bekannt = (await senden(d)).bekannt || {};
      } catch (err) {
        abgleichText.textContent = 'Abgleich ging nicht, der Server prüft beim Hochladen selbst.';
      }
    }
    const neu = [];
    for (const k of kandidaten) {
      if (k.sha && bekannt[k.sha]) { z.da++; ueberspringen(k.datei.name, k.pfad, 'schon da: ' + bekannt[k.sha]); }
      else neu.push(k);
    }
    balken.dataset.anteil = '1';

    // 4. Nur Fehlendes hochladen
    phase = 'hochladen';
    z.neu += neu.length;
    for (const k of neu) {
      const e = { datei: k.datei, pfad: k.pfad, sha: k.sha, id: 0, status: 'laedt', v: null, formDaten: null };
      e.el = zeileBauen(e);
      eintraege.push(e);
      warteschlange.push(e);
    }
    weiter();
  }

  async function ausDrop(dt) {
    const eintraegeDrop = [...(dt.items || [])].map((it) => (it.kind === 'file' && it.webkitGetAsEntry ? it.webkitGetAsEntry() : null)).filter(Boolean);
    if (!eintraegeDrop.length) return [...dt.files].map((datei) => ({ datei, pfad: '' }));
    const aus = [];
    const lesen = (r) => new Promise((ok, nein) => r.readEntries(ok, nein));
    async function lauf(eintrag, pfad) {
      if (eintrag.isFile) {
        const datei = await new Promise((ok, nein) => eintrag.file(ok, nein));
        aus.push({ datei, pfad });
      } else if (eintrag.isDirectory) {
        const unter = pfad ? pfad + '/' + eintrag.name : eintrag.name;
        const r = eintrag.createReader();
        let teil;
        do { teil = await lesen(r); for (const t of teil) await lauf(t, unter); } while (teil.length);
      }
    }
    for (const e of eintraegeDrop) await lauf(e, '');
    return aus;
  }

  const ausAuswahl = (input) => [...input.files].map((datei) => {
    const rel = datei.webkitRelativePath || '';
    return { datei, pfad: rel.includes('/') ? rel.slice(0, rel.lastIndexOf('/')) : '' };
  });

  for (const id of ['dateien', 'ordner']) {
    const input = document.getElementById(id);
    input.addEventListener('change', () => { const f = ausAuswahl(input); setTimeout(() => { input.value = ''; }, 0); starten(f); });
  }
  ['dragover', 'dragenter'].forEach((t) => ablage.addEventListener(t, (ev) => { ev.preventDefault(); ablage.classList.add('drueber'); }));
  ['dragleave', 'drop'].forEach((t) => ablage.addEventListener(t, () => ablage.classList.remove('drueber')));
  ablage.addEventListener('drop', async (ev) => { ev.preventDefault(); starten(await ausDrop(ev.dataTransfer)); });

  // iPhone/iPad: Ordnerauswahl gibt es dort nicht, stattdessen Hinweis
  const ios = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const ordnerGeht = 'webkitdirectory' in document.createElement('input');
  if (ios || !ordnerGeht) { $('#ordnerKnopf').hidden = true; if (ios) $('#iosHinweis').hidden = false; }

  abbrechenKnopf.addEventListener('click', async () => {
    const frage = z.eingeordnet ? `Upload abbrechen? Die ${z.eingeordnet} schon hochgeladenen Dateien werden wieder gelöscht.` : 'Upload abbrechen?';
    if (!confirm(frage)) return;
    abgebrochen = true;
    warteschlange = [];
    stopp.abort();
    abbrechenKnopf.disabled = abschlussKnopf.disabled = true;
    abschlussText.textContent = 'Wird abgebrochen …';
    try { const d = new FormData(); d.append('aktion', 'abbrechen'); d.append('lauf', lauf); await senden(d); } catch (err) {}
    location.reload();
  });

  abschlussKnopf.addEventListener('click', () => {
    const erste = eintraege.find((x) => x.status === 'fehler');
    if (erste) erste.el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    else location.reload();
  });

  window.addEventListener('beforeunload', (ev) => {
    if (!abgebrochen && (laufend || warteschlange.length || phase === 'pruefen')) { ev.preventDefault(); ev.returnValue = ''; }
  });
})();
