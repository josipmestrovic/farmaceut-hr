(function () {
	var izbornik = document.getElementById('zaglavlje-izbornik');
	var otvori = document.querySelector('[data-otvori-izbornik]');
	var zatvori = document.querySelector('[data-zatvori-izbornik]');

	function postaviIzbornik(otvoren) {
		if (!otvori) {
			return;
		}
		otvori.setAttribute('aria-expanded', otvoren ? 'true' : 'false');
	}

	if (izbornik && otvori && typeof izbornik.showModal === 'function') {
		otvori.addEventListener('click', function () {
			izbornik.showModal();
			postaviIzbornik(true);
		});

		if (zatvori) {
			zatvori.addEventListener('click', function () {
				izbornik.close();
			});
		}

		izbornik.addEventListener('close', function () {
			postaviIzbornik(false);
			otvori.focus();
		});

		izbornik.addEventListener('click', function (dogadaj) {
			if (dogadaj.target === izbornik) {
				izbornik.close();
			}
		});
	}

	function zatvoriSve(osim) {
		document.querySelectorAll('[data-padajuci]').forEach(function (blok) {
			if (blok === osim) {
				return;
			}
			var gumb = blok.querySelector('[data-padajuci-gumb]');
			var ploca = blok.querySelector('[data-padajuci-ploca]');
			if (gumb) {
				gumb.setAttribute('aria-expanded', 'false');
			}
			if (ploca) {
				ploca.hidden = true;
			}
		});
	}

	document.querySelectorAll('[data-padajuci]').forEach(function (blok) {
		var gumb = blok.querySelector('[data-padajuci-gumb]');
		var ploca = blok.querySelector('[data-padajuci-ploca]');
		if (!gumb || !ploca) {
			return;
		}

		gumb.addEventListener('click', function () {
			var otvoren = gumb.getAttribute('aria-expanded') === 'true';
			zatvoriSve(blok);
			gumb.setAttribute('aria-expanded', otvoren ? 'false' : 'true');
			ploca.hidden = otvoren;
		});
	});

	document.addEventListener('click', function (dogadaj) {
		if (!dogadaj.target.closest('[data-padajuci]')) {
			zatvoriSve(null);
		}
	});

	document.addEventListener('keydown', function (dogadaj) {
		var sloj;
		var uPadajucem;
		if (dogadaj.key !== 'Escape') {
			return;
		}
		sloj = document.querySelector('[data-pretraga-sloj]');
		if (sloj && !sloj.hidden) {
			return;
		}
		uPadajucem = document.activeElement && document.activeElement.closest('[data-padajuci]');
		if (
			document.querySelector('[data-mega]:not([hidden])') &&
			(!uPadajucem || uPadajucem.querySelector('[data-padajuci-gumb]')?.getAttribute('aria-expanded') !== 'true')
		) {
			return;
		}
		var otvoreni = document.querySelector('[data-padajuci-gumb][aria-expanded="true"]');
		zatvoriSve(null);
		if (otvoreni) {
			otvoreni.focus();
		}
	});

	var newsletter = document.querySelector('[data-newsletter]');
	var poruka = document.querySelector('[data-newsletter-poruka]');
	if (newsletter && poruka) {
		newsletter.addEventListener('submit', function (dogadaj) {
			dogadaj.preventDefault();
			poruka.hidden = false;
		});
	}
})();
