/* Schickt die Bestellformulare direkt ab. Fällt dieses Skript aus, öffnet die Seite wie früher das E-Mail-Programm. */
(function () {
  document.querySelectorAll('form[data-anfrage]').forEach(function (f) {
    var start = Date.now(), knopf = f.querySelector('button[type=submit]'), info = document.createElement('p'), beschriftung = knopf.textContent;
    info.setAttribute('role', 'alert');
    info.style.cssText = 'margin:0;font-weight:600';
    info.hidden = true;
    knopf.insertAdjacentElement('afterend', info);
    f.onsubmit = function (e) {
      e.preventDefault();
      var x = f.elements;
      knopf.disabled = true; knopf.textContent = 'Wird gesendet …'; info.hidden = true;
      fetch('/wp-json/oneberlinmedia/v1/anfrage', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({
        art: f.dataset.anfrage, kunde: x.kunde.value, email: x.email.value, name: x.name.value, idee: x.idee.value, paket: x.paket.value,
        wartung: x.wartung.checked, website: x.website.value, dauer: Math.round((Date.now() - start) / 1000)
      }) }).then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || !j.ok) throw new Error(j.code === 'anfrage' ? j.message : ''); });
      }).then(function () {
        var h = document.createElement('h2'), p = document.createElement('p');
        h.textContent = 'Danke, deine Anfrage ist angekommen';
        p.textContent = 'Wir antworten dir per E-Mail an ' + x.email.value.trim() + '.';
        h.tabIndex = -1; h.style.outline = 'none';
        if (f.previousElementSibling && f.previousElementSibling.tagName === 'H2') f.previousElementSibling.remove();
        f.replaceChildren(h, p); f.onsubmit = null; h.focus();
      }).catch(function (err) {
        info.textContent = (err instanceof TypeError || !err.message ? 'Das hat gerade nicht geklappt.' : err.message) + ' Du kannst uns auch direkt schreiben: kontakt@oneberlinmedia.de';
        info.hidden = false; knopf.disabled = false; knopf.textContent = beschriftung;
      });
    };
  });
})();
