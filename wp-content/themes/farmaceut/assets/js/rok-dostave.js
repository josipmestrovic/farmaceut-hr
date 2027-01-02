(function () {
	'use strict';

	function tekstRoka(sekunde) {
		var sati = Math.floor(sekunde / 3600);
		var minute = Math.floor((sekunde % 3600) / 60);
		var dijelovi = [];
		if (sati > 0) {
			dijelovi.push(sati + ' h');
		}
		dijelovi.push(minute + ' min');
		return dijelovi.join(' ');
	}

	function osvjezi() {
		var sada = Math.floor(Date.now() / 1000);
		document.querySelectorAll('[data-rok]').forEach(function (blok) {
			var kraj = parseInt(blok.getAttribute('data-rok-kraj') || '0', 10);
			var server = parseInt(blok.getAttribute('data-rok-sada') || '0', 10);
			var pomak = server ? server - Math.floor(Date.now() / 1000) : 0;
			if (blok.getAttribute('data-rok-pomak')) {
				pomak = parseInt(blok.getAttribute('data-rok-pomak'), 10) || 0;
			} else {
				blok.setAttribute('data-rok-pomak', String(pomak));
			}
			var ostalo = kraj - (sada + pomak);
			if (ostalo <= 0) {
				blok.hidden = true;
				return;
			}
			var tekst = tekstRoka(ostalo);
			var jak = blok.querySelector('[data-rok-tekst]');
			if (jak && jak.textContent !== tekst) {
				jak.textContent = tekst;
				var najava = blok.querySelector('[data-rok-najava]');
				if (najava) {
					najava.textContent = tekst;
				}
			}
		});
	}

	osvjezi();
	window.setInterval(osvjezi, 30000);
})();
