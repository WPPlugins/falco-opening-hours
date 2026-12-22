/*!
 * Falco Opening Hours engine 1.0.0 - opening hours with "open now", in the time zone of the business. Platform independent.
 * Use: <div data-falco-hours='{"week":{...},"special":[...],"tz":"Europe/Rome","style":"table"}'></div> + this file,
 *      or FalcoHours.render(el, config). Status updates every minute. ES5, no external requests.
 * Week: { "1": [[540,780],[900,1140]], ... "7": [] } minutes from midnight, 1 = Monday. End <= start = past midnight.
 * Special: [{ "from":"2026-08-10", "to":"2026-08-20", "closed":true, "slots":[], "note":"Holidays" }]
 */
(function (w, d) {
	'use strict';
	if (w.FalcoHours) { return; }
	var T = {
		open: 'Open now', closed: 'Closed', closesIn: 'Closes in %s min', until: 'until %s', opensToday: 'Opens today at %s',
		opensTomorrow: 'Opens tomorrow at %s', opensOn: 'Opens %1$s at %2$s', closedDay: 'Closed', allDay: 'Open 24 hours',
		today: 'Today', special: 'Special hours', closedUntil: 'Closed until %s'
	};
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function t(cfg, k) { return (cfg.texts && cfg.texts[k]) || T[k]; }
	function pad(n) { return (n < 10 ? '0' : '') + n; }

	/* "Now" in the time zone of the business: date (Y-M-D), weekday 1-7, minutes. */
	function nowIn(cfg) {
		var dt = new Date(), parts = null;
		if (cfg.tz && w.Intl && Intl.DateTimeFormat) {
			try {
				parts = {};
				new Intl.DateTimeFormat('en-US', { timeZone: cfg.tz, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
					.formatToParts(dt).forEach(function (p) { parts[p.type] = p.value; });
			} catch (e) { parts = null; }
		}
		var y, m, dd, mins;
		if (parts && parts.year) { y = +parts.year; m = +parts.month; dd = +parts.day; mins = (+parts.hour % 24) * 60 + (+parts.minute); }
		else {
			var off = typeof cfg.offset === 'number' ? cfg.offset : -dt.getTimezoneOffset();
			var u = new Date(dt.getTime() + off * 60000);
			y = u.getUTCFullYear(); m = u.getUTCMonth() + 1; dd = u.getUTCDate(); mins = u.getUTCHours() * 60 + u.getUTCMinutes();
		}
		return { date: y + '-' + pad(m) + '-' + pad(dd), mins: mins, base: Date.UTC(y, m - 1, dd) };
	}
	function dayInfo(base, add) {
		var u = new Date(base + add * 86400000), wd = u.getUTCDay();
		return { date: u.getUTCFullYear() + '-' + pad(u.getUTCMonth() + 1) + '-' + pad(u.getUTCDate()), wd: wd === 0 ? 7 : wd, ts: u.getTime() };
	}
	function specialFor(cfg, date) {
		var s = cfg.special || [];
		for (var i = 0; i < s.length; i++) { if (date >= s[i].from && date <= (s[i].to || s[i].from)) { return s[i]; } }
		return null;
	}
	function slotsFor(cfg, day) {
		var sp = specialFor(cfg, day.date);
		if (sp) { return { slots: sp.closed ? [] : (sp.slots || []), special: sp }; }
		return { slots: (cfg.week && cfg.week[day.wd]) || [], special: null };
	}
	/* Absolute intervals (minutes from today 00:00) from yesterday to 14 days ahead. */
	function intervals(cfg, now) {
		var out = [];
		for (var k = -1; k <= 14; k++) {
			var day = dayInfo(now.base, k), sl = slotsFor(cfg, day).slots;
			for (var i = 0; i < sl.length; i++) {
				var s = +sl[i][0], e = +sl[i][1];
				if (e <= s) { e += 1440; }
				out.push([k * 1440 + s, k * 1440 + e]);
			}
		}
		return out;
	}
	function fmtTime(cfg, mins) {
		mins = ((mins % 1440) + 1440) % 1440;
		var h = Math.floor(mins / 60), m = mins % 60;
		try { return new Date(Date.UTC(2000, 0, 1, h, m)).toLocaleTimeString(cfg.locale || undefined, { hour: '2-digit', minute: '2-digit', timeZone: 'UTC' }); } catch (e) { return pad(h) + ':' + pad(m); }
	}
	function dayName(cfg, ts) {
		try { return new Date(ts).toLocaleDateString(cfg.locale || undefined, { weekday: 'long', timeZone: 'UTC' }); } catch (e) { return ''; }
	}
	function dateName(cfg, ts) {
		try { return new Date(ts).toLocaleDateString(cfg.locale || undefined, { day: 'numeric', month: 'long', timeZone: 'UTC' }); } catch (e) { return ''; }
	}

	/* The status: { open: bool, soon: bool, text: "..." } */
	function status(cfg) {
		var now = nowIn(cfg), list = intervals(cfg, now), i, cur = now.mins;
		for (i = 0; i < list.length; i++) {
			if (cur >= list[i][0] && cur < list[i][1]) {
				var end = list[i][1];
				for (var j = 0; j < list.length; j++) { if (list[j][0] <= end && list[j][1] > end) { end = list[j][1]; } }
				var left = end - cur;
				if (left >= 1440 * 7) { return { open: true, soon: false, text: t(cfg, 'open') }; }
				if (left <= 60) { return { open: true, soon: true, text: t(cfg, 'closesIn').replace('%s', left) }; }
				return { open: true, soon: false, text: t(cfg, 'open') + ' · ' + t(cfg, 'until').replace('%s', fmtTime(cfg, end)) };
			}
		}
		var next = null;
		for (i = 0; i < list.length; i++) { if (list[i][0] > cur && (next === null || list[i][0] < next)) { next = list[i][0]; } }
		if (next === null) {
			var sp = specialFor(cfg, now.date);
			return { open: false, soon: false, text: sp && sp.to ? t(cfg, 'closedUntil').replace('%s', dateName(cfg, Date.parse(sp.to + 'T00:00:00Z'))) : t(cfg, 'closed') };
		}
		var dayIdx = Math.floor(next / 1440), at = fmtTime(cfg, next), txt;
		if (dayIdx === 0) { txt = t(cfg, 'opensToday').replace('%s', at); }
		else if (dayIdx === 1) { txt = t(cfg, 'opensTomorrow').replace('%s', at); }
		else {
			var info = dayInfo(now.base, dayIdx), when = dayIdx < 7 ? dayName(cfg, info.ts) : dateName(cfg, info.ts);
			txt = t(cfg, 'opensOn').replace('%1$s', when).replace('%2$s', at);
		}
		return { open: false, soon: false, text: t(cfg, 'closed') + ' · ' + txt };
	}
	function isOpen(cfg) { return status(cfg).open; }

	function slotsText(cfg, sl) {
		if (!sl.length) { return esc(t(cfg, 'closedDay')); }
		if (sl.length === 1 && +sl[0][0] === 0 && (+sl[0][1] === 1440 || +sl[0][1] === 0)) { return esc(t(cfg, 'allDay')); }
		return sl.map(function (s) { return esc(fmtTime(cfg, +s[0]) + '–' + fmtTime(cfg, +s[1])); }).join('<span class="fhr-sep">, </span>');
	}

	function draw(el, cfg) {
		var now = nowIn(cfg), st = status(cfg), style = cfg.style || 'table', h = '';
		var badge = '<span class="fhr-st ' + (st.open ? (st.soon ? 'is-soon' : 'is-open') : 'is-closed') + '"><i aria-hidden="true"></i>' + esc(st.text) + '</span>';
		if (style === 'status') { el.innerHTML = badge; return; }
		if (cfg.title) { h += '<h3 class="fhr-title">' + esc(cfg.title) + '</h3>'; }
		h += '<p class="fhr-now" aria-live="polite">' + badge + '</p>';
		if (style === 'line') {
			var today = slotsFor(cfg, dayInfo(now.base, 0));
			h += '<p class="fhr-line"><b>' + esc(t(cfg, 'today')) + ':</b> ' + slotsText(cfg, today.slots) + (today.special && today.special.note ? ' <em>(' + esc(today.special.note) + ')</em>' : '') + '</p>';
		} else {
			/* The next 7 days starting from Monday of this week (or from today if cfg.fromToday). */
			var todayWd = dayInfo(now.base, 0).wd, start = cfg.fromToday ? 0 : 1 - todayWd;
			h += '<table class="fhr-table"><tbody>';
			for (var k = start; k < start + 7; k++) {
				var info = dayInfo(now.base, k), s = slotsFor(cfg, info), isToday = k === 0;
				h += '<tr' + (isToday ? ' class="is-today" aria-current="date"' : '') + '><th scope="row">' + esc(dayName(cfg, info.ts)) + (isToday ? ' <small>' + esc(t(cfg, 'today')) + '</small>' : '') + '</th><td>' + slotsText(cfg, s.slots) + (s.special ? '<small class="fhr-sp">' + esc(s.special.note || t(cfg, 'special')) + '</small>' : '') + '</td></tr>';
			}
			h += '</tbody></table>';
		}
		el.innerHTML = h;
	}

	function render(el, cfg) {
		if (!el || !cfg) { return; }
		el.className = (el.className || '').replace(/\s*fhr(-\S+)?/g, '') + ' fhr fhr-' + (cfg.style || 'table');
		if (cfg.color) { el.style.setProperty('--fhr', cfg.color); }
		draw(el, cfg);
		if (!el.__fhrTimer) { el.__fhrTimer = setInterval(function () { if (d.body.contains(el)) { draw(el, cfg); } else { clearInterval(el.__fhrTimer); } }, 60000); }
	}

	/* Bar on the site during special closures (if the site asks for it). */
	function bar(cfg) {
		var now = nowIn(cfg), sp = specialFor(cfg, now.date);
		if (!sp || !sp.closed || !cfg.bar) { return; }
		try { if (w.sessionStorage.getItem('fhr_bar_' + sp.from)) { return; } } catch (e) {}
		var b = d.createElement('div');
		b.className = 'fhr-bar'; b.setAttribute('role', 'region'); b.setAttribute('aria-label', t(cfg, 'special'));
		var txt = sp.note || (sp.to ? t(cfg, 'closedUntil').replace('%s', dateName(cfg, Date.parse(sp.to + 'T00:00:00Z'))) : t(cfg, 'closed'));
		b.innerHTML = '<span>' + esc(txt) + '</span><button type="button" aria-label="×">×</button>';
		b.querySelector('button').addEventListener('click', function () { b.parentNode.removeChild(b); try { w.sessionStorage.setItem('fhr_bar_' + sp.from, '1'); } catch (e) {} });
		d.body.insertBefore(b, d.body.firstChild);
	}

	function init() {
		var list = d.querySelectorAll('[data-falco-hours]:not([data-fhr-done])');
		for (var i = 0; i < list.length; i++) {
			list[i].setAttribute('data-fhr-done', '1');
			try { render(list[i], JSON.parse(list[i].getAttribute('data-falco-hours'))); } catch (e) {}
		}
		if (w.falcoHoursBar && !w.__fhrBar) { w.__fhrBar = 1; bar(w.falcoHoursBar); }
	}
	w.FalcoHours = { render: render, status: status, isOpen: isOpen, init: init, version: '1.0.0' };
	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', init); } else { init(); }
}(window, document));
