/* Memoria: trova il volto in una foto e la inquadra.
 * Il riconoscimento avviene nel browser (face-api, modello Tiny Face Detector): la foto non va da nessuna parte.
 * memoriaVolto(fileOUrl) → Promise<{x, y, h}> in % dell'immagine (centro del volto e altezza), oppure null.
 * memoriaFrame(img, focus) → posiziona l'immagine nel suo contenitore con il volto centrato e grande il giusto. */
(function () {
	var me = document.currentScript && document.currentScript.src;
	var base = (window.memoriaVoltoBase || (me ? me.replace(/volto\.js.*$/, '') : ''));
	var lib = null, model = null;

	function load() {
		if (lib) return lib;
		lib = new Promise(function (ok, ko) {
			if (window.faceapi) return ok(window.faceapi);
			var s = document.createElement('script');
			s.src = base + 'vendor/face-api.js?v=1.7.15';
			s.onload = function () { ok(window.faceapi); };
			s.onerror = ko;
			document.head.appendChild(s);
		});
		return lib;
	}
	function net(fa) {
		if (!model) model = fa.nets.tinyFaceDetector.loadFromUri(base + 'vendor/model');
		return model;
	}
	function toImage(src) {
		return new Promise(function (ok, ko) {
			var i = new Image(), url = null;
			if (typeof src !== 'string') { url = URL.createObjectURL(src); i.src = url; } else { i.crossOrigin = 'anonymous'; i.src = src; }
			i.onload = function () { ok({ img: i, done: function () { if (url) URL.revokeObjectURL(url); } }); };
			i.onerror = ko;
		});
	}

	window.memoriaVolto = function (src) {
		var t = new Promise(function (ok) { setTimeout(function () { ok(null); }, 25000); });
		var run = Promise.all([load(), toImage(src)]).then(function (r) {
			var fa = r[0], im = r[1].img;
			return net(fa).then(function () {
				var w = im.naturalWidth, h = im.naturalHeight, k = Math.min(1, 900 / Math.max(w, h));
				var c = document.createElement('canvas'); c.width = Math.round(w * k); c.height = Math.round(h * k);
				c.getContext('2d').drawImage(im, 0, 0, c.width, c.height);
				r[1].done();
				var tries = [608, 416, 800];
				var go = function (i) {
					if (i >= tries.length) return null;
					return fa.detectAllFaces(c, new fa.TinyFaceDetectorOptions({ inputSize: tries[i], scoreThreshold: 0.35 })).then(function (d) {
						if (!d || !d.length) return go(i + 1);
						d.sort(function (a, b) { return (b.box.width * b.box.height * b.score) - (a.box.width * a.box.height * a.score); });
						var b = d[0].box;
						return {
							x: Math.round((b.x + b.width / 2) / c.width * 1000) / 10,
							y: Math.round((b.y + b.height / 2) / c.height * 1000) / 10,
							h: Math.round(b.height / c.height * 1000) / 10
						};
					});
				};
				return go(0);
			});
		}).catch(function (e) { if (window.console) console.warn('memoria volto', e); return null; });
		return Promise.race([run, t]);
	};

	window.memoriaParseFocus = function (s) {
		var m = /^(\d{1,3}(?:\.\d+)?),(\d{1,3}(?:\.\d+)?)(?:,(\d{1,3}(?:\.\d+)?))?$/.exec(s || '');
		return m ? { x: +m[1], y: +m[2], h: m[3] ? +m[3] : 0 } : null;
	};

	/* Inquadratura: il volto a circa il 40% dall'alto, alto circa il 40% del riquadro (senza mai ingrandire oltre 3,5x). */
	window.memoriaFrame = function (img, f) {
		var box = img.parentElement;
		if (!img.naturalWidth || !box) return;
		var W = box.clientWidth, H = box.clientHeight;
		if (!W || !H) return;
		var w = img.naturalWidth, h = img.naturalHeight;
		var fx = f ? f.x / 100 : 0.5, fy = f ? f.y / 100 : 0.3;
		var c = Math.max(W / w, H / h), z = 1;
		if (f && f.h) z = Math.max(1, Math.min(3.5, (0.42 * H) / (f.h / 100 * h * c)));
		var S = c * z, rw = w * S, rh = h * S;
		var left = W / 2 - fx * rw, top = 0.42 * H - fy * rh;
		left = Math.min(0, Math.max(W - rw, left));
		top = Math.min(0, Math.max(H - rh, top));
		img.style.position = 'absolute';
		img.style.maxWidth = 'none';
		img.style.objectFit = 'fill';
		img.style.width = (rw / W * 100).toFixed(3) + '%';
		img.style.height = (rh / H * 100).toFixed(3) + '%';
		img.style.left = (left / W * 100).toFixed(3) + '%';
		img.style.top = (top / H * 100).toFixed(3) + '%';
		img.dataset.s = S;
	};
})();
