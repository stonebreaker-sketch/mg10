// MG10 Notenblatt: eigene Noten je Fach, Durchschnitt je Art, Fachnote und Gesamtnote, alles sofort beim Eintragen.
(() => {
  const box = document.getElementById('notenblatt');
  const datenEl = document.getElementById('notenDaten');
  if (!box || !datenEl) return;
  let daten = JSON.parse(datenEl.textContent);
  const csrf = box.dataset.csrf;
  const ARTEN = { GLN: 'Großer Leistungsnachweis', KLN: 'Kleiner Leistungsnachweis', SL: 'Mündlich, Mitarbeit' };
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const zahl = (x) => x == null ? '–' : x.toFixed(2).replace('.', ',');
  const mittel = (l) => l.length ? l.reduce((a, b) => a + b, 0) / l.length : null;

  /** Note als Text: 2, 2+ (1,7), 2− (2,3) */
  const noteText = (v) => {
    const g = Math.round(v);
    if (Math.abs(v - g) < 0.01) return String(g);
    if (Math.abs(v - (g - 0.3)) < 0.01) return g + '+';
    if (Math.abs(v - (g + 0.3)) < 0.01) return g + '−';
    return String(Math.round(v * 100) / 100).replace('.', ',');
  };
  const stufe = (v) => v == null ? '' : v < 2.5 ? 'gut' : v < 3.5 ? 'mittel' : v < 4.5 ? 'knapp' : 'schlecht';

  /** Schnitt je Art, Fachnote (gewichtet, fehlende Arten zählen nicht) */
  function rechnen(noten) {
    const art = {};
    let summe = 0, gewicht = 0;
    for (const a of Object.keys(ARTEN)) {
      art[a] = mittel(noten.filter((n) => n.art === a).map((n) => n.note));
      if (art[a] != null) { summe += art[a] * daten.gewichte[a]; gewicht += daten.gewichte[a]; }
    }
    return { art, fach: gewicht ? summe / gewicht : null };
  }

  function gesamt() {
    const l = daten.faecher.map((f) => rechnen(daten.noten.filter((n) => n.fach === f.id)).fach).filter((x) => x != null);
    return { note: mittel(l), faecher: l.length };
  }

  function zeichnen() {
    const arten = Object.keys(ARTEN);
    const kopf = `<div class="nb-zeile nb-kopfzeile" role="row">
        <span role="columnheader">Fach</span>
        ${arten.map((a) => `<span role="columnheader" title="${ARTEN[a]}">${a}<small>${daten.gewichte[a]} %</small></span>`).join('')}
        <span role="columnheader">Note</span>
      </div>`;
    const zeilen = daten.faecher.map((f) => {
      const noten = daten.noten.filter((n) => n.fach === f.id);
      const r = rechnen(noten);
      const zellen = arten.map((a) => {
        const eigene = noten.filter((n) => n.art === a);
        const chips = eigene.map((n) => `<button type="button" class="nb-chip ${stufe(n.note)}" data-note="${n.id}" aria-label="${a} ${esc(noteText(n.note))}${n.titel ? ', ' + esc(n.titel) : ''} ändern">${esc(noteText(n.note))}${n.ka ? `<i class="nb-ka ${esc(n.ka.status)}" aria-hidden="true"></i>` : ''}</button>`).join('');
        return `<div class="nb-zelle" role="cell" data-fach="${f.id}" data-art="${a}">
            <div class="nb-chips">${chips}<button type="button" class="nb-neu" aria-label="Weitere ${a}-Note in ${esc(f.kuerzel)} eintragen">+</button></div>
            ${eigene.length > 1 ? `<small class="nb-ds ${stufe(r.art[a])}">Ø ${zahl(r.art[a])}</small>` : ''}
          </div>`;
      }).join('');
      return `<div class="nb-zeile" role="row" style="--f:${f.farbe[0]};--fh:${f.farbe[1]}">
          <span class="nb-fachname" role="rowheader">${esc(f.name)}</span>
          <span class="nb-fachzelle" role="cell"><span class="fach-kuerzel">${esc(f.kuerzel)}</span><small>${esc(f.name)}</small></span>
          ${zellen}
          <span class="nb-endnote ${stufe(r.fach)}" role="cell"><b>${r.fach == null ? '–' : zahl(r.fach)}</b></span>
        </div>`;
    }).join('');
    const g = gesamt();
    box.innerHTML = `<div class="nb-tabelle" role="table" aria-label="Notenblatt">${kopf}${zeilen}
        <div class="nb-zeile nb-gesamtzeile ${stufe(g.note)}" role="row">
          <span role="rowheader"><strong>Gesamtnote</strong><small>${g.faecher ? 'Schnitt aus ' + g.faecher + (g.faecher === 1 ? ' Fach' : ' Fächern') : 'Noch keine Noten'}</small></span>
          <span class="nb-endnote ${stufe(g.note)}" role="cell"><b>${zahl(g.note)}</b></span>
        </div>
      </div>`;
  }

  // ---------------------------------------------------------------- Eintragen und Ändern
  const dlg = document.getElementById('notenDialog');
  const form = dlg.querySelector('form');
  const $ = (s) => form.querySelector(s);
  let fachId = 0, noteId = 0, wert = 0, tendenz = 0;

  function vorschau() {
    const f = daten.faecher.find((x) => x.id === fachId);
    const fertig = wert > 0;
    $('[data-speichern]').disabled = !fertig;
    if (!f || !fertig) { $('[data-vorschau]').textContent = ''; return; }
    const v = wert + tendenz;
    const art = form.art.value;
    const andere = daten.noten.filter((n) => n.fach === fachId && n.id !== noteId);
    const neu = rechnen([...andere, { art, note: v }]).fach;
    const alt = rechnen(daten.noten.filter((n) => n.fach === fachId)).fach;
    $('[data-vorschau]').innerHTML = `Fachnote danach <b class="${stufe(neu)}">${zahl(neu)}</b>${alt != null ? ` <span>vorher ${zahl(alt)}</span>` : ''}`;
  }

  function tasten() {
    form.querySelectorAll('[data-wert]').forEach((b) => b.setAttribute('aria-pressed', String(+b.dataset.wert === wert)));
    form.querySelectorAll('[data-tendenz]').forEach((b) => {
      const t = +b.dataset.tendenz;
      b.setAttribute('aria-pressed', String(t === tendenz));
      b.disabled = (wert === 1 && t < 0) || (wert === 6 && t > 0);
    });
    const fach = daten.faecher.find((x) => x.id === fachId);
    $('[data-ka-feld]').hidden = form.art.value === 'SL' || !!(fach && fach.nurNoten);
    vorschau();
  }

  function oeffnen(fach, note, art) {
    fachId = fach; noteId = note ? note.id : 0;
    const f = daten.faecher.find((x) => x.id === fach);
    form.reset();
    $('[data-titel]').textContent = note ? 'Note ändern' : 'Note eintragen';
    $('[data-info]').textContent = f ? f.kuerzel + ' · ' + f.name : '';
    $('[data-fehler]').hidden = true;
    form.art.value = note ? note.art : (art || 'GLN');
    form.titel.value = note ? note.titel : '';
    form.datum.value = note ? note.datum : new Date().toLocaleDateString('sv');
    form.datum.disabled = !!note;
    if (note) {
      wert = Math.round(note.note);
      tendenz = Math.round((note.note - wert) * 10) / 10;
    } else { wert = 0; tendenz = 0; }
    $('[data-loeschen]').hidden = !note;
    const ka = note && note.ka;
    $('[data-ka-stand]').hidden = !ka;
    $('[data-ka-waehlen]').hidden = !!ka;
    if (ka) {
      const t = { eingereicht: 'Klassenarbeit hochgeladen · wird geprüft', freigegeben: 'Klassenarbeit hochgeladen · für die Klasse sichtbar', abgelehnt: 'Klassenarbeit wurde nicht freigegeben' }[ka.status] || '';
      $('[data-ka-stand]').className = 'nb-ka-stand ' + ka.status;
      $('[data-ka-stand] span').textContent = t;
      const link = $('[data-ka-stand] a');
      link.hidden = ka.status === 'abgelehnt';
      link.href = `ansehen.html#id=${ka.id}&art=ka&t=${encodeURIComponent(ka.titel || 'Klassenarbeit')}`;
    }
    $('[data-dateiname]').textContent = 'Klassenarbeit anhängen (optional)';
    tasten();
    dlg.showModal();
  }

  form.addEventListener('click', (e) => {
    const w = e.target.closest('[data-wert]');
    if (w) { wert = +w.dataset.wert; if ((wert === 1 && tendenz < 0) || (wert === 6 && tendenz > 0)) tendenz = 0; tasten(); }
    const t = e.target.closest('[data-tendenz]');
    if (t && !t.disabled) { tendenz = +t.dataset.tendenz; tasten(); }
    if (e.target.closest('[data-schliessen]')) dlg.close();
  });
  form.addEventListener('change', (e) => {
    if (e.target.name === 'art') tasten();
    if (e.target.name === 'datei') {
      const f = e.target.files[0];
      $('[data-dateiname]').textContent = f ? f.name : 'Klassenarbeit anhängen (optional)';
    }
  });
  dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });

  async function senden(felder, knopf) {
    const fd = new FormData();
    fd.append('csrf', csrf);
    for (const [k, v] of Object.entries(felder)) fd.append(k, v);
    const vorher = knopf.innerHTML;
    knopf.disabled = true;
    knopf.textContent = felder.datei ? 'Wird hochgeladen …' : 'Speichert …';
    try {
      const r = await fetch('noten.php', { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await r.json().catch(() => ({ fehler: 'Keine Verbindung. Bitte noch einmal versuchen.' }));
      if (j.fehler) throw new Error(j.fehler);
      daten = j.blatt;
      zeichnen();
      dlg.close();
      if (j.ka) {
        // KI sucht im Hintergrund nach Namen und Noten auf der Arbeit (nur ein Hinweis für Jonas)
        const k = new FormData(); k.append('csrf', csrf); k.append('aktion', 'ki'); k.append('ka', j.ka);
        fetch('noten.php', { method: 'POST', body: k, credentials: 'same-origin', keepalive: true }).catch(() => {});
      }
      return true;
    } catch (err) {
      const f = $('[data-fehler]');
      f.textContent = err.message || 'Hat nicht geklappt.';
      f.hidden = false;
      return false;
    } finally {
      knopf.disabled = false;
      knopf.innerHTML = vorher;
    }
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    if (!wert) return;
    const datei = !$('[data-ka-feld]').hidden && form.datei.files[0];
    if (datei && datei.size > 6 * 1024 * 1024) {
      const f = $('[data-fehler]'); f.textContent = 'Die Datei ist größer als 6 MB. Bitte verkleinern.'; f.hidden = false; return;
    }
    const felder = { aktion: noteId ? 'aendern' : 'eintragen', id: noteId, fach: fachId, art: form.art.value, note: (wert + tendenz).toFixed(2), titel: form.titel.value, datum: form.datum.value };
    if (datei) felder.datei = datei;
    senden(felder, $('[data-speichern]'));
  });

  $('[data-loeschen]').addEventListener('click', (e) => {
    const n = daten.noten.find((x) => x.id === noteId);
    const frage = n && n.ka && n.ka.status === 'freigegeben' ? 'Note löschen? Die Klassenarbeit bleibt für die Klasse sichtbar.' : 'Note löschen?';
    if (confirm(frage)) senden({ aktion: 'loeschen', id: noteId }, e.currentTarget);
  });

  box.addEventListener('click', (e) => {
    const chip = e.target.closest('[data-note]');
    if (chip) {
      const n = daten.noten.find((x) => x.id === +chip.dataset.note);
      if (n) oeffnen(n.fach, n);
      return;
    }
    const zelle = e.target.closest('[data-art]');
    if (zelle) oeffnen(+zelle.dataset.fach, null, zelle.dataset.art);
  });

  zeichnen();
})();
