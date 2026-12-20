/* Pannello Memoria: schede, colori oklch, anteprima dal vivo. */
(function () {
	var form = document.getElementById('memoria-form');
	if (!form) return;
	var cfg = window.memoriaAdmin || {};
	var tabs = document.querySelectorAll('.mt-tabs a[data-tab]');
	var panels = document.querySelectorAll('.mt-panel');
	var tabInput = form.querySelector('[name="memoria_tab"]');

	// Schede
	function show(t) {
		var found = false;
		panels.forEach(function (p) { var on = p.getAttribute('data-panel') === t; p.classList.toggle('on', on); found = found || on; });
		if (!found) return show('aspetto');
		tabs.forEach(function (a) { a.classList.toggle('on', a.getAttribute('data-tab') === t); });
		tabInput.value = t;
		if (history.replaceState) history.replaceState(null, '', '#' + t);
	}
	tabs.forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); show(a.getAttribute('data-tab')); }); });
	document.querySelectorAll('.mt-go').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); show(a.getAttribute('href').slice(1)); }); });
	show((location.hash || '#aspetto').slice(1));

	// Ricerca nelle impostazioni: cerca in etichette, aiuti, opzioni, nomi delle sezioni e delle schede.
	var q = document.getElementById('mt-q'), qn = document.getElementById('mt-qn'), wrap = form.closest('.memoria-admin') || document.body, opened = [], qt;
	var norm = function (t) { return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
	var none = document.createElement('p'); none.className = 'mt-none'; none.textContent = 'Nessuna impostazione trovata.'; form.insertBefore(none, form.firstChild);
	function search() {
		var words = norm(q.value).trim().split(/\s+/).filter(Boolean), hits = 0;
		opened.forEach(function (d) { d.open = false; }); opened = [];
		document.querySelectorAll('.mt-miss,.mt-hit').forEach(function (e) { e.classList.remove('mt-miss', 'mt-hit'); });
		wrap.classList.toggle('mt-searching', words.length > 0);
		none.style.display = 'none';
		if (!words.length) { qn.textContent = ''; show(tabInput.value || 'aspetto'); return; }
		panels.forEach(function (p) {
			var pHits = 0;
			p.querySelectorAll('.mt-sec').forEach(function (sec) {
				var secTxt = norm(p.getAttribute('data-label') + ' ' + (sec.querySelector('summary') || {}).textContent);
				var fields = sec.querySelectorAll('.mf'), sHits = 0;
				if (!fields.length) {
					var t = secTxt + ' ' + norm(sec.textContent);
					if (words.every(function (w) { return t.indexOf(w) >= 0; })) sHits++;
				}
				fields.forEach(function (f) {
					var opts = Array.prototype.map.call(f.querySelectorAll('option'), function (o) { return o.text; }).join(' ');
					var t = secTxt + ' ' + norm(f.textContent + ' ' + opts + ' ' + (f.getAttribute('data-key') || '').replace(/_/g, ' '));
					var ok = words.every(function (w) { return t.indexOf(w) >= 0; });
					f.classList.toggle('mt-miss', !ok); f.classList.toggle('mt-hit', ok);
					if (ok) sHits++;
				});
				sec.classList.toggle('mt-miss', !sHits);
				if (sHits && !sec.open) { sec.open = true; opened.push(sec); }
				pHits += sHits;
			});
			p.classList.toggle('mt-miss', !pHits);
			hits += pHits;
		});
		qn.textContent = hits ? hits + (hits === 1 ? ' risultato' : ' risultati') : '';
		none.style.display = hits ? 'none' : 'block';
	}
	if (q) {
		q.addEventListener('input', function () { clearTimeout(qt); qt = setTimeout(search, 120); });
		q.addEventListener('keydown', function (e) { if (e.key === 'Escape') { q.value = ''; search(); } });
		document.addEventListener('keydown', function (e) {
			var tag = (document.activeElement || {}).tagName;
			if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(tag) && !(document.activeElement || {}).isContentEditable) { e.preventDefault(); q.focus(); }
		});
		// Un clic su una scheda chiude la ricerca.
		tabs.forEach(function (a) { a.addEventListener('click', function () { if (q.value) { q.value = ''; search(); } }); });
	}

	// Colori: hex <-> oklch
	function hexToOklch(hex) {
		var c = [1, 3, 5].map(function (i) {
			var v = parseInt(hex.substr(i, 2), 16) / 255;
			return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
		});
		var l = Math.cbrt(0.4122214708 * c[0] + 0.5363325363 * c[1] + 0.0514459929 * c[2]),
			m = Math.cbrt(0.2119034982 * c[0] + 0.6806995451 * c[1] + 0.1073969566 * c[2]),
			s = Math.cbrt(0.0883024619 * c[0] + 0.2817188376 * c[1] + 0.6299787005 * c[2]);
		var L = 0.2104542553 * l + 0.793617785 * m - 0.0040720468 * s,
			a = 1.9779984951 * l - 2.428592205 * m + 0.4505937099 * s,
			b = 0.0259040371 * l + 0.7827717662 * m - 0.808675766 * s;
		var C = Math.sqrt(a * a + b * b), H = Math.atan2(b, a) * 180 / Math.PI;
		if (H < 0) H += 360;
		return 'oklch(' + (Math.round(L * 1000) / 10) + '% ' + (Math.round(C * 1000) / 1000) + ' ' + (C < 0.002 ? 0 : Math.round(H * 10) / 10) + ')';
	}
	function oklchToHex(s) {
		var m = /oklch\(\s*([\d.]+)(%?)\s+([\d.]+)\s+([\d.]+)/i.exec(s || '');
		if (!m) return null;
		var L = parseFloat(m[1]) / (m[2] ? 100 : 1), C = parseFloat(m[3]), h = parseFloat(m[4]) * Math.PI / 180;
		var a = C * Math.cos(h), b = C * Math.sin(h);
		var l = Math.pow(L + 0.3963377774 * a + 0.2158037573 * b, 3),
			mm = Math.pow(L - 0.1055613458 * a - 0.0638541728 * b, 3),
			ss = Math.pow(L - 0.0894841775 * a - 1.291485548 * b, 3);
		return '#' + [4.0767416621 * l - 3.3077115913 * mm + 0.2309699292 * ss,
			-1.2684380046 * l + 2.6097574011 * mm - 0.3413193965 * ss,
			-0.0041960863 * l - 0.7034186147 * mm + 1.707614701 * ss].map(function (v) {
			v = v <= 0.0031308 ? 12.92 * v : 1.055 * Math.pow(Math.max(v, 0), 1 / 2.4) - 0.055;
			return ('0' + Math.round(Math.max(0, Math.min(1, v)) * 255).toString(16)).slice(-2);
		}).join('');
	}
	var palettes = cfg.palettes || {}, palSel = form.querySelector('.mf-palsel');
	function norm(v) { return String(v || '').trim().toLowerCase().replace(/\s+/g, ' '); }
	function setColor(field, v, silent) {
		var txt = field.querySelector('.mf-colorrow input[type=text]'), pick = field.querySelector('input[type=color]');
		txt.value = v;
		var h = oklchToHex(v); if (h) pick.value = h;
		syncSwatches(field);
		if (!silent) changed(txt);
	}
	function syncSwatches(field) {
		var v = norm(field.querySelector('.mf-colorrow input[type=text]').value), hit = false;
		field.querySelectorAll('.mf-sw').forEach(function (b) {
			var on = norm(b.getAttribute('data-v')) === v; hit = hit || on;
			b.classList.toggle('on', on); b.setAttribute('aria-checked', on ? 'true' : 'false');
		});
		var more = field.querySelector('.mf-sw-more'), row = field.querySelector('.mf-colorrow');
		more.classList.toggle('on', !hit);
		if (!hit) { row.hidden = false; more.setAttribute('aria-expanded', 'true'); }
	}
	// La tavolozza mostra "Personalizzata" quando i colori non coincidono con nessuna.
	function syncPalette() {
		if (!palSel) return;
		var found = 'personalizzata';
		Object.keys(palettes).some(function (k) {
			var ok = Object.keys(palettes[k]).every(function (c) {
				var el = form.querySelector('[name="m[' + c + ']"]');
				return el && norm(el.value) === norm(palettes[k][c]);
			});
			if (ok) found = k;
			return ok;
		});
		palSel.value = found;
		var f = palSel.closest('.mf'); if (f) f.classList.toggle('changed', found !== palSel.getAttribute('data-default'));
	}
	form.querySelectorAll('.mf-color').forEach(function (field) {
		var row = field.querySelector('.mf-colorrow'), pick = row.querySelector('input[type=color]'), txt = row.querySelector('input[type=text]');
		field.querySelectorAll('.mf-sw').forEach(function (b) {
			b.addEventListener('click', function () { setColor(field, b.getAttribute('data-v')); syncPalette(); });
		});
		field.querySelector('.mf-sw-more').addEventListener('click', function () {
			row.hidden = !row.hidden; this.setAttribute('aria-expanded', row.hidden ? 'false' : 'true');
		});
		pick.addEventListener('input', function () { txt.value = hexToOklch(pick.value); syncSwatches(field); syncPalette(); changed(txt); });
		txt.addEventListener('input', function () { var h = oklchToHex(txt.value); if (h) pick.value = h; syncSwatches(field); syncPalette(); });
	});
	if (palSel) {
		palSel.addEventListener('change', function () {
			var p = palettes[palSel.value];
			if (!p) return;
			Object.keys(p).forEach(function (c) {
				var el = form.querySelector('[name="m[' + c + ']"]');
				if (el) { setColor(el.closest('.mf'), p[c], true); mark(el); }
			});
			changed();
		});
	}

	// Numeri: cursore e casella insieme
	form.querySelectorAll('.mf-numrow').forEach(function (w) {
		var r = w.querySelector('input[type=range]'), n = w.querySelector('input[type=number]');
		r.addEventListener('input', function () { n.value = r.value; changed(n); });
		n.addEventListener('input', function () { r.value = n.value; });
		n.addEventListener('change', function () { r.value = n.value; n.value = r.value; changed(n); });
	});

	// Chiave del modulo rapido
	form.querySelectorAll('.mf-regen').forEach(function (b) {
		b.addEventListener('click', function () {
			if (!confirm('Creare una nuova chiave? Il link attuale smetterà di funzionare dopo il salvataggio.')) return;
			var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789', out = '', a = new Uint32Array(24);
			crypto.getRandomValues(a);
			for (var i = 0; i < 24; i++) out += chars[a[i] % chars.length];
			b.parentNode.querySelector('input').value = out;
			changed(b.parentNode.querySelector('input'));
		});
	});
	document.querySelectorAll('.mf-copy').forEach(function (c) {
		c.addEventListener('click', function () {
			if (navigator.clipboard) navigator.clipboard.writeText(c.textContent).then(function () { c.style.background = '#d7f5dd'; setTimeout(function () { c.style.background = ''; }, 900); });
		});
	});

	// Segna i campi diversi dal valore predefinito
	function val(el) { return el.type === 'checkbox' ? (el.checked ? '1' : '0') : String(el.value); }
	function mark(el) {
		var f = el.closest('.mf');
		if (!f || !el.hasAttribute('data-default')) return;
		var d = el.getAttribute('data-default'), v = val(el);
		var same = v === d || (el.type === 'number' && parseFloat(v) === parseFloat(d));
		f.classList.toggle('changed', !same);
	}
	form.querySelectorAll('[data-default]').forEach(mark);
	syncPalette();

	// Valori predefiniti di una sezione
	form.querySelectorAll('.mt-reset').forEach(function (b) {
		b.addEventListener('click', function (e) {
			e.preventDefault();
			var sec = b.closest('.mt-sec');
			sec.querySelectorAll('[data-default]').forEach(function (el) {
				var d = el.getAttribute('data-default');
				if (el.type === 'checkbox') el.checked = d === '1';
				else el.value = d;
				var w = el.closest('.mf-colorrow, .mf-numrow');
				if (w && w.classList.contains('mf-colorrow')) { var h = oklchToHex(d); if (h) w.querySelector('input[type=color]').value = h; syncSwatches(el.closest('.mf')); }
				if (w && w.classList.contains('mf-numrow')) w.querySelector('input[type=range]').value = d;
				mark(el);
			});
			syncPalette();
			changed();
		});
	});

	// Anteprima
	var frame = document.getElementById('memoria-pv'), box = document.querySelector('.mt-pv-frame');
	var view = 'scheda', photo = true, timer = null, req = 0, scrollY = 0;
	// Computer: pagina larga 1280 px rimpicciolita; Telefono: 390 px a grandezza reale.
	function fit() {
		if (!frame) return;
		var tel = box.classList.contains('tel'), w = tel ? 390 : 1280;
		var avail = box.clientWidth - 24, h = box.clientHeight - 24;
		var k = tel ? Math.min(1, avail / w) : avail / w;
		frame.style.width = w + 'px';
		frame.style.height = (h / k) + 'px';
		frame.style.transform = 'scale(' + k + ')';
		frame.style.marginLeft = tel ? Math.max(0, (avail - w * k) / 2) + 'px' : '0';
	}
	window.addEventListener('resize', fit);
	function preview() {
		if (!frame) return;
		var fd = new FormData(form), id = ++req;
		fd.delete('action'); fd.delete('_wpnonce'); fd.delete('memoria_import');
		fd.append('action', 'memoria_preview');
		fd.append('nonce', cfg.nonce);
		fd.append('view', view);
		if (photo) fd.append('photo', '1');
		box.classList.add('loading');
		try { scrollY = frame.contentWindow.scrollY || 0; } catch (e) {}
		fetch(cfg.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.text(); })
			.then(function (html) {
				if (id !== req) return;
				frame.onload = function () { try { frame.contentWindow.scrollTo(0, scrollY); } catch (e) {} box.classList.remove('loading'); };
				frame.srcdoc = html;
			})
			.catch(function () { box.classList.remove('loading'); });
	}
	function changed(el) {
		if (el) mark(el);
		form.classList.add('dirty');
		clearTimeout(timer);
		timer = setTimeout(preview, 350);
	}
	form.addEventListener('input', function (e) { if (e.target.name && e.target.name !== 'memoria_import') changed(e.target); });
	form.addEventListener('change', function (e) { if (e.target.name && e.target.name !== 'memoria_import') changed(e.target); });
	form.addEventListener('submit', function () { form.classList.remove('dirty'); window.onbeforeunload = null; });
	window.addEventListener('beforeunload', function (e) { if (form.classList.contains('dirty')) { e.preventDefault(); e.returnValue = ''; } });

	document.querySelectorAll('.mt-seg[data-group=view] button').forEach(function (b) {
		b.addEventListener('click', function () {
			document.querySelectorAll('.mt-seg[data-group=view] button').forEach(function (x) { x.classList.toggle('on', x === b); });
			view = b.getAttribute('data-v'); scrollY = 0; preview();
		});
	});
	document.querySelectorAll('.mt-seg[data-group=dev] button').forEach(function (b) {
		b.addEventListener('click', function () {
			document.querySelectorAll('.mt-seg[data-group=dev] button').forEach(function (x) { x.classList.toggle('on', x === b); });
			box.classList.toggle('tel', b.getAttribute('data-d') === 'tel');
			fit();
		});
	});
	var ph = document.querySelector('.mt-pv-photo input');
	if (ph) ph.addEventListener('change', function () { photo = ph.checked; preview(); });
	fit();
	preview();

	// --- Codice QR: scelta del logo e anteprima dal vivo
	document.querySelectorAll('.mf-media-pick').forEach(function (b) {
		b.addEventListener('click', function () {
			if (!window.wp || !wp.media) return;
			var inp = b.parentNode.querySelector('input'), fr = wp.media({ title: 'Logo del QR code', library: { type: 'image' }, multiple: false });
			fr.on('select', function () { inp.value = fr.state().get('selection').first().get('url'); changed(inp); qrPrev(); });
			fr.open();
		});
	});
	var qrBox = document.getElementById('mf-qrprev'), logoCache = {};
	function fieldVal(k) { var e = form.querySelector('[name="m[' + k + ']"]:not([type=hidden])') || form.querySelector('[name="m[' + k + ']"]'); return e ? (e.type === 'checkbox' ? (e.checked ? '1' : '') : e.value) : ''; }
	function toData(u) {
		if (!u) return Promise.resolve('');
		if (logoCache[u] !== undefined) return Promise.resolve(logoCache[u]);
		return fetch(u, { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.blob() : null; }).then(function (b) {
			if (!b) return '';
			return new Promise(function (ok) { var fr = new FileReader(); fr.onload = function () { ok(fr.result); }; fr.readAsDataURL(b); });
		}).catch(function () { return ''; }).then(function (d) { logoCache[u] = d; return d; });
	}
	function lightness(c) { var m = /oklch\(\s*([\d.]+)%/.exec(c || ''); return m ? +m[1] : 0; }
	function qrPrev() {
		if (!qrBox || !window.memoriaQR) return;
		var col = fieldVal('qr_color'), eye = fieldVal('qr_eye_color');
		var logoUrl = fieldVal('qr_logo') ? (fieldVal('qr_logo_url') || cfg.siteIcon || '') : '';
		toData(logoUrl).then(function (logo) {
			var neg = !!fieldVal('qr_neg'), base = { color: oklchToHex(col) || col, eye: oklchToHex(eye) || eye, logo: logo, margin: neg ? 2 : 1, neg: neg };
			qrBox.innerHTML = memoriaQR.svg(cfg.qrDemo || location.origin + '/?nq=1234q', Object.assign({ style: fieldVal('qr_style') }, base));
			// Miniature dei 5 disegni: un clic sceglie quello.
			var sel = form.querySelector('[name="m[qr_style]"]'), th = document.getElementById('mf-qrthumbs');
			if (sel && !th) { th = document.createElement('div'); th.id = 'mf-qrthumbs'; th.style.cssText = 'display:flex;gap:8px;flex-wrap:wrap;margin:10px 0'; qrBox.parentNode.insertBefore(th, qrBox.nextSibling); }
			if (th && sel) {
				th.innerHTML = '';
				[].forEach.call(sel.options, function (op) {
					var b = document.createElement('button');
					b.type = 'button'; b.title = op.text;
					b.style.cssText = 'width:72px;height:72px;padding:3px;border-radius:6px;cursor:pointer;background:#fff;border:2px solid ' + (op.value === sel.value ? '#2271b1' : '#ddd');
					b.innerHTML = memoriaQR.svg(cfg.qrDemo || location.origin + '/?nq=1234q', Object.assign({ style: op.value }, base, { logo: '' }));
					b.addEventListener('click', function () { sel.value = op.value; sel.dispatchEvent(new Event('change', { bubbles: true })); });
					th.appendChild(b);
				});
			}
			var w = document.getElementById('mf-qrwarn');
			if (w) w.hidden = Math.max(lightness(col), lightness(eye)) <= 55;
		});
	}
	['qr_style', 'qr_neg', 'qr_color', 'qr_eye_color', 'qr_logo', 'qr_logo_url'].forEach(function (k) {
		form.querySelectorAll('[name="m[' + k + ']"]').forEach(function (e) { e.addEventListener('input', qrPrev); e.addEventListener('change', qrPrev); });
	});
	form.querySelectorAll('.mf-color[data-key^="qr_"] .mf-sw, .mf-color[data-key^="qr_"] input[type=color]').forEach(function (e) { e.addEventListener('click', function () { setTimeout(qrPrev, 0); }); e.addEventListener('input', function () { setTimeout(qrPrev, 0); }); });
	qrPrev();
})();
