/* Memoria: editor del manifesto. */
(function () {
	var C = window.memoriaMan, $ = function (id) { return document.getElementById(id); };
	var sheet = $('sheet'), inner = $('inner'), colb = $('colb'), stage = $('stage'), st = $('st');
	var saved = C.saved || {};
	var o = Object.assign({ tipo: 'necrologio', fmt: C.fmt || 'a4o', g: 'n', foto: C.photo ? 1 : 0, bw: 0, qr: 1 }, saved.opts || {});
	o.stile = 'lilla'; // lo stile classico non c'è più: anche i manifesti salvati prima passano al lilla
	delete o.sym;
	if (!C.formats[o.fmt]) o.fmt = 'a4o';
	var texts = (saved.texts && !Array.isArray(saved.texts)) ? saved.texts : {};
	var blocks = C.blocks;
	var dirty = false, timer = null;
	var focus = window.memoriaParseFocus ? window.memoriaParseFocus(C.focus) : null;
	function frame() { var im = $('ph'); if (im && window.memoriaFrame) window.memoriaFrame(im, focus); }
	function saveFocus() {
		if (!focus) return;
		var b = new URLSearchParams();
		b.append('action', 'memoria_foto_focus'); b.append('id', C.id);
		b.append('focus', focus.x + ',' + focus.y + (focus.h ? ',' + focus.h : ''));
		if (C.nonce) b.append('nonce', C.nonce);
		if (C.k) b.append('k', C.k);
		fetch(C.ajax, { method: 'POST', body: b, credentials: 'same-origin' }).catch(function () {});
	}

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


	// --- Storia 9:16: date e orari letti dalle righe e messi in grande
	var MESI = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
	var GG = ['domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato'];
	function ymd(x) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(x || ''); return m ? new Date(+m[1], m[2] - 1, +m[3]) : null; }
	function hhmm(x) { return x.replace(/[.,]/, ':'); }
	function parseEv(t, base, isFun) {
		var s = t.replace(/\s*\n\s*/g, ', '), out = { date: null, wd: null, times: [], place: '' };
		var w = /(^|[^a-zà-ÿ])(domenica|luned[iì]|marted[iì]|mercoled[iì]|gioved[iì]|venerd[iì]|sabato)(?![a-zà-ÿ])/i.exec(s);
		var dm = /\b(\d{1,2})\s+(gennaio|febbraio|marzo|aprile|maggio|giugno|luglio|agosto|settembre|ottobre|novembre|dicembre)\b(\s+\d{4})?/i.exec(s);
		if (w) out.wd = GG.indexOf(w[2].toLowerCase().replace(/i$/, 'ì'));
		if (dm) {
			var mo = MESI.indexOf(dm[2].toLowerCase()), b = base || new Date(), y = dm[3] ? +dm[3] : b.getFullYear();
			if (!dm[3]) { if (mo < b.getMonth() - 6) y++; else if (mo > b.getMonth() + 6) y--; }
			out.date = new Date(y, mo, +dm[1]);
		} else if (out.wd !== null && base) {
			for (var i = 0; i < 7; i++) { var d = new Date(base); d.setDate(d.getDate() - i); if (d.getDay() === out.wd) { out.date = d; break; } }
		} else if (isFun && base) out.date = base;
		var re = /(?:dalle\s+)?(\d{1,2}(?:[:.,]\d{2})?)\s*(?:[-–]|alle)\s*(\d{1,2}(?:[:.,]\d{2})?)(?!\d)|(?:\b(?:ore|alle|dalle)\s+)(\d{1,2}(?:[:.,]\d{2})?)(?!\d)|\b(\d{1,2}:\d{2})\b/gi, m, rest = s;
		while ((m = re.exec(s))) {
			out.times.push(m[1] ? hhmm(m[1]) + '–' + hhmm(m[2]) : hhmm(m[3] || m[4]).replace(/^(\d{1,2})$/, '$1:00'));
			rest = rest.replace(m[0], ' ');
		}
		if (w) rest = rest.replace(w[2], ' ');
		if (dm) rest = rest.replace(dm[0], ' ');
		rest = rest.replace(/\b(ore|dalle|alle|con orari(o)?|orari(o)?|il|del|di)\b(?=\s*(,|$|e\b))/gi, ' ')
			.replace(/(^|,)\s*e\s*(?=,|$)/g, '$1').replace(/\s+e\s*(?=,|$)/g, '')
			.replace(/\s{2,}/g, ' ').replace(/\s*,\s*(,\s*)+/g, ', ').replace(/^[\s,;:.–-]+|[\s,;:–-]+$/g, '');
		out.place = rest ? rest.charAt(0).toUpperCase() + rest.slice(1) : '';
		return out;
	}
	function events() {
		var box = $('evs'); box.innerHTML = '';
		if (o.fmt !== 'story') return;
		var base = ymd(C.fdate) || ymd(C.mdate);
		document.querySelectorAll('.row').forEach(function (r) {
			var txt = r.querySelector('.txt').textContent.trim(); if (!txt) return;
			var lab = r.querySelector('.lab').textContent.trim();
			// Collegamento online: niente date e orari da estrarre, il testo resta com'è (ID e passcode leggibili).
			var e = r.getAttribute('data-row') === 'onl' ? { date: null, wd: null, times: [], place: txt } : parseEv(txt, base, r.getAttribute('data-row') === 'fun');
			var ev = document.createElement('div'); ev.className = 'ev';
			var h = '';
			if (e.date || e.wd !== null) {
				var d = e.date, wd = d ? d.getDay() : e.wd;
				h += d ? '<div class="tile"><span class="wd">' + GG[wd].slice(0, 3).toUpperCase() + '</span><span class="dd">' + d.getDate() + '</span><span class="mm">' + MESI[d.getMonth()].slice(0, 3).toUpperCase() + '</span></div>'
					: '<div class="tile solo"><span class="wd">' + GG[wd].slice(0, 3).toUpperCase() + '</span></div>';
			} else ev.className += ' nt';
			var t = e.times.map(function (x) { return '<span class="t">' + (e.times.length === 1 && x.indexOf('–') < 0 ? '<small>ore</small>' : '') + x + '</span>'; }).join('');
			h += '<div><span class="l"></span>' + t + (e.place ? '<span class="p"></span>' : '') + '</div>';
			ev.innerHTML = h;
			ev.querySelector('.l').textContent = lab;
			if (e.place) ev.querySelector('.p').textContent = e.place;
			box.appendChild(ev);
		});
	}

	// Adatta i testi al foglio: prima il nome alla larghezza, poi il resto all'altezza.
	// Spazio occupato dai testi nel loro riquadro (anche con lo zoom dell'anteprima).
	function boxOf() { return (o.stile === 'lilla' && o.fmt === 'story') ? inner : (o.stile === 'lilla' ? colb : inner); }
	function filled(box) {
		var r = box.getBoundingClientRect(), k = box.offsetHeight ? r.height / box.offsetHeight : 1;
		var cs = getComputedStyle(box), avail = (box.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom)) * k;
		var top = Infinity, bot = -Infinity;
		(function walk(n) {
			Array.prototype.forEach.call(n.children, function (c) {
				var d = getComputedStyle(c).display;
				if (d === 'none') return;
				if (d === 'contents') return walk(c);
				var q = c.getBoundingClientRect();
				if (!q.height) return;
				top = Math.min(top, q.top); bot = Math.max(bot, q.bottom);
			});
		})(box);
		return top === Infinity ? 0 : (bot - top) / avail;
	}
	// Adatta i testi al foglio: il nome alla larghezza, poi tutto il resto cresce o cala fino a riempire bene lo spazio.
	function fit() {
		var story = o.stile === 'lilla' && o.fmt === 'story';
		var name = el('name'), wrap = story ? $('head') : boxOf();
		var avail = story ? wrap.clientWidth : wrap.clientWidth - (parseFloat(getComputedStyle(wrap).paddingLeft) || 0) - (parseFloat(getComputedStyle(wrap).paddingRight) || 0);
		sheet.style.setProperty('--fs', 1);
		// Nomi lunghi: prima si prova su una riga; se così diventerebbe troppo piccolo, va su due righe bilanciate.
		var lines = function () { var lh = parseFloat(getComputedStyle(name).lineHeight) || parseFloat(getComputedStyle(name).fontSize); return Math.round(name.offsetHeight / lh); };
		var search = function (maxLines) {
			var lo = 0.4, hi = 1.3, ns = hi;
			for (var i = 0; i < 11; i++) {
				sheet.style.setProperty('--ns', ns.toFixed(3));
				if (name.scrollWidth > avail + 1 || lines() > maxLines) hi = ns; else lo = ns;
				ns = (lo + hi) / 2;
			}
			sheet.style.setProperty('--ns', lo.toFixed(3));
			return lo;
		};
		sheet.classList.remove('n2');
		if (story) search(3);
		else if (search(1) < 0.85 && /\s/.test(name.textContent.trim())) { sheet.classList.add('n2'); search(2); }
		var box = boxOf(), target = story ? 0.97 : 0.93;
		lo = 0.5; hi = o.stile === 'lilla' ? 1.7 : 1.6;
		for (var j = 0; j < 12; j++) {
			var fs = (lo + hi) / 2;
			sheet.style.setProperty('--fs', fs.toFixed(3));
			if (filled(box) > target) hi = fs; else lo = fs;
		}
		sheet.style.setProperty('--fs', lo.toFixed(3));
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
		var social = o.fmt === 'story' || o.fmt === 'f45';
		sheet.className = 'sheet s-' + o.stile + ' f-' + o.fmt + (land ? ' L-o' : ' L-v') + (o.bw ? ' bw' : '') + (!social ? ' mrg' : '');
		sheet.style.width = f[1] + 'mm';
		sheet.style.height = f[2] + 'mm';
		sheet.style.setProperty('--k', (Math.min(f[1], f[2]) / 210).toFixed(4));
		sheet.style.setProperty('--u', (sheet.offsetWidth / (land ? 1123 : (o.fmt === 'story' ? 460 : 794))).toFixed(5) + 'px');
		$('pg').textContent = '@page{size:' + f[1] + 'mm ' + f[2] + 'mm;margin:0}';
		var ph = $('phw');
		if (ph) ph.classList.toggle('hide', !o.foto);
		sheet.classList.toggle('nofoto', !ph || !o.foto);
		frame();
		$('qrbox').classList.toggle('hide', !o.qr && !social);
		$('qru').textContent = o.fmt === 'f45' ? C.url.split('/')[0] : C.url;
		// Passcode: solo se scelto, e mai nei formati social (storia, Facebook) che finiscono in pubblico.
		var pwl = $('pwl');
		if (pwl) { pwl.textContent = C.pass ? 'Passcode: ' + C.pass : ''; pwl.classList.toggle('hide', !(o.pw && C.pass && !social)); }
		blocks.forEach(function (k) { var e = el(k); if (e) e.textContent = val(k); });
		$('print').classList.toggle('hide', social);
		$('img').textContent = social ? 'Scarica immagine' : 'Immagine per WhatsApp';
		$('hint').textContent = o.fmt === 'story' ? 'Date e orari vengono presi dalle righe del programma: per cambiarli passa al formato A4 e modifica lì.' : 'Clicca su un testo per modificarlo: le dimensioni si adattano da sole. Le righe vuote non vengono stampate. "PDF da stampare" crea il file alla misura giusta: si stampa al 100%, senza adattare.';
		rows();
		events();
		fit();
		scale();
	}

	// Esportazione: immagine PNG (a tutta pagina) o PDF per la stampa (con il bordo bianco, misura esatta del foglio).
	var jspdfReady = null;
	function loadPdf() {
		if (window.jspdf) return Promise.resolve(window.jspdf);
		if (!jspdfReady) jspdfReady = new Promise(function (ok, ko) {
			var sc = document.createElement('script'); sc.src = C.base + 'assets/vendor/jspdf.umd.min.js?v=2.5.2';
			sc.onload = function () { ok(window.jspdf); }; sc.onerror = ko; document.head.appendChild(sc);
		});
		return jspdfReady;
	}
	function deliver(blob, name, type) {
		var file = new File([blob], name, { type: type });
		var touch = window.matchMedia && window.matchMedia('(pointer:coarse)').matches;
		if (touch && navigator.canShare && navigator.canShare({ files: [file] })) {
			return navigator.share({ files: [file] }).catch(function () {});
		}
		var a = document.createElement('a');
		a.href = URL.createObjectURL(blob); a.download = name;
		document.body.appendChild(a); a.click();
		setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 4000);
	}
	function exportAs(kind) {
		if (!window.htmlToImage) { alert('Funzione non disponibile in questo browser.'); return; }
		var btn = $(kind === 'pdf' ? 'print' : 'img'); btn.disabled = true; var lab = btn.textContent; btn.textContent = 'Preparo…';
		if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
		// L'immagine per WhatsApp è sempre verticale: si legge meglio sul telefono.
		var keepFmt = o.fmt, fo = C.formats[o.fmt] || C.formats.a4o;
		if (kind === 'img' && o.fmt !== 'story' && fo[1] > fo[2]) { o.fmt = 'a4'; render(); }
		var f = C.formats[o.fmt] || C.formats.a4o;
		var hadMrg = sheet.classList.contains('mrg');
		if (kind === 'img') sheet.classList.remove('mrg');
		document.body.classList.add('exp');
		var prevT = stage.style.transform; stage.style.transform = 'none';
		fit(); frame();
		var ratio;
		if (kind === 'img') {
			ratio = (o.fmt === 'story' || o.fmt === 'f45' ? 1080 : (sheet.offsetWidth > sheet.offsetHeight ? 2000 : 1414)) / sheet.offsetWidth;
		} else {
			// 250 dpi per A4 e A3, meno per i manifesti grandi (i telefoni non reggono immagini enormi)
			var win = f[1] / 25.4, hin = f[2] / 25.4, dpi = Math.min(250, Math.sqrt(16e6 / (win * hin)));
			ratio = (win * dpi) / sheet.offsetWidth;
		}
		var done = function () {
			if (hadMrg) sheet.classList.add('mrg');
			document.body.classList.remove('exp');
			stage.style.transform = prevT;
			if (o.fmt !== keepFmt) { o.fmt = keepFmt; render(); }
			fit(); frame(); scale();
			btn.disabled = false; btn.textContent = lab;
		};
		var opts = { pixelRatio: ratio, cacheBust: false, backgroundColor: '#ffffff', quality: 0.92, style: { boxShadow: 'none' } };
		var safari = /^((?!chrome|crios|android).)*safari/i.test(navigator.userAgent);
		var shot = kind === 'img' ? htmlToImage.toBlob : htmlToImage.toJpeg;
		// Safari a volte disegna la prima volta senza foto e senza caratteri: si fa un giro a vuoto prima.
		(safari ? shot(sheet, opts).then(function () { return shot(sheet, opts); }) : shot(sheet, opts))
			.then(function (res) {
				var base = 'necrologio-' + (C.file || C.id) + (o.fmt === 'story' ? '-storia' : '');
				if (kind === 'img') base = base.replace(/-storia$/, '') + (o.fmt === 'story' ? '-storia' : (o.fmt === 'f45' ? '-facebook' : '-whatsapp'));
				if (kind === 'img') { done(); return deliver(res, base + '.png', 'image/png'); }
				return loadPdf().then(function (lib) {
					var land = f[1] > f[2];
					var doc = new lib.jsPDF({ orientation: land ? 'landscape' : 'portrait', unit: 'mm', format: [Math.min(f[1], f[2]), Math.max(f[1], f[2])], compress: true });
					doc.addImage(res, 'JPEG', 0, 0, f[1], f[2], undefined, 'FAST');
					var blob = doc.output('blob');
					done();
					return deliver(blob, base + '-' + o.fmt + '.pdf', 'application/pdf');
				});
			})
			.catch(function (e) { done(); console.error(e); alert('Non sono riuscito a preparare il file. Riprova.'); });
	}

	// Comandi
	['tipo', 'fmt', 'g'].forEach(function (k) {
		var s = $('o-' + k); s.value = o[k];
		s.addEventListener('change', function () { if (document.activeElement && document.activeElement.blur) document.activeElement.blur(); o[k] = s.value; render(); markDirty(); });
	});
	['foto', 'bw', 'qr', 'pw'].forEach(function (k) {
		var c = $('o-' + k); if (!c) return; c.checked = !!o[k];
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
			events();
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
	$('img').addEventListener('click', function () { var go = function () { exportAs('img'); }; dirty ? save().then(go) : go(); });
	$('print').addEventListener('click', function () { var go = function () { exportAs('pdf'); }; dirty ? save().then(go) : go(); });

	// Facebook (fase 1): immagine 4:5, testo e link da copiare. Il pulsante c'è solo con il consenso della famiglia.
	if (C.fb && $('fb')) {
		var fbp = $('fbp');
		var openFb = function () { fbp.classList.remove('hide'); scale(); };
		$('fb').addEventListener('click', function () { fbp.classList.toggle('hide'); scale(); });
		$('fb-img').addEventListener('click', function () {
			var prev = o.fmt; o.fmt = 'f45'; $('o-fmt').value = 'f45'; render();
			var go = function () { exportAs('img'); };
			setTimeout(function () { dirty ? save().then(go) : go(); void prev; }, 50);
		});
		fbp.querySelectorAll('[data-fbcopy]').forEach(function (b) {
			b.addEventListener('click', function () {
				var v = C.fb[b.getAttribute('data-fbcopy')], lab = b.textContent;
				var ok = function () { b.textContent = 'Copiato'; setTimeout(function () { b.textContent = lab; }, 1600); };
				if (navigator.clipboard) navigator.clipboard.writeText(v).then(ok, function () { prompt('Copia:', v); });
				else prompt('Copia:', v);
			});
		});
		if (/[?&]fb=1/.test(location.search)) openFb();
	}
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
	if (window.memoriaQR) {
		var negQR = !!(window.memoriaQRcfg || {}).neg;
		$('qrimg').src = memoriaQR.url(C.qr, { margin: negQR ? 2 : 1 });
		$('qrimg').classList.toggle('neg', negQR);
	}

	if (document.fonts && document.fonts.ready) document.fonts.ready.then(render);
	var img = $('ph'); if (img && !img.complete) img.addEventListener('load', render);

	// Volto: se la foto non è ancora stata inquadrata, lo cerca adesso e salva il risultato.
	if (img && !focus && window.memoriaVolto) {
		window.memoriaVolto(C.photo).then(function (f) { if (f && !focus) { focus = f; frame(); saveFocus(); } });
	}
	// Trascinando la foto si sposta l'inquadratura.
	var phc = $('phc');
	if (phc && img) {
		var drag = null;
		phc.addEventListener('pointerdown', function (e) {
			if (!focus) focus = { x: 50, y: 30, h: 0 };
			var r = img.getBoundingClientRect();
			drag = { x: e.clientX, y: e.clientY, fx: focus.x, fy: focus.y, w: r.width, h: r.height };
			phc.setPointerCapture(e.pointerId); phc.style.cursor = 'grabbing'; e.preventDefault();
		});
		phc.addEventListener('pointermove', function (e) {
			if (!drag) return;
			focus.x = Math.round(Math.min(100, Math.max(0, drag.fx - (e.clientX - drag.x) / drag.w * 100)) * 10) / 10;
			focus.y = Math.round(Math.min(100, Math.max(0, drag.fy - (e.clientY - drag.y) / drag.h * 100)) * 10) / 10;
			frame();
		});
		var end = function () { if (!drag) return; drag = null; phc.style.cursor = ''; saveFocus(); setStatus('Foto spostata'); };
		phc.addEventListener('pointerup', end); phc.addEventListener('pointercancel', end);
	}
	render();
})();
