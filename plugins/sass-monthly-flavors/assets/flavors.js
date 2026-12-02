document.addEventListener('click', function (e) {
	var a = e.target.closest('[data-sf-lightbox]');
	if (!a || typeof HTMLDialogElement === 'undefined') return;
	e.preventDefault();
	var d = document.createElement('dialog'), img = a.querySelector('img');
	d.className = 'sf-lightbox';
	d.innerHTML = '<button type="button" class="sf-close" aria-label="Close">×</button>';
	var big = document.createElement('img'); big.src = a.href; big.alt = img ? img.alt : '';
	d.appendChild(big);
	document.body.appendChild(d);
	d.addEventListener('close', function () { d.remove(); a.focus(); });
	d.addEventListener('click', function (ev) { if (ev.target === d || ev.target.classList.contains('sf-close')) d.close(); });
	d.showModal();
});
