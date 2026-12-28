(function () {
	var gumb = document.querySelector('[data-katalog-sort-gumb]');
	var sloj = document.querySelector('[data-katalog-sort-sloj]');

	var zadnjiFokus = null;

	function jeDesktop() {
		return window.matchMedia('(width >= 1024px)').matches;
	}

	function fokusabilni() {
		if (!sloj) {
			return [];
		}
		return Array.prototype.slice.call(sloj.querySelectorAll('a[href], button:not([disabled])'));
	}

	function otvori() {
		zadnjiFokus = document.activeElement;
		sloj.hidden = false;
		gumb.setAttribute('aria-expanded', 'true');
		var okvir = sloj.querySelector('.katalog-sort__okvir');
		if (okvir) {
			okvir.setAttribute('aria-modal', jeDesktop() ? 'false' : 'true');
		}
		var prva = sloj.querySelector('.katalog-sort__opcija');
		if (prva) {
			prva.focus();
		}
	}

	function zatvori() {
		sloj.hidden = true;
		gumb.setAttribute('aria-expanded', 'false');
		if (zadnjiFokus && typeof zadnjiFokus.focus === 'function') {
			zadnjiFokus.focus();
		} else {
			gumb.focus();
		}
	}

	function zadrziFokus(dogadaj) {
		if (!sloj || sloj.hidden || jeDesktop() || dogadaj.key !== 'Tab') {
			return;
		}
		var stavke = fokusabilni();
		if (!stavke.length) {
			return;
		}
		var prvi = stavke[0];
		var zadnji = stavke[stavke.length - 1];
		if (dogadaj.shiftKey && document.activeElement === prvi) {
			dogadaj.preventDefault();
			zadnji.focus();
		} else if (!dogadaj.shiftKey && document.activeElement === zadnji) {
			dogadaj.preventDefault();
			prvi.focus();
		}
	}

	if (gumb && sloj) {
		gumb.addEventListener('click', function () {
			if (sloj.hidden) {
				otvori();
			} else {
				zatvori();
			}
		});

		sloj.addEventListener('click', function (dogadaj) {
			if (dogadaj.target.closest('[data-katalog-sort-zatvori]')) {
				zatvori();
			}
		});

		document.addEventListener('keydown', function (dogadaj) {
			if (dogadaj.key === 'Escape' && !sloj.hidden) {
				zatvori();
				return;
			}
			zadrziFokus(dogadaj);
		});

		document.addEventListener('click', function (dogadaj) {
			if (sloj.hidden || !jeDesktop()) {
				return;
			}
			if (dogadaj.target.closest('.katalog-sort')) {
				return;
			}
			zatvori();
		});
	}

	if (typeof window.fetch !== 'function') {
		return;
	}

	window.addEventListener('popstate', function () {
		window.location.reload();
	});

	document.addEventListener('click', function (dogadaj) {
		var jos = dogadaj.target.closest('[data-katalog-jos]');
		if (!jos) {
			return;
		}
		dogadaj.preventDefault();
		var cilj = jos.getAttribute('href');
		if (!cilj) {
			return;
		}
		jos.setAttribute('aria-busy', 'true');
		fetch(cilj, { credentials: 'same-origin' })
			.then(function (odgovor) {
				if (!odgovor.ok) {
					throw new Error('katalog');
				}
				return odgovor.text();
			})
			.then(function (html) {
				var dokument = new DOMParser().parseFromString(html, 'text/html');
				var noviPopis = dokument.querySelector('[data-katalog-popis]');
				var novoStranicenje = dokument.querySelector('[data-katalog-stranicenje]');
				var popis = document.querySelector('[data-katalog-popis]');
				var stranicenje = document.querySelector('[data-katalog-stranicenje]');
				if (!noviPopis || !popis || !novoStranicenje || !stranicenje) {
					window.location.href = cilj;
					return;
				}
				var prije = popis.querySelectorAll('.kartica-stavka').length;
				popis.replaceWith(noviPopis);
				stranicenje.replaceWith(novoStranicenje);
				window.history.pushState({}, '', cilj);
				var kartice = document.querySelectorAll('[data-katalog-popis] .kartica-stavka');
				var nova = kartice[prije];
				if (nova) {
					nova.scrollIntoView({ block: 'start' });
					var veza = nova.querySelector('a');
					if (veza) {
						veza.focus({ preventScroll: true });
					}
				}
			})
			.catch(function () {
				window.location.href = cilj;
			});
	});
})();
