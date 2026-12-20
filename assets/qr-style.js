/*
 * Memoria – QR code con design personalizzato (puntini tondi, occhi tondi, logo al centro).
 * Usa qrcode-generator (assets/qrcode.js) solo per la matrice e disegna un SVG.
 * Configurazione in window.memoriaQRcfg: { dots, eyes, color, eye, bg, logo }.
 *   dots: 'round' | 'rounded' | 'square'      eyes: 'round' | 'rounded' | 'square'
 *   logo: data URL dell'immagine (vuoto = niente logo)
 */
(function () {
	'use strict';

	/*
	 * Cinque abbinamenti corpo / cornice degli occhi / centro degli occhi, tutti in parte o del tutto tondeggianti.
	 * [corpo, occhi]
	 */
	var PRESETS = {
		sobrio:   ['square', 'soft'],   // quadratini classici, solo gli occhi arrotondati: il più serio
		fluido:   ['fluid', 'rounded'], // moduli uniti con gli angoli esterni tondi
		pioggia:  ['vlines', 'rounded'], // linee verticali
		perle:    ['fluid', 'round'],   // fluido con occhi tondi
		foglia:   ['soft', 'leaf']      // quadratini morbidi, occhi a foglia
	};

	function cfg(o) {
		var d = { style: 'sobrio', dots: '', eyes: '', color: '#2e2350', eye: '', bg: '#ffffff', neg: false, light: '#ffffff', logo: '', margin: 2, logoSize: 0.22 };
		var c = window.memoriaQRcfg || {}, k;
		for (k in c) if (c[k] !== undefined && c[k] !== null) d[k] = c[k];
		for (k in (o || {})) if (o[k] !== undefined && o[k] !== null) d[k] = o[k];
		if (!d.eye) d.eye = d.color;
		var pr = PRESETS[d.style] || PRESETS.sobrio;
		if (!d.dots) d.dots = pr[0];
		if (!d.eyes) d.eyes = pr[1];
		// Negativo: moduli chiari su fondo scuro (il colore scelto diventa lo sfondo).
		if (d.neg) { d.bg = d.color; d.color = d.light; d.eye = d.light; }
		return d;
	}

	function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'); }
	function n2(v) { return Math.round(v * 1000) / 1000; }

	function circle(cx, cy, r) {
		return 'M' + n2(cx - r) + ' ' + n2(cy) + 'a' + n2(r) + ' ' + n2(r) + ' 0 1 0 ' + n2(2 * r) + ' 0a' + n2(r) + ' ' + n2(r) + ' 0 1 0 ' + n2(-2 * r) + ' 0z';
	}
	function rrect(x, y, w, h, r) {
		if (r <= 0) return 'M' + n2(x) + ' ' + n2(y) + 'h' + n2(w) + 'v' + n2(h) + 'h' + n2(-w) + 'z';
		return 'M' + n2(x + r) + ' ' + n2(y) + 'h' + n2(w - 2 * r) + 'a' + n2(r) + ' ' + n2(r) + ' 0 0 1 ' + n2(r) + ' ' + n2(r) + 'v' + n2(h - 2 * r)
			+ 'a' + n2(r) + ' ' + n2(r) + ' 0 0 1 ' + n2(-r) + ' ' + n2(r) + 'h' + n2(-(w - 2 * r)) + 'a' + n2(r) + ' ' + n2(r) + ' 0 0 1 ' + n2(-r) + ' ' + n2(-r)
			+ 'v' + n2(-(h - 2 * r)) + 'a' + n2(r) + ' ' + n2(r) + ' 0 0 1 ' + n2(r) + ' ' + n2(-r) + 'z';
	}

	/** Rettangolo con raggi diversi per angolo: [alto-sx, alto-dx, basso-dx, basso-sx]. */
	function rr4(x, y, w, h, r) {
		var a = r[0], b = r[1], c = r[2], e = r[3];
		return 'M' + n2(x + a) + ' ' + n2(y) + 'H' + n2(x + w - b) + (b ? 'A' + n2(b) + ' ' + n2(b) + ' 0 0 1 ' + n2(x + w) + ' ' + n2(y + b) : '')
			+ 'V' + n2(y + h - c) + (c ? 'A' + n2(c) + ' ' + n2(c) + ' 0 0 1 ' + n2(x + w - c) + ' ' + n2(y + h) : '')
			+ 'H' + n2(x + e) + (e ? 'A' + n2(e) + ' ' + n2(e) + ' 0 0 1 ' + n2(x) + ' ' + n2(y + h - e) : '')
			+ 'V' + n2(y + a) + (a ? 'A' + n2(a) + ' ' + n2(a) + ' 0 0 1 ' + n2(x + a) + ' ' + n2(y) : '') + 'Z';
	}

	/** Occhio (7×7 moduli) con angolo in x,y: anello esterno + centro 3×3. */
	function eye(x, y, kind, corner) {
		var ring, dot;
		if (kind === 'leaf') {
			// Foglia: due angoli opposti molto tondi, gli altri appena; l'angolo verso il centro del QR resta vivo.
			var big = 3, sm = 0.6, rIn = 2, bIn = 1.5;
			// 0 = in alto a sinistra, 1 = in alto a destra, 2 = in basso a sinistra.
			var R = corner === 0 ? [sm, big, sm, big] : [big, sm, big, sm];
			var Ri = R.map(function (v) { return v === big ? rIn : 0.3; });
			var Rb = R.map(function (v) { return v === big ? bIn : 0.2; });
			ring = rr4(x, y, 7, 7, R) + rr4(x + 1, y + 1, 5, 5, Ri);
			dot = rr4(x + 2, y + 2, 3, 3, Rb);
		} else if (kind === 'soft') {
			// Cornice con angoli esterni ben tondi, foro e centro appena smussati.
			ring = rrect(x, y, 7, 7, 1.9) + rrect(x + 1, y + 1, 5, 5, 0.8);
			dot = rrect(x + 2, y + 2, 3, 3, 0.55);
		} else if (kind === 'round') {
			ring = circle(x + 3.5, y + 3.5, 3.5) + circle(x + 3.5, y + 3.5, 2.5);
			dot = circle(x + 3.5, y + 3.5, 1.5);
		} else {
			var r1 = kind === 'rounded' ? 2 : 0, r2 = kind === 'rounded' ? 1.2 : 0, r3 = kind === 'rounded' ? 0.9 : 0;
			ring = rrect(x, y, 7, 7, r1) + rrect(x + 1, y + 1, 5, 5, r2);
			dot = rrect(x + 2, y + 2, 3, 3, r3);
		}
		return { ring: ring, dot: dot };
	}

	function matrix(text, ec) {
		var q = window.qrcode(0, ec);
		q.addData(text);
		q.make();
		return q;
	}

	/** SVG del QR code (stringa). */
	function svg(text, o) {
		o = cfg(o);
		var hasLogo = !!o.logo;
		var q = matrix(text, hasLogo ? 'H' : 'M');
		var n = q.getModuleCount(), m = o.margin, size = n + 2 * m;
		var inEye = function (r, c) { return (r < 7 && c < 7) || (r < 7 && c >= n - 7) || (r >= n - 7 && c < 7); };

		// Area libera per il logo: un quadrato al centro, al massimo il 22% del lato (correzione H regge il 30%).
		var lw = 0, l0 = 0, l1 = -1;
		if (hasLogo) {
			lw = Math.floor(n * o.logoSize);
			if ((n - lw) % 2) lw++;
			l0 = (n - lw) / 2; l1 = l0 + lw - 1;
		}
		var inLogo = function (r, c) { return hasLogo && r >= l0 - 1 && r <= l1 + 1 && c >= l0 - 1 && c <= l1 + 1; };

		var on = function (r, c) { return r >= 0 && c >= 0 && r < n && c < n && q.isDark(r, c) && !inEye(r, c) && !inLogo(r, c); };
		var d = '', r, c, x, y;
		if (o.dots === 'vlines' || o.dots === 'hlines') {
			// Linee: tratti consecutivi nella stessa colonna (o riga) diventano una capsula.
			var vert = o.dots === 'vlines', W = 0.74, off = (1 - W) / 2;
			for (var a1 = 0; a1 < n; a1++) {
				for (var b1 = 0; b1 < n; b1++) {
					if (!(vert ? on(b1, a1) : on(a1, b1))) continue;
					var len = 1;
					while (b1 + len < n && (vert ? on(b1 + len, a1) : on(a1, b1 + len))) len++;
					d += vert ? rrect(a1 + m + off, b1 + m + off, W, len - 2 * off, W / 2) : rrect(b1 + m + off, a1 + m + off, len - 2 * off, W, W / 2);
					b1 += len - 1;
				}
			}
		} else {
			for (r = 0; r < n; r++) {
				for (c = 0; c < n; c++) {
					if (!on(r, c)) continue;
					x = c + m; y = r + m;
					if (o.dots === 'fluid') {
						// Angolo tondo solo dove i due vicini di quell'angolo sono vuoti: i moduli si uniscono come nell'esempio "Easy".
						var up = on(r - 1, c), dn = on(r + 1, c), lf = on(r, c - 1), rt = on(r, c + 1), R5 = 0.5;
						d += rr4(x, y, 1, 1, [(!up && !lf) ? R5 : 0, (!up && !rt) ? R5 : 0, (!dn && !rt) ? R5 : 0, (!dn && !lf) ? R5 : 0]);
					} else if (o.dots === 'soft') d += rrect(x + 0.06, y + 0.06, 0.88, 0.88, 0.3);
					else if (o.dots === 'round') d += circle(x + 0.5, y + 0.5, 0.46);
					else d += 'M' + x + ' ' + y + 'h1v1h-1z';
				}
			}
		}
		var eyes = [[0, 0], [n - 7, 0], [0, n - 7]].map(function (p, i) { return eye(p[0] + m, p[1] + m, o.eyes, i); });
		var out = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 ' + size + ' ' + size + '" shape-rendering="geometricPrecision">';
		if (o.bg && o.bg !== 'none') out += '<rect width="' + size + '" height="' + size + '" fill="' + esc(o.bg) + '"/>';
		out += '<path fill="' + esc(o.color) + '" d="' + d + '"/>';
		out += '<path fill="' + esc(o.eye) + '" fill-rule="evenodd" d="' + eyes.map(function (e) { return e.ring; }).join('') + '"/>';
		out += '<path fill="' + esc(o.eye) + '" d="' + eyes.map(function (e) { return e.dot; }).join('') + '"/>';
		if (hasLogo) {
			var pad = 0.4, lx = l0 + m - pad, lwp = lw + 2 * pad;
			out += '<clipPath id="mqrl"><rect x="' + n2(lx) + '" y="' + n2(lx) + '" width="' + n2(lwp) + '" height="' + n2(lwp) + '" rx="' + n2(lwp * 0.22) + '"/></clipPath>';
			out += '<image clip-path="url(#mqrl)" x="' + n2(lx) + '" y="' + n2(lx) + '" width="' + n2(lwp) + '" height="' + n2(lwp) + '" preserveAspectRatio="xMidYMid slice" href="' + esc(o.logo) + '" xlink:href="' + esc(o.logo) + '"/>';
		}
		return out + '</svg>';
	}

	function url(text, o) {
		return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg(text, o));
	}

	/** PNG per la stampa (Promise con il data URL). */
	function png(text, px, o) {
		return new Promise(function (ok, ko) {
			var img = new Image();
			img.onload = function () {
				var cv = document.createElement('canvas');
				cv.width = cv.height = px || 1200;
				var g = cv.getContext('2d');
				g.drawImage(img, 0, 0, cv.width, cv.height);
				try { ok(cv.toDataURL('image/png')); } catch (e) { ko(e); }
			};
			img.onerror = ko;
			img.src = url(text, o);
		});
	}

	/** Riempie tutte le <img data-qr="…">; con data-qr-dl su un link prepara il PNG da scaricare. */
	function fill(root) {
		(root || document).querySelectorAll('img[data-qr]').forEach(function (i) { i.src = url(i.getAttribute('data-qr')); });
		(root || document).querySelectorAll('a[data-qr-png]').forEach(function (a) {
			png(a.getAttribute('data-qr-png'), 1200).then(function (d) { a.href = d; });
			a.download = 'qr-' + (a.getAttribute('data-name') || 'necrologio') + '.png';
		});
	}

	window.memoriaQR = { svg: svg, url: url, png: png, fill: fill, presets: PRESETS };
})();
