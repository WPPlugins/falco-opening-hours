/* Falco Opening Hours: week and special days editor, live preview with the same engine as the site. */
(function () {
	'use strict';
	var A = window.falcoohAdmin, json = document.getElementById('foh-json');
	if (!A || !window.FalcoHours) { return; }
	/* Guide "done" screen: only the live status. */
	var done = document.querySelector('.foh-done-prev');
	if (done && !json) { window.FalcoHours.init(); return; }
	if (!json) { return; }
	var loc = JSON.parse(json.value), T = A.texts;
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function hm(m) { m = ((+m % 1440) + 1440) % 1440; return ('0' + Math.floor(m / 60)).slice(-2) + ':' + ('0' + (m % 60)).slice(-2); }
	function mins(v) { var p = String(v || '').split(':'); return (+p[0] || 0) * 60 + (+p[1] || 0); }
	function is24(sl) { return sl.length === 1 && +sl[0][0] === 0 && (+sl[0][1] === 1440 || +sl[0][1] === 0); }

	function slotsHtml(prefix, sl) {
		return sl.map(function (s, i) {
			return '<span class="foh-slot"><label class="screen-reader-text">' + esc(T.from) + '</label><input type="time" data-' + prefix + '="' + i + '" data-end="0" value="' + hm(s[0]) + '"> – <label class="screen-reader-text">' + esc(T.to) + '</label><input type="time" data-' + prefix + '="' + i + '" data-end="1" value="' + hm(s[1]) + '"><button type="button" class="button-link foh-x" data-del-' + prefix + '="' + i + '" aria-label="' + esc(T.remove) + '">✕</button></span>';
		}).join('');
	}
	function drawWeek() {
		var h = '';
		for (var d = 1; d <= 7; d++) {
			var sl = loc.week[d] || [], open = sl.length > 0, full = is24(sl);
			h += '<div class="foh-day' + (open ? '' : ' is-closed') + '" data-day="' + d + '"><b class="foh-dn">' + esc(A.days[d]) + '</b>' +
				'<label class="foh-tg"><input type="checkbox" data-open' + (open ? ' checked' : '') + '> ' + esc(open ? T.open : T.closed) + '</label>' +
				(open ? '<label class="foh-tg"><input type="checkbox" data-full' + (full ? ' checked' : '') + '> ' + esc(T.allDay) + '</label>' : '') +
				'<div class="foh-slots">' + (open && !full ? slotsHtml('s', sl) + (sl.length < 4 ? '<button type="button" class="button button-small" data-add>' + esc(T.addSlot) + '</button>' : '') : '') + '</div></div>';
		}
		h += '<p><button type="button" class="button" id="foh-copy">' + esc(T.copy) + '</button></p>';
		document.getElementById('foh-week').innerHTML = h;
	}
	function drawSpecial() {
		var h = '';
		if (!loc.special.length) { h += '<p class="fk-sub">' + esc(T.noDays) + '</p>'; }
		loc.special.forEach(function (sp, i) {
			h += '<div class="foh-sp" data-sp="' + i + '"><div class="fk-row"><label>' + esc(T.from) + ' <input type="date" data-k="from" value="' + esc(sp.from) + '"></label><label>' + esc(T.to) + ' <input type="date" data-k="to" value="' + esc(sp.to) + '"></label>' +
				'<label class="foh-tg"><input type="checkbox" data-k="closed"' + (sp.closed ? ' checked' : '') + '> ' + esc(T.dayOff) + '</label><button type="button" class="button-link foh-x" data-del-sp aria-label="' + esc(T.remove) + '">✕</button></div>' +
				(sp.closed ? '' : '<div class="foh-slots">' + slotsHtml('p', sp.slots.length ? sp.slots : [[540, 1140]]) + '</div>') +
				'<label class="foh-note">' + esc(T.note) + '<input type="text" data-k="note" value="' + esc(sp.note) + '"></label></div>';
		});
		h += '<p class="fk-row"><button type="button" class="button" id="foh-addsp">' + esc(T.addDay) + '</button>' + (A.holidays.length ? '<button type="button" class="button" id="foh-hol">' + esc(T.holidays) + '</button>' : '') + '</p>';
		document.getElementById('foh-special').innerHTML = h;
	}
	function preview() {
		json.value = JSON.stringify(loc);
		var base = JSON.parse(JSON.stringify(A.base));
		base.week = loc.week; base.special = loc.special;
		['table', 'line', 'status'].forEach(function (st) {
			var el = document.getElementById('foh-prev-' + st), c = JSON.parse(JSON.stringify(base));
			c.style = st; el.innerHTML = ''; window.FalcoHours.render(el, c);
		});
	}
	function all() { drawWeek(); drawSpecial(); preview(); }

	document.getElementById('foh-week').addEventListener('change', function (e) {
		var day = e.target.closest('.foh-day'); if (!day) { return; }
		var d = +day.getAttribute('data-day');
		if (e.target.hasAttribute('data-open')) { loc.week[d] = e.target.checked ? [[540, 1140]] : []; all(); return; }
		if (e.target.hasAttribute('data-full')) { loc.week[d] = e.target.checked ? [[0, 1440]] : [[540, 1140]]; all(); return; }
		if (e.target.hasAttribute('data-s')) { loc.week[d][+e.target.getAttribute('data-s')][+e.target.getAttribute('data-end')] = mins(e.target.value); preview(); }
	});
	document.getElementById('foh-week').addEventListener('click', function (e) {
		var day = e.target.closest('.foh-day');
		if (e.target.id === 'foh-copy') { for (var k = 2; k <= 5; k++) { loc.week[k] = JSON.parse(JSON.stringify(loc.week[1] || [])); } all(); return; }
		if (!day) { return; }
		var d = +day.getAttribute('data-day');
		if (e.target.hasAttribute('data-add')) { var sl = loc.week[d], last = sl.length ? sl[sl.length - 1][1] : 540; sl.push([Math.min(last + 60, 1380), Math.min(last + 240, 1440)]); all(); }
		if (e.target.hasAttribute('data-del-s')) { loc.week[d].splice(+e.target.getAttribute('data-del-s'), 1); all(); }
	});
	var spBox = document.getElementById('foh-special');
	spBox.addEventListener('change', function (e) {
		var row = e.target.closest('.foh-sp'); if (!row) { return; }
		var sp = loc.special[+row.getAttribute('data-sp')], k = e.target.getAttribute('data-k');
		if (k === 'closed') { sp.closed = e.target.checked ? 1 : 0; if (!sp.closed && !sp.slots.length) { sp.slots = [[540, 1140]]; } all(); return; }
		if (k) { sp[k] = e.target.value; if (k === 'from' && (!sp.to || sp.to < sp.from)) { sp.to = sp.from; all(); return; } preview(); return; }
		if (e.target.hasAttribute('data-p')) { if (!sp.slots.length) { sp.slots = [[540, 1140]]; } sp.slots[+e.target.getAttribute('data-p')][+e.target.getAttribute('data-end')] = mins(e.target.value); preview(); }
	});
	spBox.addEventListener('input', function (e) { if (e.target.getAttribute('data-k') === 'note') { loc.special[+e.target.closest('.foh-sp').getAttribute('data-sp')].note = e.target.value; preview(); } });
	spBox.addEventListener('click', function (e) {
		if (e.target.id === 'foh-addsp') { var n = new Date(), t = n.getFullYear() + '-' + ('0' + (n.getMonth() + 1)).slice(-2) + '-' + ('0' + n.getDate()).slice(-2); loc.special.push({ from: t, to: t, closed: 1, slots: [], note: '' }); all(); return; }
		if (e.target.id === 'foh-hol') {
			A.holidays.forEach(function (h) { if (!loc.special.some(function (s) { return s.from === h[0]; })) { loc.special.push({ from: h[0], to: h[0], closed: 1, slots: [], note: h[1] }); } });
			loc.special.sort(function (a, b) { return a.from < b.from ? -1 : 1; }); all(); return;
		}
		if (e.target.hasAttribute('data-del-sp')) { loc.special.splice(+e.target.closest('.foh-sp').getAttribute('data-sp'), 1); all(); }
		if (e.target.hasAttribute('data-del-p')) { var sp = loc.special[+e.target.closest('.foh-sp').getAttribute('data-sp')]; sp.slots.splice(+e.target.getAttribute('data-del-p'), 1); if (!sp.slots.length) { sp.closed = 1; } all(); }
	});
	document.querySelectorAll('[data-foh]').forEach(function (inp) {
		inp.addEventListener('input', function () { loc[inp.getAttribute('data-foh')] = inp.type === 'checkbox' ? (inp.checked ? 1 : 0) : inp.value; json.value = JSON.stringify(loc); });
		inp.addEventListener('change', function () { inp.dispatchEvent(new Event('input')); });
	});
	all();
}());
