/* Memoria: nel modulo rapido trova il volto nella foto scelta e mostra come verrà inquadrata. */
(function () {
	var input = document.getElementById('nq_foto'), hid = document.getElementById('nq_focus'), box = document.getElementById('nq_vprev');
	if (!input || !hid || !box || !window.memoriaVolto) return;
	var form = input.form, img = box.querySelector('img'), msg = box.querySelector('.vmsg');
	var pending = null, url = null;

	input.addEventListener('change', function () {
		hid.value = '';
		if (url) { URL.revokeObjectURL(url); url = null; }
		var file = input.files && input.files[0];
		if (!file) { box.hidden = true; return; }
		box.hidden = false;
		msg.textContent = 'Cerco il volto nella foto…';
		url = URL.createObjectURL(file);
		img.removeAttribute('style');
		img.onload = function () { window.memoriaFrame(img, null); };
		img.src = url;
		var p = pending = window.memoriaVolto(file).then(function (f) {
			if (p !== pending) return;
			pending = null;
			if (f) {
				hid.value = f.x + ',' + f.y + ',' + f.h;
				msg.textContent = 'Volto trovato: la foto sarà inquadrata così.';
			} else {
				msg.textContent = 'Volto non trovato: la foto sarà centrata in alto. Si può spostare nel manifesto.';
			}
			if (img.complete) window.memoriaFrame(img, f);
		});
	});

	// Se si preme Pubblica mentre cerca ancora il volto, aspetta (al massimo qualche secondo).
	form.addEventListener('submit', function (e) {
		if (!pending) return;
		e.preventDefault(); e.stopImmediatePropagation();
		var btn = form.querySelector('button[type=submit]'); if (btn) btn.disabled = true;
		var go = function () { pending = null; if (btn) btn.disabled = false; if (form.requestSubmit) form.requestSubmit(); else form.submit(); };
		Promise.race([pending, new Promise(function (r) { setTimeout(r, 8000); })]).then(go);
	}, true);
})();
