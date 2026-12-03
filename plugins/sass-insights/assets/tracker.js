/* Sugar & Sass Insights - website tracker. No cookies; a per-tab session id lives in sessionStorage only. */
(function () {
	var c = window.sasInsights;
	if (!c || !c.url || navigator.webdriver) return;
	if (c.dnt && (navigator.doNotTrack === '1' || window.doNotTrack === '1' || navigator.globalPrivacyControl)) return;

	var sid = '';
	try { sid = sessionStorage.getItem('sas_sid') || ''; if (!sid) { sid = Math.random().toString(36).slice(2, 12); sessionStorage.setItem('sas_sid', sid); } } catch (e) {}

	function send(type, extra) {
		var d = { t: type, s: 'web', p: location.pathname, sid: sid, w: window.innerWidth || 0 };
		for (var k in extra) if (Object.prototype.hasOwnProperty.call(extra, k)) d[k] = extra[k];
		var body = JSON.stringify(d);
		try { if (navigator.sendBeacon && navigator.sendBeacon(c.url, new Blob([body], { type: 'text/plain' }))) return; } catch (e) {}
		try { fetch(c.url, { method: 'POST', body: body, keepalive: true, credentials: 'omit', headers: { 'Content-Type': 'text/plain' } }); } catch (e) {}
	}

	var q = new URLSearchParams(location.search);
	send('pageview', {
		r: document.referrer || '',
		u: { source: q.get('utm_source') || '', medium: q.get('utm_medium') || '', campaign: q.get('utm_campaign') || '' }
	});

	function hostMatch(host, list) {
		host = host.replace(/^www\./, '');
		for (var i = 0; i < (list || []).length; i++) { var h = list[i]; if (h && (host === h || host.slice(-(h.length + 1)) === '.' + h)) return true; }
		return false;
	}

	document.addEventListener('click', function (e) {
		var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
		if (!a) return;
		var href = a.getAttribute('href') || '', label = (a.textContent || '').trim().slice(0, 100);
		if (/^tel:/i.test(href)) return send('click_call', { l: label });
		var url; try { url = new URL(a.href, location.href); } catch (err) { return; }
		if (/(^|\.)google\.[a-z.]+$/i.test(url.hostname) && /\/maps/.test(url.pathname)) return send('click_directions', { l: label });
		if (hostMatch(url.hostname, c.pickup)) return send('click_pickup', { l: label });
		if (hostMatch(url.hostname, c.delivery)) return send('click_delivery', { l: label });
	}, true);
})();
