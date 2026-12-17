/* Memoria: editor del manifesto. */
(function () {
	var C = window.memoriaMan, $ = function (id) { return document.getElementById(id); };
	var sheet = $('sheet'), inner = $('inner'), stage = $('stage'), st = $('st');
	var saved = C.saved || {};
	var o = Object.assign({ tipo: 'necrologio', fmt: 'a4', g: 'n', sym: 'nessuno', foto: C.photo ? 1 : 0, bw: 0, qr: 1 }, saved.opts || {});
	var texts = (saved.texts && !Array.isArray(saved.texts)) ? saved.texts : {};
	var blocks = ['kick', 'name', 'age', 'body', 'fun', 'close'];
	var dirty = false, timer = null;

	function def(k) { return ((C.defaults[o.g] || {})[o.tipo] || {})[k] || ''; }
	function val(k) { var t = texts[o.tipo]; return t && typeof t[k] === 'string' ? t[k] : def(k); }

	function setStatus(s) { st.textContent = s; }
	function markDirty() { dirty = true; setStatus('Da salvare'); clearTimeout(timer); timer = setTimeout(save, 1500); }

	function save() {
		var b = new URLSearchParams();
		b.append('action', 'memoria_manifesto_save');
		b.append('id', C.id);
		b.append('data', JSON.stringify({ opts: o, texts: texts }));
		if (C.nonce) b.append('nonce', C.nonce);
		if (C.k) b.append('k', C.k);
		setStatus('Salvataggio…');
		return fetch(C.ajax, { method: 'POST', body: b, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (j) { if (j && j.success) { dirty = false; setStatus('Salvato'); } else setStatus('Non salvato'); })
			.catch(function () { setStatus('Non salvato'); });
	}

	// Adatta i testi al foglio: prima il nome alla larghezza, poi il corpo all'altezza.
	function fit() {
		var name = document.querySelector('.name');
		var ns = 1;
		sheet.style.setProperty('--ns', ns);
		while (name.scrollWidth > inner.clientWidth && ns > 0.4) { ns -= 0.03; sheet.style.setProperty('--ns', ns.toFixed(2)); }
		var fs = 1.15;
		sheet.style.setProperty('--fs', fs);
		while (inner.scrollHeight > inner.clientHeight + 1 && fs > 0.5) { fs -= 0.03; sheet.style.setProperty('--fs', fs.toFixed(2)); }
	}

	// Anteprima a misura di schermo (in stampa resta a grandezza reale).
	function scale() {
		var w = sheet.offsetWidth, h = sheet.offsetHeight, vw = document.documentElement.clientWidth;
		var k = Math.min(1, (vw - 32) / w);
		stage.style.transform = 'scale(' + k + ')';
		stage.style.marginLeft = Math.max(16, (vw - w * k) / 2) + 'px';
		stage.style.height = h + 'px';
		stage.style.marginBottom = (40 - h * (1 - k)) + 'px';
	}

	function render() {
		var f = C.formats[o.fmt] || C.formats.a4;
		sheet.style.setProperty('--k', (f[1] / 210).toFixed(4));
		sheet.style.width = f[1] + 'mm';
		sheet.style.height = f[2] + 'mm';
		$('pg').textContent = '@page{size:' + f[1] + 'mm ' + f[2] + 'mm;margin:0}';
		var sym = $('sym');
		sym.className = 'sym' + (o.sym === 'rametto' ? ' rametto' : '');
		sym.innerHTML = o.sym === 'croce' ? window.memoriaCross : (o.sym === 'rametto' ? window.memoriaSprig : '');
		sym.classList.toggle('hide', o.sym === 'nessuno');
		var ph = $('ph');
		if (ph) ph.classList.toggle('hide', !o.foto);
		document.body.classList.toggle('bw', !!o.bw);
		$('qrbox').classList.toggle('hide', !o.qr);
		blocks.forEach(function (k) {
			var el = document.querySelector('[data-k="' + k + '"]');
			el.textContent = val(k);
		});
		fit();
		scale();
	}

	// Comandi
	['tipo', 'fmt', 'g', 'sym'].forEach(function (k) {
		var s = $('o-' + k); s.value = o[k];
		s.addEventListener('change', function () { if (document.activeElement && document.activeElement.blur) document.activeElement.blur(); o[k] = s.value; render(); markDirty(); });
	});
	['foto', 'bw', 'qr'].forEach(function (k) {
		var c = $('o-' + k); c.checked = !!o[k];
		if (k === 'foto' && !C.photo) { c.disabled = true; c.parentNode.title = 'Nessuna foto nel necrologio'; }
		c.addEventListener('change', function () { o[k] = c.checked ? 1 : 0; render(); markDirty(); });
	});
	blocks.forEach(function (k) {
		var el = document.querySelector('[data-k="' + k + '"]');
		el.addEventListener('input', function () {
			texts[o.tipo] = texts[o.tipo] || {};
			texts[o.tipo][k] = el.innerText.replace(/\n$/, '');
			fit();
			markDirty();
		});
	});
	$('reset').addEventListener('click', function () {
		if (!confirm('Rimettere i testi proposti per questo tipo di manifesto?')) return;
		delete texts[o.tipo];
		render(); markDirty();
	});
	$('save').addEventListener('click', save);
	$('print').addEventListener('click', function () {
		if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
		var go = function () { window.print(); };
		dirty ? save().then(go) : go();
	});
	window.addEventListener('resize', scale);
	window.addEventListener('beforeprint', function () { stage.style.transform = 'none'; stage.style.marginLeft = '0'; });
	window.addEventListener('afterprint', scale);
	window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

	// Piede e QR
	$('ag').innerHTML = '';
	var b = document.createElement('b'); b.textContent = C.agency; $('ag').appendChild(b);
	$('ag').appendChild(document.createTextNode(C.info || ''));
	$('qrt').textContent = C.qrtxt;
	$('qru').textContent = C.url;
	if (window.qrcode) { var q = qrcode(0, 'M'); q.addData(C.qr); q.make(); $('qrimg').src = q.createDataURL(12, 2); }

	if (document.fonts && document.fonts.ready) document.fonts.ready.then(render);
	var img = $('ph'); if (img && !img.complete) img.addEventListener('load', render);
	render();
})();
