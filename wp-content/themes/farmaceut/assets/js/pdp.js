(function () {
	'use strict';

	var tekst = window.farmaceutPdp || {};
	var toast = document.querySelector('[data-pdp-toast]');
	var toastTimer = 0;

	function pokaziToast(poruka) {
		if (!toast || !poruka) {
			return;
		}
		toast.hidden = false;
		toast.textContent = poruka;
		window.clearTimeout(toastTimer);
		toastTimer = window.setTimeout(function () {
			toast.hidden = true;
		}, 2400);
	}

	var podijeli = document.querySelector('[data-pdp-podijeli]');
	if (podijeli) {
		podijeli.addEventListener('click', function () {
			var url = window.location.href;
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(url).then(function () {
					pokaziToast(tekst.kopirano || '');
				}).catch(function () {
					pokaziToast(tekst.kopirano || '');
				});
				return;
			}
			pokaziToast(tekst.kopirano || '');
		});
	}

	var zelja = document.querySelector('[data-pdp-zelja]');
	if (zelja) {
		var kljuc = 'farmaceut_lista_zelja';
		var id = document.querySelector('.pdp-proizvod');
		var proizvodId = id ? (id.getAttribute('id') || '').replace('product-', '') : '';
		function procitaj() {
			try {
				var spremljeno = JSON.parse(window.localStorage.getItem(kljuc) || '[]');
				return Array.isArray(spremljeno) ? spremljeno : [];
			} catch (greska) {
				return [];
			}
		}
		function osvjezi() {
			var ima = procitaj().indexOf(proizvodId) !== -1;
			zelja.setAttribute('aria-pressed', ima ? 'true' : 'false');
			zelja.classList.toggle('je-spremljeno', ima);
		}
		osvjezi();
		zelja.addEventListener('click', function () {
			var lista = procitaj();
			var mjesto = lista.indexOf(proizvodId);
			if (mjesto === -1) {
				lista.push(proizvodId);
				pokaziToast(tekst.zeljaDodaj || '');
			} else {
				lista.splice(mjesto, 1);
				pokaziToast(tekst.zeljaMakni || '');
			}
			window.localStorage.setItem(kljuc, JSON.stringify(lista));
			osvjezi();
		});
	}

	var popup = document.querySelector('[data-pdp-mrvice-popup]');
	var otvoriMrvice = document.querySelector('[data-pdp-mrvice-otvori]');
	var zatvoriMrvice = document.querySelector('[data-pdp-mrvice-zatvori]');
	function zatvoriPopup() {
		if (!popup) {
			return;
		}
		popup.hidden = true;
		if (otvoriMrvice) {
			otvoriMrvice.setAttribute('aria-expanded', 'false');
		}
	}
	if (otvoriMrvice && popup) {
		otvoriMrvice.addEventListener('click', function () {
			popup.hidden = false;
			otvoriMrvice.setAttribute('aria-expanded', 'true');
		});
	}
	if (zatvoriMrvice) {
		zatvoriMrvice.addEventListener('click', zatvoriPopup);
	}
	if (popup) {
		popup.addEventListener('click', function (dogadaj) {
			if (dogadaj.target === popup) {
				zatvoriPopup();
			}
		});
	}
	document.addEventListener('keydown', function (dogadaj) {
		if (dogadaj.key === 'Escape') {
			zatvoriPopup();
		}
	});

	var sekcije = document.querySelectorAll('[data-pdp-sekcija]');
	function jeDesktop() {
		return window.matchMedia('(min-width: 1024px)').matches;
	}
	function uskladiSekcije() {
		sekcije.forEach(function (sekcija) {
			var gumb = sekcija.querySelector('[data-pdp-sekcija-gumb]');
			var tijelo = sekcija.querySelector('.pdp-sekcija__tijelo');
			if (!gumb || !tijelo) {
				return;
			}
			if (jeDesktop()) {
				tijelo.hidden = false;
				gumb.setAttribute('aria-expanded', 'true');
			} else if (gumb.getAttribute('aria-expanded') !== 'true') {
				tijelo.hidden = true;
			}
		});
	}
	sekcije.forEach(function (sekcija) {
		var gumb = sekcija.querySelector('[data-pdp-sekcija-gumb]');
		var tijelo = sekcija.querySelector('.pdp-sekcija__tijelo');
		if (!gumb || !tijelo) {
			return;
		}
		gumb.addEventListener('click', function () {
			if (jeDesktop()) {
				return;
			}
			var otvoreno = gumb.getAttribute('aria-expanded') === 'true';
			gumb.setAttribute('aria-expanded', otvoreno ? 'false' : 'true');
			tijelo.hidden = otvoreno;
			sekcija.classList.toggle('je-otvorena', !otvoreno);
		});
	});
	uskladiSekcije();
	window.addEventListener('resize', uskladiSekcije);
})();
