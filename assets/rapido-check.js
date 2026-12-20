/* Memoria: controllo prima di pubblicare dal modulo rapido.
 * Propone correzioni sicure (maiuscole, spazi, accenti, orari) e segnala date incoerenti.
 * Niente viene cambiato senza conferma: le correzioni proposte sono spuntate e si possono togliere. */
(function () {
	var form = document.querySelector('.memoria-q form[enctype]');
	if (!form || !form.querySelector('[name="nome"]')) return;
	var isEdit = (form.querySelector('[name="memoria_edit"]') || {}).value > 0;
	var MESI = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
	var GIORNI = ['domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato'];
	var LABEL = { nome: 'Nome', cognome: 'Cognome', coniuge: 'Cognome del marito', luogo: 'Comune', f_luogo: 'Luogo del funerale', cam_luogo: 'Camera ardente: luogo', cam_orari: 'Camera ardente: orari', ros_luogo: 'Rosario: luogo', dopo_luogo: 'Dove (dopo il funerale)', on_note: 'Nota del collegamento online', testo: 'Testo' };
	var MINUSCOLE = /^(di|de|del|della|dei|degli|delle|da|dal|dalla|e|ed|in|a|al|alla|ai|agli|alle|con|per|su|tra|fra|ved\.?|vedova|nata|nato)$/i;

	function f(n) { return form.querySelector('[name="' + n + '"]'); }
	function v(n) { var e = f(n); return e ? e.value : ''; }
	function cap(w) { return w.charAt(0).toLocaleUpperCase('it') + w.slice(1); }
	function capWord(w) {
		// D'Amico, Dell'Orto, Rossi-Bianchi
		return w.toLocaleLowerCase('it').split('-').map(function (p) {
			return p.split("'").map(function (q, i, a) { return (i === 0 && a.length > 1 && q.length <= 4) || i > 0 || a.length === 1 ? cap(q) : q; }).join("'");
		}).join('-');
	}

	// --- correzioni comuni a tutti i testi
	function spazi(s) {
		return s
			.replace(/[ \t]{2,}/g, ' ')
			.replace(/ +([,.;:!?)])/g, '$1')
			.replace(/\( +/g, '(')
			.replace(/,(?=[A-Za-zÀ-ÿ])/g, ', ')
			.replace(/([a-zà-ÿ]{2})\.(?=[A-ZÀ-Þ])/g, '$1. ')
			.replace(/([a-zà-ÿ]{4,})\.(?=[a-zà-ÿ])/g, '$1. ')
			.replace(/[ \t]+$/gm, '')
			.trim();
	}
	function accenti(s) {
		return s
			.replace(/(^|[\s(«"])E['’`](?=\s|$|[,.;:])/g, '$1È')
			.replace(/(^|[\s(«"])e['’`](?=\s|$|[,.;:])/g, '$1è')
			.replace(/\b([a-zà-ÿ]*ch)e['’`](?=\s|$|[,.;:!?])/gi, '$1é')
			.replace(/\b(n|s)e['’`](?=\s|$|[,.;:!?])/g, '$1é')
			.replace(/\b([a-zà-ÿ]{2,})a['’`](?=\s|$|[,.;:!?])/g, '$1à')
			.replace(/\b([a-zà-ÿ]{2,})e['’`](?=\s|$|[,.;:!?])/g, '$1è')
			.replace(/\b([a-zà-ÿ]{2,})i['’`](?=\s|$|[,.;:!?])/g, '$1ì')
			.replace(/\b([a-zà-ÿ]{2,})o['’`](?=\s|$|[,.;:!?])/g, '$1ò')
			.replace(/\b([a-zà-ÿ]{1,})u['’`](?=\s|$|[,.;:!?])/g, '$1ù');
	}
	function orari(s) {
		// 9,30 9.30 9h30 → 9:30 (non le date tipo 12.03.2026)
		return s.replace(/\b([01]?\d|2[0-3])[.,h]([0-5]\d)\b(?![.,\/]\d)/g, '$1:$2');
	}
	function ripetute(s) {
		return s.replace(/\b([A-Za-zÀ-ÿ']{2,})(\s+)\1\b/gi, '$1');
	}
	function frasi(s) {
		var t = s.replace(/^([a-zà-ÿ])/, function (m) { return cap(m); });
		return t.replace(/([.!?]\s+)([a-zà-ÿ])/g, function (m, a, b) { return a + cap(b); });
	}
	function titolo(rest) {
		return rest.replace(/[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ'’.]*/g, function (w) { return MINUSCOLE.test(w) ? w.toLowerCase() : cap(w); });
	}
	function luogo(s) {
		// santi, nomi di chiese e cimiteri, vie: iniziali maiuscole come si scrivono i nomi propri
		var t = s.replace(/\b(?:(sant['’])|(santa|santo|santi|san|ss\.)\s+)([a-zà-ÿ])/gi, function (m, a, b, c) { return a ? cap(a.toLowerCase()) + cap(c) : cap(b.toLowerCase()) + ' ' + cap(c); });
		t = t.split(',').map(function (seg) {
			return seg
				.replace(/^(\s*)(via|viale|corso|c\.so|piazza|p\.zza|piazzale|largo|strada|vicolo|borgo|lungo\s*po)\b([^0-9]*)/i, function (m, sp, w, rest) { return sp + w.toLowerCase() + titolo(rest); })
				.replace(/^(\s*)(chiesa|parrocchia|basilica|santuario|cimitero|camposanto|tempio|sala|cappella|casa funeraria|ospedale|presidio|crematorio|duomo|cattedrale)\b([^0-9]*)/i, function (m, sp, w, rest) { return sp + cap(w.toLowerCase()) + titolo(rest); });
		}).join(',');
		return t.replace(/^([a-zà-ÿ])/, function (m) { return cap(m); });
	}
	function nome(s) {
		var t = spazi(s);
		var words = t.split(' ');
		var allLow = t === t.toLocaleLowerCase('it'), allUp = t === t.toLocaleUpperCase('it') && /[A-Z]/.test(t);
		return words.map(function (w, i) {
			if (i > 0 && MINUSCOLE.test(w) && !allUp) return w.toLowerCase();
			if (allLow || allUp || /^[a-zà-ÿ]/.test(w) || (w.length > 1 && w === w.toLocaleUpperCase('it') && /[A-ZÀ-Þ]{2}/.test(w))) return capWord(w);
			return w;
		}).join(' ');
	}

	// --- date
	function parseYmd(s) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || ''); return m ? new Date(+m[1], m[2] - 1, +m[3]) : null; }
	function giorni(a, b) { return Math.round((b - a) / 86400000); }
	function fmt(d) { return GIORNI[d.getDay()] + ' ' + d.getDate() + ' ' + MESI[d.getMonth()] + ' ' + d.getFullYear(); }

	function check() {
		var fixes = [], warns = [];
		function propose(n, fn) {
			var e = f(n); if (!e || !e.value.trim()) return;
			var to = fn(e.value);
			if (to !== e.value && to.trim() !== e.value.trim()) fixes.push({ n: n, from: e.value, to: to });
			else if (to !== e.value) e.value = to; // solo spazi in fondo: si sistema da solo
		}
		propose('nome', nome); propose('cognome', nome); propose('coniuge', nome);
		propose('luogo', function (s) { return spazi(s).split(' ').map(function (w, i) { return i && MINUSCOLE.test(w) ? w.toLowerCase() : capWord(w); }).join(' '); });
		['f_luogo', 'dopo_luogo', 'cam_luogo', 'ros_luogo'].forEach(function (n) { propose(n, function (s) { return luogo(accenti(spazi(s))); }); });
		propose('cam_orari', function (s) { return orari(spazi(s)).replace(/\s*-\s*/g, '-'); });
		propose('testo', function (s) { return frasi(orari(accenti(ripetute(s.split('\n').map(spazi).join('\n'))))); });

		var oggi = new Date(); oggi.setHours(0, 0, 0, 0);
		var n = parseYmd(v('nascita')), m = parseYmd(v('morte')), fd = parseYmd(v('f_data'));
		var ora = v('f_ora');
		if (n && m && m < n) warns.push('La data di morte è prima della data di nascita.');
		if (n && m && (m.getFullYear() - n.getFullYear()) > 110) warns.push('Risulterebbe un\'età di ' + (m.getFullYear() - n.getFullYear()) + ' anni: controlla l\'anno di nascita.');
		if (n && n > oggi) warns.push('La data di nascita è nel futuro.');
		if (m && m > oggi) warns.push('La data di morte è nel futuro.');
		if (m && fd && fd < m) warns.push('Il funerale risulta prima della morte.');
		if (m && fd && giorni(m, fd) > 21) warns.push('Il funerale è ' + giorni(m, fd) + ' giorni dopo la morte: controlla la data.');
		if (fd && !isEdit && giorni(fd, oggi) > 1) warns.push('Il funerale risulta già passato (' + fmt(fd) + ').');
		if (fd && fd.getDay() === 0) warns.push('Il funerale cade di domenica (' + fmt(fd) + '): è giusto?');
		if (ora) { var h = +ora.split(':')[0]; if (h < 7 || h > 20) warns.push('Orario del funerale insolito: ore ' + ora + '.'); }
		if ((fd || ora) && !v('f_luogo').trim()) warns.push('Manca il luogo del funerale.');
		if (fd && !ora) warns.push('Manca l\'ora del funerale.');
		var cd = parseYmd(v('cam_data')), rd = parseYmd(v('ros_data'));
		if (fd && cd && cd > fd) warns.push('La camera ardente risulta dopo il funerale.');
		if (fd && rd && rd > fd) warns.push('Il rosario risulta dopo il funerale.');
		if (m && cd && cd < m) warns.push('La camera ardente risulta prima della morte.');
		if (m && rd && rd < m) warns.push('Il rosario risulta prima della morte.');
		if ((cd || v('cam_orari').trim()) && !v('cam_luogo').trim()) warns.push('Camera ardente: manca il luogo.');
		if (v('cam_luogo').trim() && !cd) warns.push('Camera ardente: manca il giorno.');
		if ((rd || v('ros_ora')) && !v('ros_luogo').trim() && !(f('ros_stesso') || {}).checked) warns.push('Rosario: manca il luogo.');
		if (rd && !v('ros_ora')) warns.push('Rosario: manca l\'ora.');
		if ((f('ros_stesso') || {}).checked && !v('f_luogo').trim()) warns.push('Rosario "nello stesso luogo del funerale", ma il luogo del funerale è vuoto.');
		var ou = v('on_url').trim();
		if (ou && !/^https?:\/\/[^\s.]+\.[^\s]+$/i.test(ou)) warns.push('Il link del collegamento online non sembra un indirizzo valido (deve iniziare con https://).');
		if (/zoom\./i.test(ou) && !v('on_pass').trim() && !/pwd=/.test(ou)) warns.push('Zoom senza passcode: il link sarà sulla pagina pubblica e chiunque lo trovi può entrare. Meglio attivare passcode e sala d\'attesa.');
		if (/pwd=/.test(ou) && !v('on_pass').trim()) warns.push('Il link contiene il passcode: sulla pagina lo tolgo, ma allora scrivi il passcode nel suo campo, così la famiglia lo può dare a chi partecipa.');
		if (v('coniuge_tipo') && !v('coniuge').trim()) warns.push('Hai scelto coniugata o vedova, ma manca il cognome del marito.');
		if (v('dopo') && !v('dopo_luogo').trim()) warns.push('Hai scelto "' + f('dopo').selectedOptions[0].text.toLowerCase() + '" ma manca il luogo.');

		// giorno della settimana scritto a mano: "giovedì 17 dicembre" deve essere davvero giovedì
		var base = fd || m || oggi;
		['testo'].forEach(function (k) {
			var re = /(domenica|luned[iì]|marted[iì]|mercoled[iì]|gioved[iì]|venerd[iì]|sabato)\s+(\d{1,2})\s+(gennaio|febbraio|marzo|aprile|maggio|giugno|luglio|agosto|settembre|ottobre|novembre|dicembre)/gi, x;
			var s = v(k);
			while ((x = re.exec(s))) {
				var mese = MESI.indexOf(x[3].toLowerCase()), y = base.getFullYear();
				if (mese < base.getMonth() - 6) y++; else if (mese > base.getMonth() + 6) y--;
				var d = new Date(y, mese, +x[2]);
				var scritto = x[1].toLowerCase().replace(/i$/, 'ì');
				if (d.getMonth() !== mese) warns.push(LABEL[k] + ': il ' + x[2] + ' ' + x[3] + ' non esiste.');
				else if (GIORNI[d.getDay()] !== scritto) warns.push(LABEL[k] + ': ' + x[2] + ' ' + x[3] + ' ' + y + ' è ' + GIORNI[d.getDay()] + ', non ' + scritto + '.');
			}
		});
		return { fixes: fixes, warns: warns };
	}

	// --- riepilogo leggibile, per accorgersi degli errori che nessuna regola trova
	var over = {};
	function riepilogo() {
		var v = function (k) { return Object.prototype.hasOwnProperty.call(over, k) ? over[k] : (f(k) ? f(k).value : ''); };
		var r = [];
		var n = parseYmd(v('nascita')), m = parseYmd(v('morte')), fd = parseYmd(v('f_data'));
		r.push('<b>' + esc((v('cognome') + ' ' + v('nome')).trim()) + '</b>' + (v('coniuge_tipo') && v('coniuge') ? ' ' + esc((v('coniuge_tipo') === 'ved' ? 'ved.' : v('coniuge_tipo')) + ' ' + v('coniuge')) : '') + (n && m ? ', di anni ' + (m.getFullYear() - n.getFullYear() - ((m.getMonth() < n.getMonth() || (m.getMonth() === n.getMonth() && m.getDate() < n.getDate())) ? 1 : 0)) : ''));
		if (m) r.push('Mancato/a ' + fmt(m) + (v('luogo') ? ', ' + esc(v('luogo')) : ''));
		var cd = parseYmd(v('cam_data')), rd = parseYmd(v('ros_data'));
		if (v('cam_luogo') || cd) r.push('Camera ardente: ' + (cd ? fmt(cd) : '') + (v('cam_orari') ? ', ' + esc(v('cam_orari')) : '') + (v('cam_luogo') ? ', ' + esc(v('cam_luogo')) : ''));
		if (v('ros_luogo') || rd) r.push(((f('ros_tipo') && f('ros_tipo').selectedIndex >= 0) ? f('ros_tipo').options[f('ros_tipo').selectedIndex].text : 'Rosario') + ': ' + (rd ? fmt(rd) : '') + (v('ros_ora') ? ', ore ' + v('ros_ora') : '') + ', ' + ((f('ros_stesso') || {}).checked ? 'nello stesso luogo del funerale' : esc(v('ros_luogo'))));
		if (fd || v('f_luogo')) r.push('Funerale: ' + (fd ? fmt(fd) : '') + (v('f_ora') ? ', ore ' + v('f_ora') : '') + (v('f_luogo') ? ', ' + esc(v('f_luogo')) : ''));
		if (v('on_url') || v('on_id')) r.push('Online: ' + esc(v('on_url') ? v('on_url').replace(/^https?:\/\//, '').split('/')[0] : '') + (v('on_id') ? ' · ID ' + esc(v('on_id')) : '') + (v('on_pass') ? ' · passcode ' + esc(v('on_pass')) : ''));
		if (v('dopo')) r.push(f('dopo').selectedOptions[0].text + (v('dopo_luogo') ? ': ' + esc(v('dopo_luogo')) : ''));
		var ph = f('foto');
		r.push('Facebook: ' + ((f('social_ok') || {}).checked ? 'sì, con il consenso della famiglia' : 'no'));
		r.push(ph && ph.files && ph.files.length ? 'Con foto' : (isEdit ? '' : '<span class="w">Senza foto</span>'));
		return r.filter(Boolean).map(function (x) { return '<li>' + x + '</li>'; }).join('');
	}
	function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

	var css = document.createElement('style');
	css.textContent = '.mq-ck{position:fixed;inset:0;z-index:99999;background:oklch(20% 0.02 290 / .55);display:flex;align-items:flex-end;justify-content:center}' +
		'.mq-ck .p{background:oklch(99% 0.003 290);width:100%;max-width:560px;max-height:92vh;overflow:auto;border-radius:18px 18px 0 0;padding:20px 18px 18px;box-shadow:0 -10px 40px oklch(20% 0.05 290 / .3);font-size:17px;line-height:1.4;color:oklch(25% 0.02 290)}' +
		'@media(min-width:700px){.mq-ck{align-items:center}.mq-ck .p{border-radius:18px}}' +
		'.mq-ck h3{margin:0 0 10px;font-size:20px}' +
		'.mq-ck h4{margin:16px 0 6px;font-size:15px;text-transform:uppercase;letter-spacing:.06em;color:oklch(45% 0.05 290)}' +
		'.mq-ck ul{margin:0!important;padding:0!important;list-style:none!important}.mq-ck li{list-style:none!important;margin-left:0!important;padding-left:0}.mq-ck li::before,.mq-ck li::marker{content:none!important}' +
		'.mq-ck .sum li{padding:4px 0!important;border-bottom:1px solid oklch(92% 0.01 290)}' +
		'.mq-ck .w{color:oklch(50% 0.15 50);font-weight:600}' +
		'.mq-ck .warn li{background:oklch(96% 0.04 80);border-radius:10px;padding:9px 12px!important;margin:6px 0!important}' +
		'.mq-ck .fix li{margin:6px 0}' +
		'.mq-ck .fix label{display:flex;gap:10px;align-items:flex-start;background:oklch(96% 0.02 150);border-radius:10px;padding:9px 12px;cursor:pointer;font-weight:400;margin:0;color:inherit}' +
		'.mq-ck .fix input{width:22px;height:22px;flex:none;margin-top:2px}' +
		'.mq-ck .fix small{display:block;color:oklch(45% 0.02 290);font-size:13px}' +
		'.mq-ck del{color:oklch(50% 0.12 25)}.mq-ck ins{text-decoration:none;color:oklch(40% 0.12 150);font-weight:600}' +
		'.mq-ck .b{display:flex;gap:10px;margin-top:18px;position:sticky;bottom:-18px;background:inherit;padding:10px 0 4px}' +
		'.mq-ck .b button{flex:1;margin:0!important;font-size:17px!important;appearance:none;border:0!important;border-radius:12px!important;padding:14px 10px!important;font-weight:700!important;cursor:pointer;background:var(--qa,oklch(40% 0.1 290))!important;color:oklch(99% 0 0)!important;width:auto!important}' +
		'.mq-ck .b .sec{background:oklch(92% 0.01 290)!important;color:oklch(25% 0.02 290)!important}';
	document.head.appendChild(css);

	// differenze evidenziate parola per parola
	function diff(a, b) {
		var A = a.split(/(\s+)/), B = b.split(/(\s+)/);
		if (A.length !== B.length) return '<del>' + esc(a) + '</del><br><ins>' + esc(b) + '</ins>';
		return A.map(function (w, i) { return w === B[i] ? esc(w) : '<del>' + esc(w) + '</del> <ins>' + esc(B[i]) + '</ins>'; }).join('');
	}

	var ok = false;
	form.addEventListener('submit', function (e) {
		if (ok) return;
		if (!form.checkValidity()) return;
		var r = check();
		if (isEdit && !r.fixes.length && !r.warns.length) return;
		e.preventDefault();
		var box = document.createElement('div'); box.className = 'mq-ck';
		var h = '<div class="p" role="dialog" aria-modal="true"><h3>' + (r.fixes.length || r.warns.length ? 'Controlla prima di ' + (isEdit ? 'salvare' : 'pubblicare') : 'Tutto a posto?') + '</h3>';
		if (r.warns.length) h += '<h4>Da verificare</h4><ul class="warn">' + r.warns.map(function (w) { return '<li>' + esc(w) + '</li>'; }).join('') + '</ul>';
		if (r.fixes.length) h += '<h4>Correzioni proposte</h4><ul class="fix">' + r.fixes.map(function (x, i) {
			return '<li><label><input type="checkbox" data-i="' + i + '" checked><span><small>' + LABEL[x.n] + '</small>' + diff(x.from, x.to) + '</span></label></li>';
		}).join('') + '</ul>';
		h += '<h4>Si ' + (isEdit ? 'salva' : 'pubblica') + ' così</h4><ul class="sum">' + riepilogo() + '</ul>';
		h += '<div class="b"><button type="button" class="sec" data-a="back">Modifica</button><button type="button" data-a="go">' + (isEdit ? 'Salva' : 'Pubblica') + '</button></div></div>';
		box.innerHTML = h;
		(form.closest('.memoria-q') || document.body).appendChild(box);
		var sum = box.querySelector('.sum');
		var upd = function () {
			over = {};
			box.querySelectorAll('.fix input').forEach(function (c) { if (c.checked) { var x = r.fixes[+c.getAttribute('data-i')]; over[x.n] = x.to; } });
			sum.innerHTML = riepilogo();
		};
		box.querySelectorAll('.fix input').forEach(function (c) { c.addEventListener('change', upd); });
		upd();
		box.querySelector('[data-a="back"]').addEventListener('click', function () { box.remove(); });
		box.addEventListener('click', function (ev) { if (ev.target === box) box.remove(); });
		box.querySelector('[data-a="go"]').addEventListener('click', function () {
			box.querySelectorAll('.fix input:checked').forEach(function (c) { var x = r.fixes[+c.getAttribute('data-i')]; f(x.n).value = x.to; });
			ok = true; box.remove();
			if (form.requestSubmit) form.requestSubmit(); else form.submit();
		});
	});
	// il correttore del telefono aiuta sui testi
	['testo', 'cam_luogo', 'ros_luogo', 'f_luogo', 'dopo_luogo', 'luogo', 'nome', 'cognome'].forEach(function (n) { var e = f(n); if (e) { e.setAttribute('spellcheck', 'true'); e.setAttribute('lang', 'it'); } });
})();
