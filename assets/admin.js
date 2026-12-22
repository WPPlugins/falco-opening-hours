/* Falco plugin page: close / reopen the "Falco apps" box (remembered per user). */
(function () {
	'use strict';
	var cfg = window.falcoohAdmin;
	if (!cfg) { return; }
	function send(show) {
		var body = new FormData();
		body.append('action', cfg.hide);
		body.append('nonce', cfg.nonce);
		body.append('show', show ? '1' : '0');
		fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body }).catch(function () {});
	}
	document.addEventListener('click', function (e) {
		var box = document.getElementById('falcooh-apps');
		var again = document.getElementById('falcooh-apps-again');
		if (!box || !again) { return; }
		if (e.target.closest('[data-fk-hide]')) {
			box.hidden = true; again.hidden = false; send(false);
		} else if (e.target.closest('[data-fk-show]')) {
			box.hidden = false; again.hidden = true; send(true);
		}
	});
}());
