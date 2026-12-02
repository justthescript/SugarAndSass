document.addEventListener('DOMContentLoaded', function () {
	/* Mobile navigation */
	var b = document.querySelector('.mobile-toggle'), n = document.querySelector('#primary-nav');
	if (b && n) {
		var set = function (open) { b.setAttribute('aria-expanded', String(open)); n.classList.toggle('is-open', open); };
		b.addEventListener('click', function () { set(b.getAttribute('aria-expanded') !== 'true'); });
		n.addEventListener('click', function (e) { if (e.target.closest('a')) set(false); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && b.getAttribute('aria-expanded') === 'true') { set(false); b.focus(); } });
	}

	/* Open now / closed badge, computed in the bakery's time zone so cached pages stay accurate */
	var cfg = window.sasHours; if (!cfg || !cfg.days) return;
	var keys = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
	var parts;
	try {
		parts = new Intl.DateTimeFormat('en-US', { timeZone: cfg.tz || 'America/Chicago', weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date());
	} catch (err) { return; }
	var get = function (t) { var p = parts.find(function (x) { return x.type === t; }); return p ? p.value : ''; };
	var dayIdx = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(get('weekday'));
	if (dayIdx < 0) return;
	var now = get('hour').replace('24', '00') + ':' + get('minute');
	var label = function (hhmm) { var h = +hhmm.slice(0, 2), m = hhmm.slice(3); return ((h % 12) || 12) + (m === '00' ? '' : ':' + m) + (h < 12 ? ' AM' : ' PM'); };
	var today = cfg.days[keys[dayIdx]];
	var status, cls;

	if (today && now >= today[0] && now < today[1]) { status = 'Open now · until ' + label(today[1]); cls = 'is-open'; }
	else if (today && now < today[0]) { status = 'Closed · opens ' + label(today[0]); cls = 'is-closed'; }
	else {
		status = 'Closed'; cls = 'is-closed';
		for (var i = 1; i <= 7; i++) {
			var k = keys[(dayIdx + i) % 7], h = cfg.days[k];
			if (h) { status = 'Closed · opens ' + (i === 1 ? 'tomorrow ' : ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][(dayIdx + i) % 7] + ' ') + label(h[0]); break; }
		}
	}
	document.querySelectorAll('[data-open-status]').forEach(function (el) { el.textContent = status; el.classList.add(cls); el.hidden = false; });
	document.querySelectorAll('tr[data-day="' + keys[dayIdx] + '"]').forEach(function (tr) { tr.classList.add('is-today'); });
});
