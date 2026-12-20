/*
 * Memoria – QR code con design personalizzato (puntini tondi, occhi tondi, logo al centro).
 * Usa qrcode-generator (assets/qrcode.js) solo per la matrice e disegna un SVG.
 * Configurazione in window.memoriaQRcfg: { dots, eyes, color, eye, bg, logo }.
 *   dots: 'round' | 'rounded' | 'square'      eyes: 'round' | 'rounded' | 'square'
 *   logo: data URL dell'immagine (vuoto = niente logo)
 */
(function () {
	'use strict';

	function cfg(o) {
		var d = { dots: 'round', eyes: 'round', color: '#2e2350', eye: '', bg: '#ffffff', logo: '', margin: 2, logoSize: 0.22 };
		var c = window.memoriaQRcfg || {}, k;
		for (k in c) if (c[k] !== undefined && c[k] !== null) d[k] = c[k];
		for (k in (o || {})) if (o[k] !== undefined && o[k] !== null) d[k] = o[k];
		if (!d.eye) d.eye = d.color;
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

	/** Occhio (7×7 moduli) con angolo in x,y: anello esterno + centro 3×3. */
	function eye(x, y, kind) {
		var ring, dot;
		if (kind === 'round') {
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

		var d = '';
		for (var r = 0; r < n; r++) {
			for (var c = 0; c < n; c++) {
				if (!q.isDark(r, c) || inEye(r, c) || inLogo(r, c)) continue;
				var x = c + m, y = r + m;
				if (o.dots === 'round') d += circle(x + 0.5, y + 0.5, 0.46);
				else if (o.dots === 'rounded') d += rrect(x + 0.05, y + 0.05, 0.9, 0.9, 0.3);
				else d += 'M' + x + ' ' + y + 'h1v1h-1z';
			}
		}
		var eyes = [[0, 0], [n - 7, 0], [0, n - 7]].map(function (p) { return eye(p[0] + m, p[1] + m, o.eyes); });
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

	window.memoriaQR = { svg: svg, url: url, png: png, fill: fill };
})();
