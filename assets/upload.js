// Upload: mehrere Dateien, je Blatt eine Karte mit Vorschlag der KI, Speichern pro Blatt oder alle auf einmal.
(() => {
  const D = window.MG10;
  if (!D) return;
  const $ = (s, el = document) => el.querySelector(s);
  const eingabe = $('#dateien'), ablage = $('#ablage'), leiste = $('#leiste'), karten = $('#karten');
  const abschluss = $('#abschluss'), abschlussText = $('#abschlussText'), alleKnopf = $('#alleSpeichern');
  const MAX = 6 * 1024 * 1024;
  const eintraege = [];        // { id, karte, kachel, status: 'laedt'|'offen'|'fertig'|'fehler' }
  let warteschlange = [], laufend = 0;

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fachOptionen = (gewaehlt) => '<option value="">Bitte wählen</option>' + D.faecher.map((f) =>
    `<option value="${f.id}" ${f.id === gewaehlt ? 'selected' : ''}>${esc(f.kuerzel)} · ${esc(f.name)}</option>`).join('');
  const blattOptionen = (art, gewaehlt) => '<option value="">Bitte wählen</option>' + D.blaetter
    .filter((b) => (art === 'loesung' ? !b.loesung : !b.leer) || b.id === gewaehlt)
    .map((b) => `<option value="${b.id}" ${b.id === gewaehlt ? 'selected' : ''}>${esc(b.kuerzel)} · ${esc(b.titel)}</option>`).join('');

  async function senden(daten) {
    daten.append('csrf', D.csrf);
    const r = await fetch('api.php', { method: 'POST', body: daten, credentials: 'same-origin' });
    let j = {};
    try { j = await r.json(); } catch (e) { j = { fehler: 'Keine Antwort vom Server (' + r.status + ').' }; }
    if (!r.ok || j.fehler) throw new Error(j.fehler || 'Fehler ' + r.status);
    return j;
  }

  function zaehlen() {
    const offen = eintraege.filter((e) => e.status === 'offen').length;
    const fertig = eintraege.filter((e) => e.status === 'fertig').length;
    const laedt = eintraege.filter((e) => e.status === 'laedt').length;
    abschluss.hidden = !eintraege.length;
    leiste.hidden = !eintraege.length;
    abschlussText.textContent = laedt ? `${laedt} wird gelesen …` : `${fertig} von ${eintraege.filter((e) => e.status !== 'fehler' && e.status !== 'weg').length} gespeichert`;
    alleKnopf.disabled = !offen;
    alleKnopf.textContent = offen ? 'Beenden und speichern' : (fertig ? 'Alles gespeichert ✓' : 'Beenden und speichern');
  }

  function kachelBauen(datei) {
    const k = document.createElement('button');
    k.type = 'button';
    k.className = 'kachel laedt';
    if (datei.type.startsWith('image/')) {
      const img = new Image();
      img.src = URL.createObjectURL(datei);
      img.alt = '';
      k.append(img);
    } else {
      k.innerHTML = '<span class="pdf">PDF</span>';
    }
    const name = document.createElement('small');
    name.textContent = datei.name;
    k.append(name);
    leiste.append(k);
    return k;
  }

  function karteBauen(datei, kachel) {
    const karte = document.createElement('div');
    karte.className = 'karte blattkarte laedt';
    karte.innerHTML = `<div class="kartenkopf"><strong>${esc(datei.name)}</strong><span class="ki-status">${D.ki ? 'Wird hochgeladen und gelesen …' : 'Wird hochgeladen …'}</span></div>`;
    karten.append(karte);
    kachel.addEventListener('click', () => karte.scrollIntoView({ behavior: 'smooth', block: 'center' }));
    return karte;
  }

  function formular(e, v) {
    const k = e.karte;
    k.classList.remove('laedt');
    k.insertAdjacentHTML('beforeend', `
      ${v.warnung ? `<div class="warnung">${esc(v.warnung)}</div>` : ''}
      ${v.hinweis ? `<p class="ki-hinweis">${v.ki ? '<b>Erkannt:</b> ' : ''}${esc(v.hinweis)}</p>` : ''}
      <form class="formular" novalidate>
        <label>Was ist es?
          <select name="art">
            <option value="neu">Neues Arbeitsblatt</option>
            <option value="loesung">Lösung zu einem Blatt, das es schon gibt</option>
            <option value="leer">Leere Fassung zu einem Blatt, das es schon gibt</option>
          </select>
        </label>
        <div data-teil="neu">
          <div class="schalter" role="radiogroup" aria-label="Zustand">
            <label><input type="radio" name="als" value="leer"> Leer</label>
            <label><input type="radio" name="als" value="loesung"> Ausgefüllt (Lösung)</label>
          </div>
          <label>Lernfeld / Fach<select name="fach_id">${fachOptionen(v.fach_id)}</select></label>
          <label>Titel<input name="titel" maxlength="150" value="${esc(v.titel)}"></label>
          <label>Thema<input name="thema" maxlength="200" value="${esc(v.thema)}" placeholder="Stichworte, optional"></label>
        </div>
        <div data-teil="vorhanden"><label>Zu welchem Blatt?<select name="blatt_id"></select></label></div>
        <label class="check" data-teil="lesbar"><input type="checkbox" name="lesbar" value="1"> Gut lesbar, kein Name, keine Klassenarbeit</label>
        <div class="fehlertext" hidden></div>
        <div class="reihe kartenknoepfe">
          <button type="submit" class="knopf haupt">Speichern</button>
          <button type="button" class="knopf klein" data-weg>Entfernen</button>
        </div>
      </form>
      <div class="fertig-text">✓ Gespeichert. Wartet jetzt auf die Freigabe.</div>`);
    const f = $('form', k);
    f.art.value = v.art;
    f.querySelector(`input[name="als"][value="${v.als}"]`).checked = true;
    const blattSel = f.blatt_id;
    const aktualisieren = () => {
      const art = f.art.value;
      const vorher = Number(blattSel.value) || v.blatt_id;
      $('[data-teil="neu"]', f).hidden = art !== 'neu';
      $('[data-teil="vorhanden"]', f).hidden = art === 'neu';
      if (art !== 'neu') blattSel.innerHTML = blattOptionen(art, vorher);
      const loesung = art === 'loesung' || (art === 'neu' && f.als.value === 'loesung');
      $('[data-teil="lesbar"]', f).hidden = !loesung;
    };
    f.art.addEventListener('change', aktualisieren);
    f.querySelectorAll('input[name="als"]').forEach((r) => r.addEventListener('change', aktualisieren));
    aktualisieren();
    f.addEventListener('submit', (ev) => { ev.preventDefault(); speichern(e); });
    $('[data-weg]', f).addEventListener('click', async () => {
      try { const d = new FormData(); d.append('aktion', 'verwerfen'); d.append('id', e.id); await senden(d); } catch (err) {}
      e.status = 'weg';
      k.remove(); e.kachel.remove();
      eintraege.splice(eintraege.indexOf(e), 1);
      zaehlen();
    });
    e.status = 'offen';
    e.kachel.classList.remove('laedt');
  }

  async function speichern(e) {
    if (e.status !== 'offen') return true;
    const f = $('form', e.karte);
    const fehler = $('.fehlertext', f);
    const d = new FormData(f);
    d.append('aktion', 'speichern');
    d.append('id', e.id);
    const knopf = $('button[type="submit"]', f);
    knopf.disabled = true; knopf.textContent = 'Speichert …';
    try {
      await senden(d);
      e.status = 'fertig';
      e.karte.classList.add('fertig', 'bing');
      e.kachel.classList.add('fertig', 'bing');
      f.querySelectorAll('input, select, button').forEach((x) => { x.disabled = true; });
      fehler.hidden = true;
      // gespeichertes Blatt fehlt jetzt nicht mehr (für weitere Karten)
      const b = D.blaetter.find((x) => x.id === Number(f.blatt_id.value));
      if (b && f.art.value === 'loesung') b.loesung = true;
      if (b && f.art.value === 'leer') b.leer = true;
      zaehlen();
      return true;
    } catch (err) {
      fehler.textContent = err.message; fehler.hidden = false;
      knopf.disabled = false; knopf.textContent = 'Speichern';
      return false;
    }
  }

  async function verarbeiten(datei) {
    const kachel = kachelBauen(datei);
    const e = { id: 0, kachel, karte: karteBauen(datei, kachel), status: 'laedt' };
    eintraege.push(e);
    zaehlen();
    const fehlschlag = (text) => {
      e.status = 'fehler';
      e.karte.classList.remove('laedt'); e.karte.classList.add('abgewiesen');
      e.kachel.classList.remove('laedt'); e.kachel.classList.add('abgewiesen');
      $('.ki-status', e.karte).textContent = text;
      zaehlen();
    };
    if (datei.size > MAX) return fehlschlag('Größer als 6 MB. Bitte verkleinern.');
    if (!/^(application\/pdf|image\/jpeg|image\/png)$/.test(datei.type)) return fehlschlag('Nur PDF, JPG oder PNG.');
    const d = new FormData();
    d.append('aktion', 'hochladen');
    d.append('datei', datei);
    try {
      const j = await senden(d);
      e.id = j.id;
      $('.ki-status', e.karte).textContent = j.vorschlag.ki ? 'Automatisch ausgefüllt, bitte prüfen' : 'Bitte ausfüllen';
      formular(e, j.vorschlag);
      zaehlen();
    } catch (err) {
      fehlschlag(err.message);
    }
  }

  function weiter() {
    while (laufend < 2 && warteschlange.length) {
      const datei = warteschlange.shift();
      laufend++;
      verarbeiten(datei).finally(() => { laufend--; weiter(); });
    }
  }

  function hinzufuegen(liste) {
    warteschlange.push(...liste);
    weiter();
    eingabe.value = '';
  }

  eingabe.addEventListener('change', () => hinzufuegen([...eingabe.files]));
  ['dragover', 'dragenter'].forEach((t) => ablage.addEventListener(t, (ev) => { ev.preventDefault(); ablage.classList.add('drueber'); }));
  ['dragleave', 'drop'].forEach((t) => ablage.addEventListener(t, () => ablage.classList.remove('drueber')));
  ablage.addEventListener('drop', (ev) => { ev.preventDefault(); hinzufuegen([...ev.dataTransfer.files]); });

  alleKnopf.addEventListener('click', async () => {
    alleKnopf.disabled = true;
    let alleOk = true;
    for (const e of eintraege.filter((x) => x.status === 'offen')) {
      if (!(await speichern(e))) alleOk = false;
    }
    zaehlen();
    if (alleOk && !eintraege.some((x) => x.status === 'laedt')) {
      abschlussText.textContent = 'Fertig! Danke fürs Hochladen.';
      setTimeout(() => location.reload(), 1800);
    } else {
      const erste = eintraege.find((x) => x.status === 'offen');
      if (erste) erste.karte.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });

  window.addEventListener('beforeunload', (ev) => {
    if (eintraege.some((x) => x.status === 'offen' || x.status === 'laedt')) { ev.preventDefault(); ev.returnValue = ''; }
  });
})();
