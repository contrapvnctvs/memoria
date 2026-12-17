/* Memoria: "Lascia un fiore" e QR code per lo staff. */
(function () {
	var cfg = window.memoriaCfg || {};
	var T = cfg.t || {};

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
			if (!box.firstChild && window.qrcode) {
				var q = window.qrcode(0, 'M');
				q.addData(t.getAttribute('data-url'));
				q.make();
				var img = new Image();
				img.src = q.createDataURL(8, 4);
				img.alt = 'QR code';
				var a = document.createElement('a');
				a.href = q.createDataURL(24, 4);
				a.download = 'qr-' + (t.getAttribute('data-name') || 'necrologio') + '.gif';
				a.textContent = 'Scarica per la stampa';
				box.appendChild(img);
				box.appendChild(a);
			}
			box.hidden = false;
		});
	}

	function init() {
		document.querySelectorAll('.nb-plate[data-necro]').forEach(initFlower);
		document.querySelectorAll('.nb-qr-toggle').forEach(initQr);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
