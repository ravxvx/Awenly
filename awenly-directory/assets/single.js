/* Awenly Directory: single listing — click tracking, copy link, gallery lightbox. */
(function () {
	if (!window.AWD) { return; }
	function track(what) {
		var fd = new FormData();
		fd.append('action', 'awd_track'); fd.append('id', AWD.id); fd.append('what', what);
		if (navigator.sendBeacon) { navigator.sendBeacon(AWD.ajax, fd); }
		else { fetch(AWD.ajax, { method: 'POST', body: fd, keepalive: true }); }
	}
	// View counter (works with page cache): one view per visitor per day.
	try {
		var key = 'awd_seen_' + AWD.id, now = Date.now(), last = 0;
		try { last = parseInt(localStorage.getItem(key) || '0', 10); } catch (x) {}
		var fdv = new FormData();
		fdv.append('action', 'awd_view'); fdv.append('id', AWD.id);
		if (now - last < 86400000) { fdv.append('seen', '1'); }
		fetch(AWD.ajax, { method: 'POST', body: fdv, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			if (!j || !j.success) { return; }
			try { if (now - last >= 86400000) { localStorage.setItem(key, String(now)); } } catch (x) {}
			var n = j.data.views, f = n.toLocaleString();
			if (n >= 10) {
				document.querySelectorAll('[data-awd-views]').forEach(function (el) { var s = el.querySelector('span') || el; s.textContent = (AWD.viewsLabel || '%s views').replace('%s', f); el.hidden = false; });
				document.querySelectorAll('[data-awd-views-teaser]').forEach(function (el) { el.textContent = (AWD.viewsTeaser || '').replace('%s', f); el.hidden = false; });
			}
		}).catch(function () {});
	} catch (e) {}
	document.addEventListener('click', function (e) {
		var t = e.target.closest && e.target.closest('[data-awd-track]');
		if (t) { track(t.getAttribute('data-awd-track')); }
		var c = e.target.closest && e.target.closest('[data-awd-copy]');
		if (c) {
			var url = c.getAttribute('data-awd-copy');
			(navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(function () {
				c.classList.add('is-done'); c.setAttribute('title', AWD.copied);
				setTimeout(function () { c.classList.remove('is-done'); }, 1800);
			}).catch(function () { window.prompt('', url); });
		}
		var g = e.target.closest && e.target.closest('[data-awd-lightbox]');
		if (g) {
			e.preventDefault();
			var box = document.createElement('div');
			box.className = 'awd-lightbox';
			box.innerHTML = '<img alt="">';
			box.querySelector('img').src = g.getAttribute('href');
			box.addEventListener('click', function () { box.remove(); });
			document.addEventListener('keydown', function esc(ev) { if (ev.key === 'Escape') { box.remove(); document.removeEventListener('keydown', esc); } });
			document.body.appendChild(box);
		}
	});
})();
