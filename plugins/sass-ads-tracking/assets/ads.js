/* Sugar & Sass Ads & Tracking: consent banner, Google / Meta tag loader and conversion events.
   Config comes from window.sasAds (printed by the plugin). Nothing loads without consent (or, in "notice" mode, after an opt-out). */
(function () {
	var c = window.sasAds;
	if (!c || navigator.webdriver) return;

	var KEY = 'sas_ads_consent', MAX_AGE = 395 * 864e5;
	// Keep in sync with SAS_Ads_Tracking::actions(). [GA4 / GTM event, Meta event, Meta standard event?]
	var EVENTS = {
		pickup: ['begin_checkout', 'InitiateCheckout', true],
		delivery: ['order_doordash', 'OrderDoorDash', false],
		call: ['contact_call', 'Contact', true],
		directions: ['get_directions', 'FindLocation', true],
		lead: ['generate_lead', 'Lead', true]
	};
	var useGtag = !!(c.ga4 || c.gads), loaded = false, banner = null;

	window.dataLayer = window.dataLayer || [];
	function gtag() { window.dataLayer.push(arguments); }
	if (!window.gtag) window.gtag = gtag;
	var DENIED = { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' };
	var GRANTED = { ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted', analytics_storage: 'granted' };
	gtag('consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied', wait_for_update: 500 });

	/* ---------------------------------------------------------- consent */

	function stored() {
		try {
			var v = JSON.parse(localStorage.getItem(KEY) || 'null');
			if (v && v.v === c.cv && Date.now() - v.t < MAX_AGE && (v.c === 'granted' || v.c === 'denied')) return v.c;
		} catch (e) {}
		return '';
	}
	function save(choice) { try { localStorage.setItem(KEY, JSON.stringify({ c: choice, v: c.cv, t: Date.now() })); } catch (e) {} }
	var gpc = navigator.globalPrivacyControl === true;

	/** '' = not decided yet (show banner). */
	function current() {
		var s = stored();
		if (s) return s;
		if (gpc) return 'denied';
		return c.mode === 'notice' ? 'granted' : '';
	}

	/* ---------------------------------------------------------- tags */

	function script(src) { var s = document.createElement('script'); s.async = true; s.src = src; (document.head || document.documentElement).appendChild(s); }

	function load() {
		if (loaded) return;
		loaded = true;
		gtag('consent', 'update', GRANTED);
		if (c.gtm) {
			window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
			script('https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(c.gtm));
		}
		if (useGtag) {
			script('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(c.ga4 || c.gads));
			gtag('js', new Date());
			if (c.ga4) gtag('config', c.ga4);
			if (c.gads) gtag('config', c.gads);
		}
		if (c.pixel) {
			/* Meta Pixel base code */
			!function (f, b, e, v, n, t, s) { if (f.fbq) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); }; if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = []; t = b.createElement(e); t.async = !0; t.src = v; s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s); }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
			window.fbq('consent', 'grant');
			window.fbq('init', c.pixel);
			window.fbq('track', 'PageView');
		}
		checkLead();
	}

	function revoke() {
		gtag('consent', 'update', DENIED);
		if (window.fbq) window.fbq('consent', 'revoke');
	}

	/* ---------------------------------------------------------- events */

	function fire(key, link) {
		if (!loaded) return;
		var e = EVENTS[key], p = { sas_action: key };
		if (link) { p.link_text = (link.textContent || '').trim().slice(0, 100); p.link_url = link.href || ''; }
		var dl = { event: e[0] }; for (var k in p) dl[k] = p[k];
		window.dataLayer.push(dl); // Tag Manager: Custom Event trigger with this name
		if (useGtag) {
			gtag('event', e[0], p);
			var label = c.labels && c.labels[key];
			if (c.gads && label) gtag('event', 'conversion', { send_to: c.gads + '/' + label });
		}
		if (c.pixel && window.fbq) window.fbq(e[2] ? 'track' : 'trackCustom', e[1]);
	}

	function hostMatch(host, list) {
		host = host.replace(/^www\./, '');
		for (var i = 0; i < (list || []).length; i++) { var h = list[i]; if (h && (host === h || host.slice(-(h.length + 1)) === '.' + h)) return true; }
		return false;
	}

	document.addEventListener('click', function (ev) {
		var t = ev.target && ev.target.closest ? ev.target : null;
		if (!t) return;
		if (t.closest('[data-sas-ads-choices],a[href="#ad-choices"]')) { ev.preventDefault(); showBanner(true); return; }
		var a = t.closest('a[href]');
		if (!a) return;
		var href = a.getAttribute('href') || '';
		if (/^tel:/i.test(href)) return fire('call', a);
		var url; try { url = new URL(a.href, location.href); } catch (err) { return; }
		if (/(^|\.)google\.[a-z.]+$/i.test(url.hostname) && /\/maps/.test(url.pathname) || url.hostname === 'maps.app.goo.gl') return fire('directions', a);
		if (hostMatch(url.hostname, c.pickup)) return fire('pickup', a);
		if (hostMatch(url.hostname, c.delivery)) return fire('delivery', a);
	}, true);

	/** The Large Orders form redirects to /large-orders/?inquiry=received after a successful send. Count it once. */
	function checkLead() {
		var q; try { q = new URLSearchParams(location.search); } catch (e) { return; }
		if (q.get('inquiry') !== 'received' || location.pathname.replace(/\/?$/, '/') !== (c.leadPath || '/large-orders/')) return;
		try { if (sessionStorage.getItem('sas_ads_lead') === location.href) return; sessionStorage.setItem('sas_ads_lead', location.href); } catch (e) {}
		fire('lead');
	}

	/* ---------------------------------------------------------- banner */

	function decide(choice) {
		save(choice);
		if (choice === 'granted') load(); else if (loaded) revoke();
		hideBanner();
	}
	function hideBanner() { if (banner) { banner.remove(); banner = null; } }

	function showBanner(fromLink) {
		if (banner) return;
		var ask = c.mode !== 'notice';
		var now = current();
		banner = document.createElement('div');
		banner.className = 'sas-ads-banner';
		banner.setAttribute('role', 'dialog');
		banner.setAttribute('aria-live', 'polite');
		banner.setAttribute('aria-label', 'Cookie choices');
		var who = c.names || 'Google and Meta';
		var text = ask
			? 'We\u2019d like to use cookies from ' + who + ' to see how our ads are doing and show you relevant ads. Is that okay?'
			: 'We use cookies from ' + who + ' to see how our ads are doing and show you relevant ads. You can opt out.';
		if (fromLink && now) text += ' Right now they\u2019re <strong>' + (now === 'granted' ? 'on' : 'off') + '</strong>.';
		if (gpc && !stored()) text += ' Your browser\u2019s privacy signal is on, so they\u2019re off unless you allow them.';
		banner.innerHTML = '<p></p><div class="sas-ads-actions">'
			+ '<button type="button" class="sas-ads-no"></button><button type="button" class="sas-ads-yes"></button></div>';
		var p = banner.querySelector('p');
		p.innerHTML = text;
		if (c.privacy) {
			var a = document.createElement('a'); a.href = c.privacy; a.textContent = 'Privacy Policy';
			p.appendChild(document.createTextNode(' ')); p.appendChild(a);
		}
		var yes = banner.querySelector('.sas-ads-yes'), no = banner.querySelector('.sas-ads-no');
		yes.textContent = ask ? 'Accept' : 'OK';
		no.textContent = ask ? 'Decline' : 'Opt out';
		yes.onclick = function () { decide('granted'); };
		no.onclick = function () { decide('denied'); };
		if (fromLink) {
			var x = document.createElement('button'); x.type = 'button'; x.className = 'sas-ads-close'; x.setAttribute('aria-label', 'Close'); x.textContent = '\u00d7';
			x.onclick = hideBanner; banner.appendChild(x);
		}
		document.body.appendChild(banner);
		if (fromLink) yes.focus();
	}

	/* ---------------------------------------------------------- start */

	var choice = current();
	if (choice === 'granted') load();
	function ready() {
		// Banner until they choose (ask) or acknowledge (notice). Browsers sending Global Privacy Control already said no:
		// don't nag them; they can still use the "Cookie choices" link.
		if (!stored() && !gpc) showBanner(false);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready); else ready();
})();
