/* Musikseite: Suche und Spieler. Zählung und Werbespots laufen nach denselben Regeln wie im Streaming. */
(function () {
	var spieler = document.getElementById('mu-p');
	if (!spieler) return;
	var $ = function (id) { return document.getElementById(id); };
	var alle = function (w, x) { return [].slice.call((x || document).querySelectorAll(w)); };
	var ton = $('mu-o'), q = $('mu-q'), api = (window.HDM_MUSIK || {}).api || '';
	var liste = [], stelle = -1, spot = null, letzterSpot = 0, seitSpot = 0, gezaehlt = {}, SPOT_NACH = 4;

	function melden(art, id) {
		if (!api || !id) return;
		fetch(api + '/hit', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ kind: art, id: id }), keepalive: true, credentials: 'omit' }).catch(function () {});
	}
	function zeit(s) { s = isFinite(s) ? Math.floor(s) : 0; return Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2); }
	function markieren() {
		alle('.mu-l a[aria-current]').forEach(function (a) { a.removeAttribute('aria-current'); });
		if (!spot && liste[stelle]) liste[stelle].setAttribute('aria-current', 'true');
	}
	function los(datei) { ton.src = datei; var p = ton.play(); if (p) p.catch(function () {}); }
	function anzeigen(name, von, bild) {
		document.body.classList.add('mu-an');
		spieler.hidden = false;
		$('mu-pn').textContent = name; $('mu-pv').textContent = von;
		$('mu-pb').hidden = !bild; if (bild) $('mu-pb').src = bild;
		$('mu-w').hidden = true;
		$('mu-s').disabled = $('mu-z').disabled = $('mu-v').disabled = !!spot;
		$('mu-s').value = 0; $('mu-t1').textContent = $('mu-t2').textContent = '0:00';
		if ('mediaSession' in navigator && window.MediaMetadata) navigator.mediaSession.metadata = new MediaMetadata({ title: name, artist: von, artwork: bild ? [{ src: bild }] : [] });
	}
	function spielen() {
		var a = liste[stelle], d;
		if (!a) return;
		spot = null; d = a.dataset;
		anzeigen(a.querySelector('.mu-n').textContent, d.von, d.bild);
		los(d.ton); markieren();
		if (!gezaehlt[d.id] && (!d.kapitel || d.kapitel === '0')) { gezaehlt[d.id] = 1; melden('play', +d.id); }
	}
	function weiter() {
		if (spot) return;
		var war = liste[stelle];
		if (stelle + 1 >= liste.length) { ton.pause(); return; }
		stelle++;
		if (war.dataset.kapitel) { spielen(); return; }
		if (++seitSpot < SPOT_NACH || !api) { spielen(); return; }
		var ziel = stelle, dran = liste;
		fetch(api + '/ad?channel=stream' + (letzterSpot ? '&exclude=' + letzterSpot : '') + '&_=' + Date.now(), { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; }).then(function (w) {
			if (stelle !== ziel || liste !== dran || spieler.hidden) return;
			if (!w || !w.audio) { spielen(); return; }
			spot = w; seitSpot = 0; letzterSpot = w.id;
			anzeigen(w.company, 'Anzeige', w.banner || '');
			if (w.click) { $('mu-w').href = w.click; $('mu-w').textContent = 'Zu ' + w.company; $('mu-w').hidden = false; }
			markieren(); los(w.audio); melden('spot', w.id); if (w.banner) melden('view', w.id);
		});
	}
	function zurueck() { if (spot) return; if (ton.currentTime > 4 || stelle < 1) ton.currentTime = 0; else { stelle--; spielen(); } }
	function starten(a) {
		// Eine laufende Anzeige läuft zu Ende, danach kommt das gewählte Lied.
		var neu = alle('a[data-ton]', a.closest('ol')).filter(function (x) { return x.dataset.ton; });
		var platz = neu.indexOf(a);
		if (platz === stelle && !spot && liste[stelle] === a) { if (ton.paused) ton.play(); else ton.pause(); return; }
		liste = neu; stelle = platz;
		if (!spot) spielen();
	}
	alle('.mu-l').forEach(function (l) {
		l.addEventListener('click', function (e) {
			var a = e.target.closest('a[data-ton]');
			if (!a || !a.dataset.ton || e.ctrlKey || e.metaKey || e.shiftKey) return;
			e.preventDefault(); starten(a);
		});
	});
	alle('.mu-k .bl-btn').forEach(function (b) {
		var erstes = alle('a[data-ton]', b.closest('.mu-z')).filter(function (x) { return x.dataset.ton; })[0];
		if (!erstes) return;
		b.hidden = false;
		b.addEventListener('click', function () { if (liste[stelle] === erstes && !spot && !ton.paused) { ton.currentTime = 0; return; } starten(erstes); });
	});
	// Auf dem Handy sind die Lieder eines Albums eingeklappt.
	var seite = document.querySelector('.mu');
	seite.classList.add('mu-zu');
	alle('.mu-z').forEach(function (z) {
		var n = z.querySelectorAll('.mu-l li').length, b = document.createElement('button');
		if (!n) return;
		b.type = 'button'; b.className = 'mu-auf';
		var um = function (auf) { z.classList.toggle('offen', auf); b.setAttribute('aria-expanded', auf); b.textContent = auf ? 'Liste einklappen' : 'Alle ' + n + ' zeigen'; };
		um(false);
		b.addEventListener('click', function () { um(!z.classList.contains('offen')); });
		z.querySelector('.mu-k').appendChild(b);
	});
	$('mu-a').addEventListener('click', function () { if (ton.paused) ton.play(); else ton.pause(); });
	$('mu-v').addEventListener('click', weiter);
	$('mu-z').addEventListener('click', zurueck);
	$('mu-x').addEventListener('click', function () { ton.pause(); spot = null; liste = []; stelle = -1; markieren(); spieler.hidden = true; document.body.classList.remove('mu-an'); });
	$('mu-w').addEventListener('click', function () { if (spot) melden('click', spot.id); });
	$('mu-s').addEventListener('input', function () { if (ton.duration && !spot) ton.currentTime = this.value / 1000 * ton.duration; });
	function zustand() { spieler.classList.toggle('laeuft', !ton.paused); document.body.classList.toggle('mu-laeuft', !ton.paused); $('mu-a').setAttribute('aria-label', ton.paused ? 'Abspielen' : 'Pause'); }
	ton.addEventListener('play', function () {
		zustand();
		// Läuft das Radio, hält es an.
		var t = ((window.ONERADIO || {}).i18n || {}).pause;
		alle('[data-oneradio] [data-action="toggle"]').some(function (k) { if (t && k.getAttribute('aria-label') === t) { k.click(); return true; } });
	});
	ton.addEventListener('pause', zustand);
	ton.addEventListener('timeupdate', function () {
		$('mu-t1').textContent = zeit(ton.currentTime);
		if (ton.duration) { $('mu-t2').textContent = zeit(ton.duration); $('mu-s').value = Math.round(ton.currentTime / ton.duration * 1000); }
	});
	function fertig() { if (spot) { spot = null; spielen(); } else weiter(); }
	ton.addEventListener('ended', fertig);
	ton.addEventListener('error', function () { if (!spieler.hidden) fertig(); });
	if ('mediaSession' in navigator) { try { navigator.mediaSession.setActionHandler('nexttrack', weiter); navigator.mediaSession.setActionHandler('previoustrack', zurueck); } catch (e) {} }

	function suchen() {
		var w = q.value.toLowerCase().split(/\s+/).filter(Boolean), da = 0;
		var passt = function (t) { return w.every(function (x) { return t.indexOf(x) > -1; }); };
		seite.classList.toggle('mu-sucht', w.length > 0);
		alle('.mu-w section').forEach(function (s) {
			var n = 0;
			alle('.mu-z', s).concat(s.classList.contains('mu-einzeln') ? [s] : []).forEach(function (z) {
				var ganz = z !== s && passt(z.dataset.t), k = 0;
				alle('.mu-l li', z).forEach(function (l) { var ok = ganz || passt((z.dataset.t || '') + ' ' + l.dataset.t); l.hidden = !ok; if (ok) k++; });
				if (z !== s) z.hidden = !(ganz || k);
				if (ganz || k) n++;
			});
			s.hidden = !n; da += n;
		});
		$('mu-0').hidden = da > 0;
	}
	q.addEventListener('input', suchen);
	$('mu-r').addEventListener('click', function () { q.value = ''; suchen(); q.focus(); });
	if (q.value) suchen();
})();
