document.addEventListener('DOMContentLoaded', function () {
	// Column chart tooltips (hover + keyboard focus). Values are also in each chart's table view.
	document.querySelectorAll('.sasi-plot').forEach(function (plot) {
		var tip = plot.querySelector('.sasi-tip'), svg = plot.querySelector('svg');
		if (!tip || !svg) return;
		function show(rect) {
			tip.textContent = '';
			var v = document.createElement('strong'); v.textContent = rect.getAttribute('data-tip-value');
			var l = document.createElement('span'); l.textContent = rect.getAttribute('data-tip-label');
			tip.appendChild(v); tip.appendChild(l);
			var pr = plot.getBoundingClientRect(), rr = rect.getBoundingClientRect();
			var x = rr.left - pr.left + rr.width / 2;
			x = Math.max(60, Math.min(pr.width - 60, x));
			tip.style.left = x + 'px'; tip.style.top = (rr.top - pr.top + 4) + 'px';
			tip.hidden = false;
		}
		function hide() { tip.hidden = true; }
		svg.querySelectorAll('.sasi-hit').forEach(function (r) {
			r.addEventListener('pointerenter', function () { show(r); });
			r.addEventListener('focus', function () { show(r); });
			r.addEventListener('pointerleave', hide);
			r.addEventListener('blur', hide);
		});
	});

	// Copy the Square snippet.
	document.querySelectorAll('[data-copy]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var el = document.querySelector(btn.getAttribute('data-copy')); if (!el) return;
			var done = function () { var m = btn.parentNode.querySelector('.sasi-copied'); if (m) { m.hidden = false; setTimeout(function () { m.hidden = true; }, 2000); } };
			if (navigator.clipboard) navigator.clipboard.writeText(el.value).then(done, function () { el.select(); document.execCommand('copy'); done(); });
			else { el.select(); document.execCommand('copy'); done(); }
		});
	});
});
