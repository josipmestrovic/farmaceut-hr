(function () {
	'use strict';

	var galerija = document.querySelector('[data-pdp-galerija]');
	var lightbox = document.querySelector('[data-pdp-lightbox]');
	if (!galerija || !lightbox) {
		return;
	}

	var podaciCvor = galerija.querySelector('[data-pdp-galerija-podaci]');
	var slike = [];
	try {
		slike = JSON.parse(podaciCvor ? podaciCvor.textContent : '[]');
	} catch (greska) {
		slike = [];
	}

	var glavna = galerija.querySelector('.pdp-galerija__slika');
	var gumbi = galerija.querySelectorAll('[data-pdp-slicica]');
	var indeks = 0;
	var lightboxSlika = lightbox.querySelector('[data-pdp-lightbox-slika]');
	var pozornica = lightbox.querySelector('[data-pdp-lightbox-pozornica]');
	var zum = 1;
	var pocetakX = 0;
	var vuce = false;
	var pomaknut = false;

	function postavi(novi) {
		if (!slike.length) {
			return;
		}
		indeks = (novi + slike.length) % slike.length;
		var stavka = slike[indeks];
		if (glavna && stavka.url) {
			glavna.src = stavka.url;
			glavna.removeAttribute('srcset');
			glavna.alt = stavka.alt || '';
		}
		gumbi.forEach(function (gumb, i) {
			var aktivan = i === indeks;
			gumb.classList.toggle('je-aktivna', aktivan);
			gumb.setAttribute('aria-pressed', aktivan ? 'true' : 'false');
		});
		if (!lightbox.hidden && lightboxSlika && stavka.url) {
			lightboxSlika.src = stavka.url;
			lightboxSlika.alt = stavka.alt || '';
			zum = 1;
			lightboxSlika.style.transform = 'scale(1)';
		}
	}

	gumbi.forEach(function (gumb) {
		gumb.addEventListener('click', function () {
			postavi(parseInt(gumb.getAttribute('data-indeks') || '0', 10));
		});
	});

	var otvori = galerija.querySelector('[data-pdp-galerija-otvori]');
	if (otvori) {
		otvori.addEventListener('click', function () {
			if (pomaknut) {
				pomaknut = false;
				return;
			}
			if (!slike.length || !lightboxSlika) {
				return;
			}
			lightbox.hidden = false;
			document.body.classList.add('pdp-lightbox-otvoren');
			postavi(indeks);
			var zatvori = lightbox.querySelector('[data-pdp-lightbox-zatvori]');
			if (zatvori) {
				zatvori.focus();
			}
		});
	}

	function zatvoriLightbox() {
		lightbox.hidden = true;
		document.body.classList.remove('pdp-lightbox-otvoren');
		zum = 1;
		if (otvori) {
			otvori.focus();
		}
	}

	var zatvoriGumb = lightbox.querySelector('[data-pdp-lightbox-zatvori]');
	if (zatvoriGumb) {
		zatvoriGumb.addEventListener('click', zatvoriLightbox);
	}

	lightbox.addEventListener('click', function (dogadaj) {
		if (dogadaj.target === lightboxSlika || dogadaj.target.closest('button')) {
			return;
		}
		zatvoriLightbox();
	});

	var prethodna = lightbox.querySelector('[data-pdp-lightbox-prethodna]');
	var sljedeca = lightbox.querySelector('[data-pdp-lightbox-sljedeca]');
	if (prethodna) {
		prethodna.addEventListener('click', function () {
			postavi(indeks - 1);
		});
	}
	if (sljedeca) {
		sljedeca.addEventListener('click', function () {
			postavi(indeks + 1);
		});
	}

	if (lightboxSlika) {
		lightboxSlika.addEventListener('click', function () {
			zum = zum > 1 ? 1 : 2;
			lightboxSlika.style.transform = 'scale(' + zum + ')';
		});
	}

	if (pozornica) {
		var pinch = 0;
		pozornica.addEventListener('touchstart', function (dogadaj) {
			if (dogadaj.touches.length === 2) {
				var dx = dogadaj.touches[0].clientX - dogadaj.touches[1].clientX;
				var dy = dogadaj.touches[0].clientY - dogadaj.touches[1].clientY;
				pinch = Math.hypot(dx, dy);
			}
		}, { passive: true });
		pozornica.addEventListener('touchmove', function (dogadaj) {
			if (dogadaj.touches.length !== 2 || !lightboxSlika || !pinch) {
				return;
			}
			var dx = dogadaj.touches[0].clientX - dogadaj.touches[1].clientX;
			var dy = dogadaj.touches[0].clientY - dogadaj.touches[1].clientY;
			var sada = Math.hypot(dx, dy);
			zum = Math.min(4, Math.max(1, zum * (sada / pinch)));
			pinch = sada;
			lightboxSlika.style.transform = 'scale(' + zum + ')';
		}, { passive: true });
	}

	document.addEventListener('keydown', function (dogadaj) {
		if (lightbox.hidden) {
			return;
		}
		if (dogadaj.key === 'Escape') {
			zatvoriLightbox();
		} else if (dogadaj.key === 'ArrowLeft') {
			postavi(indeks - 1);
		} else if (dogadaj.key === 'ArrowRight') {
			postavi(indeks + 1);
		}
	});

	var pozornicaGlavna = galerija.querySelector('.pdp-galerija__pozornica');
	if (pozornicaGlavna) {
		pozornicaGlavna.addEventListener('touchstart', function (dogadaj) {
			if (!dogadaj.changedTouches.length) {
				return;
			}
			pocetakX = dogadaj.changedTouches[0].clientX;
			vuce = true;
			pomaknut = false;
		}, { passive: true });
		pozornicaGlavna.addEventListener('touchend', function (dogadaj) {
			if (!vuce || !dogadaj.changedTouches.length) {
				return;
			}
			vuce = false;
			var pomak = dogadaj.changedTouches[0].clientX - pocetakX;
			if (Math.abs(pomak) < 40) {
				return;
			}
			pomaknut = true;
			postavi(pomak < 0 ? indeks + 1 : indeks - 1);
			window.setTimeout(function () {
				pomaknut = false;
			}, 400);
		});
	}
})();
