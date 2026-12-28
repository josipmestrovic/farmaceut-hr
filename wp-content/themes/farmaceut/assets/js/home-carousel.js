(function () {
	var smanjeno = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var tekstovi = window.farmaceutNaslovnica || {};

	function hero() {
		var korijen = document.querySelector('[data-home-hero]');
		if (!korijen) {
			return;
		}

		var slajdovi = Array.prototype.slice.call(korijen.querySelectorAll('[data-home-slajd]'));
		var brojac = korijen.querySelector('[data-home-brojac]');
		var cta = korijen.querySelector('[data-home-cta]');
		var pauza = korijen.querySelector('[data-home-pauza]');
		var ikonaPauza = korijen.querySelector('[data-home-ikona-pauza]');
		var ikonaPlay = korijen.querySelector('[data-home-ikona-play]');
		var tekstPauze = korijen.querySelector('[data-home-pauza-tekst]');
		var indeks = 0;
		var timer = null;
		var zaustavljen = smanjeno;
		var pocetakX = 0;
		var pocetakY = 0;

		function prikazi(novi) {
			indeks = (novi + slajdovi.length) % slajdovi.length;
			slajdovi.forEach(function (slajd, i) {
				var aktivan = i === indeks;
				slajd.classList.toggle('is-aktivan', aktivan);
				slajd.hidden = !aktivan;
			});
			if (brojac) {
				brojac.textContent = String(indeks + 1) + '/' + String(slajdovi.length);
			}
			if (cta && slajdovi[indeks]) {
				cta.href = slajdovi[indeks].getAttribute('data-url') || cta.href;
				cta.textContent = slajdovi[indeks].getAttribute('data-cta') || cta.textContent;
			}
		}

		function stani() {
			if (timer) {
				window.clearInterval(timer);
				timer = null;
			}
		}

		function kreni() {
			stani();
			if (zaustavljen || slajdovi.length < 2) {
				return;
			}
			timer = window.setInterval(function () {
				prikazi(indeks + 1);
			}, 5000);
		}

		function osvjeziPauzu() {
			if (!pauza) {
				return;
			}
			pauza.setAttribute('aria-pressed', zaustavljen ? 'true' : 'false');
			if (ikonaPauza) {
				ikonaPauza.hidden = zaustavljen;
			}
			if (ikonaPlay) {
				ikonaPlay.hidden = !zaustavljen;
			}
			if (tekstPauze) {
				tekstPauze.textContent = zaustavljen ? (tekstovi.pokreni || 'Pokreni karusel') : (tekstovi.pauza || 'Pauziraj karusel');
			}
		}

		korijen.addEventListener('click', function (dogadaj) {
			if (dogadaj.target.closest('[data-home-prethodni]')) {
				prikazi(indeks - 1);
				kreni();
			}
			if (dogadaj.target.closest('[data-home-sljedeci]')) {
				prikazi(indeks + 1);
				kreni();
			}
			if (dogadaj.target.closest('[data-home-pauza]')) {
				zaustavljen = !zaustavljen;
				osvjeziPauzu();
				if (zaustavljen) {
					stani();
				} else {
					kreni();
				}
			}
		});

		korijen.addEventListener('mouseenter', stani);
		korijen.addEventListener('mouseleave', kreni);
		korijen.addEventListener('focusin', stani);
		korijen.addEventListener('focusout', function (dogadaj) {
			if (!korijen.contains(dogadaj.relatedTarget)) {
				kreni();
			}
		});

		korijen.addEventListener(
			'touchstart',
			function (dogadaj) {
				pocetakX = dogadaj.changedTouches[0].clientX;
				pocetakY = dogadaj.changedTouches[0].clientY;
				stani();
			},
			{ passive: true }
		);

		function zavrsiDodir(dogadaj) {
			var pomakX = dogadaj.changedTouches[0].clientX - pocetakX;
			var pomakY = dogadaj.changedTouches[0].clientY - pocetakY;
			if (Math.abs(pomakX) > 40 && Math.abs(pomakX) > Math.abs(pomakY)) {
				prikazi(pomakX < 0 ? indeks + 1 : indeks - 1);
			}
			kreni();
		}

		korijen.addEventListener('touchend', zavrsiDodir);
		korijen.addEventListener('touchcancel', function () {
			kreni();
		});

		osvjeziPauzu();
		kreni();
	}

	function redovi() {
		document.querySelectorAll('[data-home-red]').forEach(function (red) {
			var traka = red.querySelector('[data-home-red-traka]');
			var lijevo = red.querySelector('[data-home-red-lijevo]');
			var desno = red.querySelector('[data-home-red-desno]');
			if (!traka) {
				return;
			}

			function osvjezi() {
				var max = traka.scrollWidth - traka.clientWidth - 2;
				if (lijevo) {
					lijevo.hidden = traka.scrollLeft <= 2;
				}
				if (desno) {
					desno.hidden = traka.scrollLeft >= max;
				}
			}

			function pomakni(smjer) {
				traka.scrollBy({
					left: smjer * Math.max(traka.clientWidth * 0.8, 196),
					behavior: smanjeno ? 'auto' : 'smooth',
				});
			}

			if (lijevo) {
				lijevo.addEventListener('click', function () {
					pomakni(-1);
				});
			}
			if (desno) {
				desno.addEventListener('click', function () {
					pomakni(1);
				});
			}
			traka.addEventListener('scroll', osvjezi, { passive: true });
			window.addEventListener('resize', osvjezi);
			osvjezi();
		});
	}

	function brendovi() {
		var traka = document.querySelector('[data-home-brendovi]');
		if (!traka || smanjeno) {
			return;
		}

		var timer = null;
		var desktop = window.matchMedia('(min-width: 1024px)');

		function korak() {
			var skupine = traka.querySelectorAll('.naslovnica-brendovi__skupina');
			var sirina = skupine.length > 1 ? skupine[1].offsetLeft - skupine[0].offsetLeft : traka.scrollWidth / 2;
			if (traka.scrollLeft >= sirina - 2) {
				traka.scrollLeft = traka.scrollLeft - sirina;
			}
			traka.scrollBy({ left: Math.max(traka.clientWidth * 0.45, 120), behavior: 'smooth' });
		}

		function kreni() {
			if (timer || desktop.matches) {
				return;
			}
			timer = window.setInterval(korak, 5000);
		}

		function stani() {
			if (timer) {
				window.clearInterval(timer);
				timer = null;
			}
		}

		traka.addEventListener('mouseenter', stani);
		traka.addEventListener('mouseleave', kreni);
		traka.addEventListener('focusin', stani);
		traka.addEventListener('focusout', kreni);
		traka.addEventListener('touchstart', stani, { passive: true });
		traka.addEventListener('touchend', kreni);
		if (desktop.addEventListener) {
			desktop.addEventListener('change', function () {
				if (desktop.matches) {
					stani();
					traka.scrollLeft = 0;
				} else {
					kreni();
				}
			});
		}
		kreni();
	}

	hero();
	redovi();
	brendovi();
})();
