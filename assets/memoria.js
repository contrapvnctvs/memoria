/* Memoria: "Lascia un fiore" e QR code per lo staff. */
(function () {
	var cfg = window.memoriaCfg || {};
	var T = cfg.t || {};

	// Eventi per Google Tag Manager (il consenso lo gestisce GTM).
	function necroId() {
		var n = document.querySelector('.nb[data-necro]');
		return n ? n.getAttribute('data-necro') : '';
	}
	function track(ev, extra) {
		if (!cfg.track) return;
		var d = { event: ev, necrologio_id: necroId() };
		for (var k in extra || {}) d[k] = extra[k];
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push(d);
	}

	function label(n) {
		if (n <= 0) return T.zero || '';
		return n === 1 ? T.one : String(T.many || '').replace('{n}', n);
	}

	function initFlower(box) {
		var id = box.getAttribute('data-necro'),
			btn = box.querySelector('.nb-give'),
			cnt = box.querySelector('.nb-count'),
			key = 'memoria_fiore_' + id;
		if (!btn || !cnt || !cfg.ajax) return;

		function done() {
			btn.disabled = true;
			btn.lastChild.textContent = T.done || '';
		}
		try {
			if (localStorage.getItem(key) || localStorage.getItem('ntsdm_fiore_' + id)) done();
		} catch (e) {}

		fetch(cfg.ajax + '?action=memoria_fiori&id=' + encodeURIComponent(id), { credentials: 'omit' })
			.then(function (r) { return r.json(); })
			.then(function (j) { if (j && j.success) cnt.textContent = label(j.data.count); })
			.catch(function () {});

		btn.addEventListener('click', function () {
			if (btn.disabled) return;
			btn.disabled = true;
			var b = new URLSearchParams();
			b.append('action', 'memoria_fiore');
			b.append('id', id);
			fetch(cfg.ajax, { method: 'POST', body: b, credentials: 'omit' })
				.then(function (r) { return r.json(); })
				.then(function (j) {
					if (j && j.success) {
						cnt.textContent = label(j.data.count);
						if (!j.data.already) track('memoria_fiore');
						try { localStorage.setItem(key, '1'); } catch (e) {}
						done();
					} else {
						btn.disabled = false;
					}
				})
				.catch(function () { btn.disabled = false; });
		});
	}

	function initQr(t) {
		t.addEventListener('click', function () {
			var box = t.closest('.nb-staff').querySelector('.nb-qr');
			if (!box) return;
			if (!box.hidden) { box.hidden = true; return; }
			if (!box.firstChild && window.memoriaQR) {
				var u = t.getAttribute('data-url');
				var img = new Image();
				img.src = window.memoriaQR.url(u);
				img.alt = 'QR code';
				img.width = img.height = 220;
				var a = document.createElement('a');
				a.href = '#';
				a.setAttribute('data-qr-png', u);
				a.setAttribute('data-name', t.getAttribute('data-name') || 'necrologio');
				a.textContent = 'Scarica per la stampa';
				box.appendChild(img);
				box.appendChild(a);
				window.memoriaQR.fill(box);
			}
			box.hidden = false;
		});
	}

	function initShare(b) {
		b.addEventListener('click', function () {
			var base = b.getAttribute('data-url'), text = b.getAttribute('data-text');
			var utm = function (src) {
				try {
					var u = new URL(base, location.href);
					u.searchParams.set('utm_source', src); u.searchParams.set('utm_medium', 'social');
					u.searchParams.set('utm_campaign', 'necrologi'); u.searchParams.set('utm_content', 'pulsante-condividi');
					return u.toString();
				} catch (e) { return base; }
			};
			if (navigator.share) {
				navigator.share({ title: document.title, text: text, url: utm('condivisione') })
					.then(function () { track('memoria_condividi', { metodo: 'telefono' }); })
					.catch(function () {});
			} else {
				track('memoria_condividi', { metodo: 'whatsapp' });
				window.open('https://wa.me/?text=' + encodeURIComponent(text + ' ' + utm('whatsapp')), '_blank', 'noopener');
			}
		});
	}

	function init() {
		document.querySelectorAll('.nb-plate[data-necro]').forEach(initFlower);
		document.querySelectorAll('.nb-qr-toggle').forEach(initQr);
		document.querySelectorAll('.nb-share').forEach(initShare);
		// Collegamento online: copia ID e passcode, misura i clic sul pulsante.
		document.addEventListener('click', function (e) {
			var c = e.target.closest && e.target.closest('.nb-copy');
			if (c) {
				var v = c.getAttribute('data-copy'), ok = function () { var t = c.textContent; c.textContent = 'Copiato'; setTimeout(function () { c.textContent = t; }, 1500); };
				if (navigator.clipboard) navigator.clipboard.writeText(v).then(ok, function () {}); else { var i = document.createElement('textarea'); i.value = v; document.body.appendChild(i); i.select(); try { document.execCommand('copy'); ok(); } catch (x) {} i.remove(); }
			}
			var g = e.target.closest && e.target.closest('.nb-on-go');
			if (g) track('memoria_online', { piattaforma: g.textContent.replace(/^Apri\s+/, '') });
		});
		// Chiamata dal necrologio o dall'elenco
		document.addEventListener('click', function (e) {
			var a = e.target.closest && e.target.closest('a[href^="tel:"]');
			if (a && a.closest('.nb, .memoria-wrap')) track('memoria_chiamata', { origine: a.closest('.nb') ? 'scheda' : 'elenco' });
		});
		// Messaggio inviato: WordPress torna sulla pagina con ?unapproved=
		var q = new URLSearchParams(location.search), u = q.get('unapproved');
		if (u && document.querySelector('.nb')) {
			try { if (sessionStorage.getItem('memoria_msg_' + u)) return; sessionStorage.setItem('memoria_msg_' + u, '1'); } catch (e) {}
			track('memoria_messaggio');
		}
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
