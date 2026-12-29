(function () {
	var liste = document.getElementById('bl-l');
	if (!liste) return;
	var q = document.getElementById('bl-q'), s = document.getElementById('bl-s'), n = document.getElementById('bl-n'), leer = document.getElementById('bl-0');
	var filter = document.querySelector('.bl-filter');
	var haken = [].slice.call(document.querySelectorAll('.bl-filter input'));
	var buecher = [].slice.call(liste.children);
	if (!haken.length) filter.hidden = true;
	if (matchMedia('(max-width:1080px)').matches) filter.open = false;
	function zeigen() {
		var worte = q.value.toLowerCase().split(/\s+/), wahl = {}, zahl = 0;
		haken.forEach(function (h) { if (h.checked) (wahl[h.dataset.feld] = wahl[h.dataset.feld] || []).push(h.value); });
		buecher.forEach(function (b) {
			var da = worte.every(function (w) { return b.dataset.t.indexOf(w) > -1; }) && Object.keys(wahl).every(function (f) { return wahl[f].indexOf(b.dataset[f]) > -1; });
			b.hidden = !da;
			if (da) zahl++;
		});
		n.textContent = zahl + (zahl === 1 ? ' Buch' : ' Bücher');
		leer.hidden = zahl > 0;
	}
	function ordnen() {
		buecher.sort(function (a, b) {
			if (s.value === 'az') return a.dataset.titel.localeCompare(b.dataset.titel, 'de');
			if (s.value === 'neu') return b.dataset.zeit - a.dataset.zeit;
			return s.value === 'ab' ? a.dataset.preis - b.dataset.preis : b.dataset.preis - a.dataset.preis;
		}).forEach(function (b) { liste.appendChild(b); });
	}
	q.addEventListener('input', zeigen);
	s.addEventListener('change', ordnen);
	haken.forEach(function (h) { h.addEventListener('change', zeigen); });
	document.getElementById('bl-r').addEventListener('click', function () { q.value = ''; haken.forEach(function (h) { h.checked = false; }); zeigen(); q.focus(); });
	if (s.value !== 'neu') ordnen();
	zeigen();
})();
