document.addEventListener('click', function (e) {
	var b = e.target.closest('.rch-copy');
	if (!b) return;
	var done = function () {
		var t = b.textContent; b.textContent = b.dataset.done || 'Copied!';
		setTimeout(function () { b.textContent = t; }, 1500);
	};
	if (navigator.clipboard) { navigator.clipboard.writeText(b.dataset.code).then(done); }
	else { var i = document.createElement('textarea'); i.value = b.dataset.code; document.body.appendChild(i); i.select(); document.execCommand('copy'); i.remove(); done(); }
});
