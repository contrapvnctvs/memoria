/* Memoria: editor del manifesto. */
(function () {
	var C = window.memoriaMan, $ = function (id) { return document.getElementById(id); };
	var sheet = $('sheet'), inner = $('inner'), colb = $('colb'), stage = $('stage'), st = $('st');
	var saved = C.saved || {};
	var o = Object.assign({ tipo: 'necrologio', fmt: C.fmt || 'a4o', stile: C.stile || 'lilla', g: 'n', sym: 'nessuno', foto: C.photo ? 1 : 0, bw: 0, qr: 1 }, saved.opts || {});
	if (!C.formats[o.fmt]) o.fmt = 'a4o';
	var texts = (saved.texts && !Array.isArray(saved.texts)) ? saved.texts : {};
	var blocks = C.blocks;
	var dirty = false, timer = null;

	function def(k) { return ((C.defaults[o.g] || {})[o.tipo] || {})[k] || ''; }
	function val(k) { var t = texts[o.tipo]; return t && typeof t[k] === 'string' ? t[k] : def(k); }
	function el(k) { return document.querySelector('[data-k="' + k + '"]'); }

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

	// Righe del programma: vuote = attenuate a schermo, tolte in stampa e nell'immagine.
	function rows() {
		document.querySelectorAll('.row').forEach(function (r) {
			var t = r.querySelector('.txt');
			r.classList.toggle('off', !t.textContent.trim());
		});
		var any = Array.prototype.some.call(document.querySelectorAll('.row'), function (r) { return !r.classList.contains('off'); });
		$('rows').classList.toggle('none', !any);
	}

	// Adatta i testi al foglio: prima il nome alla larghezza, poi il resto all'altezza.
	function overflow() {
		var box = (o.stile === 'lilla' && o.fmt !== 'story') ? colb : inner;
		var f = sheet.classList.contains('L-v') && o.stile === 'lilla' ? inner : box;
		return box.scrollHeight > box.clientHeight + 1 || f.scrollHeight > f.clientHeight + 1;
	}
	function fit() {
		var name = el('name'), wrap = (o.stile === 'lilla' && o.fmt !== 'story') ? colb : inner;
		var ns = 1;
		sheet.style.setProperty('--ns', ns);
		var avail = (o.stile === 'lilla' && o.fmt === 'story') ? name.clientWidth : wrap.clientWidth - (parseFloat(getComputedStyle(wrap).paddingLeft) || 0) - (parseFloat(getComputedStyle(wrap).paddingRight) || 0);
		while (name.scrollWidth > avail && ns > 0.4) { ns -= 0.03; sheet.style.setProperty('--ns', ns.toFixed(2)); }
		var fs = o.stile === 'lilla' ? 1.1 : 1.15;
		sheet.style.setProperty('--fs', fs);
		while (overflow() && fs > 0.5) { fs -= 0.025; sheet.style.setProperty('--fs', fs.toFixed(3)); }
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
		var f = C.formats[o.fmt] || C.formats.a4o;
		var land = f[1] > f[2];
		sheet.className = 'sheet s-' + o.stile + ' f-' + o.fmt + (land ? ' L-o' : ' L-v') + (o.bw ? ' bw' : '') + (o.fmt !== 'story' ? ' mrg' : '');
		sheet.style.width = f[1] + 'mm';
		sheet.style.height = f[2] + 'mm';
		sheet.style.setProperty('--k', (Math.min(f[1], f[2]) / 210).toFixed(4));
		sheet.style.setProperty('--u', (sheet.offsetWidth / (land ? 1123 : (o.fmt === 'story' ? 460 : 794))).toFixed(5) + 'px');
		$('pg').textContent = '@page{size:' + f[1] + 'mm ' + f[2] + 'mm;margin:0}';
		var sym = $('sym');
		sym.className = 'sym' + (o.sym === 'rametto' ? ' rametto' : '');
		sym.innerHTML = o.sym === 'croce' ? window.memoriaCross : (o.sym === 'rametto' ? window.memoriaSprig : '');
		sym.classList.toggle('hide', o.sym === 'nessuno');
		var ph = $('phw');
		if (ph) ph.classList.toggle('hide', !o.foto);
		$('qrbox').classList.toggle('hide', !o.qr && o.fmt !== 'story');
		blocks.forEach(function (k) { var e = el(k); if (e) e.textContent = val(k); });
		$('print').classList.toggle('hide', o.fmt === 'story');
		$('img').textContent = o.fmt === 'story' ? 'Scarica immagine' : 'Immagine per WhatsApp';
		rows();
		fit();
		scale();
	}

	// Immagine PNG: a tutta pagina, senza bordo bianco, a buona risoluzione.
	function toImage() {
		if (!window.htmlToImage) { alert('Immagine non disponibile in questo browser.'); return; }
		var btn = $('img'); btn.disabled = true; var lab = btn.textContent; btn.textContent = 'Preparo…';
		if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
		var hadMrg = sheet.classList.contains('mrg');
		sheet.classList.remove('mrg');
		document.body.classList.add('exp');
		var prevT = stage.style.transform; stage.style.transform = 'none';
		fit();
		var target = o.fmt === 'story' ? 1080 : (sheet.offsetWidth > sheet.offsetHeight ? 2000 : 1414);
		var ratio = target / sheet.offsetWidth;
		var done = function () {
			if (hadMrg) sheet.classList.add('mrg');
			document.body.classList.remove('exp');
			stage.style.transform = prevT;
			fit(); scale();
			btn.disabled = false; btn.textContent = lab;
		};
		htmlToImage.toBlob(sheet, { pixelRatio: ratio, cacheBust: false, backgroundColor: '#ffffff', style: { boxShadow: 'none' } })
			.then(function (blob) {
				done();
				var name = 'necrologio-' + (C.file || C.id) + (o.fmt === 'story' ? '-storia' : '') + '.png';
				var file = new File([blob], name, { type: 'image/png' });
				var touch = window.matchMedia && window.matchMedia('(pointer:coarse)').matches;
				if (touch && navigator.canShare && navigator.canShare({ files: [file] })) {
					return navigator.share({ files: [file] }).catch(function () {});
				}
				var a = document.createElement('a');
				a.href = URL.createObjectURL(blob); a.download = name;
				document.body.appendChild(a); a.click();
				setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 4000);
			})
			.catch(function (e) { done(); console.error(e); alert('Non sono riuscito a creare l\'immagine. Riprova.'); });
	}

	// Comandi
	['tipo', 'fmt', 'stile', 'g', 'sym'].forEach(function (k) {
		var s = $('o-' + k); s.value = o[k];
		s.addEventListener('change', function () { if (document.activeElement && document.activeElement.blur) document.activeElement.blur(); o[k] = s.value; render(); markDirty(); });
	});
	['foto', 'bw', 'qr'].forEach(function (k) {
		var c = $('o-' + k); c.checked = !!o[k];
		if (k === 'foto' && !C.photo) { c.disabled = true; c.parentNode.title = 'Nessuna foto nel necrologio'; }
		c.addEventListener('change', function () { o[k] = c.checked ? 1 : 0; render(); markDirty(); });
	});
	blocks.forEach(function (k) {
		var e = el(k);
		if (!e) return;
		e.addEventListener('input', function () {
			texts[o.tipo] = texts[o.tipo] || {};
			texts[o.tipo][k] = e.innerText.replace(/\n$/, '');
			rows();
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
	$('img').addEventListener('click', function () { var go = toImage; dirty ? save().then(go) : go(); });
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
	var ag = $('ag'); ag.innerHTML = '';
	{
		var b = document.createElement('b'); b.textContent = C.agency; b.className = 'agn'; ag.appendChild(b);
		var sp = document.createElement('span'); sp.className = 'agi'; sp.textContent = C.info || ''; ag.appendChild(sp);
		var ad = document.createElement('span'); ad.className = 'aga'; ad.textContent = C.addr || ''; ag.appendChild(ad);
	}
	$('tel').textContent = C.tel || '';
	if (C.telsub) { var sm = document.createElement('small'); sm.textContent = C.telsub; $('tel').appendChild(sm); }
	$('qrt').textContent = C.qrtxt;
	$('qru').textContent = C.url;
	if (window.qrcode) { var q = qrcode(0, 'M'); q.addData(C.qr); q.make(); $('qrimg').src = q.createDataURL(12, 2); }

	if (document.fonts && document.fonts.ready) document.fonts.ready.then(render);
	var img = $('ph'); if (img && !img.complete) img.addEventListener('load', render);
	render();
})();
