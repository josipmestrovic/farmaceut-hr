(function () {
	var gumb = document.querySelector('[data-filter-gumb]');
	var sloj = document.querySelector('[data-filter-sloj]');
	var mobilni = document.querySelector('[data-filter-obrazac="mobilni"]');
	var desktop = document.querySelector('[data-filter-obrazac="desktop"]');
	var zadnjiFokus = null;
	var brojacUrl = (window.farmaceutFilteri && window.farmaceutFilteri.brojac) || '';
	var kontekst = (window.farmaceutFilteri && window.farmaceutFilteri.kontekst) || '';
	var pretraga = (window.farmaceutFilteri && window.farmaceutFilteri.pretraga) || '';
	var brojacZahtjev = 0;
	var brojacPrekid = null;

	function fokusabilni() {
		if (!sloj) {
			return [];
		}
		return Array.prototype.slice.call(sloj.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), summary'));
	}

	function otvori() {
		if (!sloj || !gumb) {
			return;
		}
		zadnjiFokus = document.activeElement;
		sloj.hidden = false;
		gumb.setAttribute('aria-expanded', 'true');
		var zatvori = sloj.querySelector('.filter-zatvori');
		if (zatvori) {
			zatvori.focus();
		}
	}

	function zatvori() {
		if (!sloj || !gumb) {
			return;
		}
		sloj.hidden = true;
		gumb.setAttribute('aria-expanded', 'false');
		if (zadnjiFokus && typeof zadnjiFokus.focus === 'function') {
			zadnjiFokus.focus();
		} else {
			gumb.focus();
		}
	}

	function parametri(obrazac) {
		var podaci = new URLSearchParams();
		var polja = obrazac.querySelectorAll('input');
		Array.prototype.forEach.call(polja, function (polje) {
			if (!polje.name || polje.disabled) {
				return;
			}
			if ((polje.type === 'checkbox' || polje.type === 'radio') && !polje.checked) {
				return;
			}
			if (polje.value === '' || polje.type === 'range' || polje.type === 'search') {
				return;
			}
			podaci.append(polje.name, polje.value);
		});
		if (kontekst) {
			podaci.set('kontekst', kontekst);
		}
		if (pretraga) {
			podaci.set('s', pretraga);
		}
		return podaci;
	}

	function osvjeziBroj() {
		if (!mobilni || !brojacUrl) {
			return;
		}
		var potvrdi = mobilni.querySelector('[data-filter-potvrdi]');
		var redni = ++brojacZahtjev;
		if (brojacPrekid) {
			brojacPrekid.abort();
		}
		brojacPrekid = new AbortController();
		fetch(brojacUrl + '?' + parametri(mobilni).toString(), { credentials: 'same-origin', signal: brojacPrekid.signal })
			.then(function (odgovor) {
				return odgovor.json();
			})
			.then(function (podaci) {
				if (redni !== brojacZahtjev || !potvrdi || typeof podaci.broj !== 'number') {
					return;
				}
				potvrdi.textContent = 'Prikaži rezultate (' + podaci.broj + ')';
			})
			.catch(function () {
				return null;
			});
	}

	function poveziKlizace(korijen) {
		var okvir = korijen.querySelector('[data-filter-cijena]');
		if (!okvir) {
			return;
		}
		var od = okvir.querySelector('[data-filter-klizac-od]');
		var kraj = okvir.querySelector('[data-filter-klizac-do]');
		var poljeOd = okvir.querySelector('[data-filter-od]');
		var poljeDo = okvir.querySelector('[data-filter-do]');
		if (!od || !kraj || !poljeOd || !poljeDo) {
			return;
		}

		function izKlizaca(izvor) {
			var a = Number(od.value);
			var b = Number(kraj.value);
			if (a > b) {
				if (izvor === kraj) {
					a = b;
					od.value = String(a);
					poljeOd.value = String(a);
				} else {
					b = a;
					kraj.value = String(b);
					poljeDo.value = String(b);
				}
			}
			if (!izvor || izvor === od) {
				poljeOd.value = String(a);
			}
			if (!izvor || izvor === kraj) {
				poljeDo.value = String(b);
			}
		}

		od.addEventListener('input', function () {
			izKlizaca(od);
		});
		kraj.addEventListener('input', function () {
			izKlizaca(kraj);
		});
		function primijeniKlizac(izvor) {
			izKlizaca(izvor);
			var obrazac = okvir.closest('form');
			if (obrazac && obrazac.getAttribute('data-filter-obrazac') === 'desktop') {
				obrazac.querySelectorAll('input[type="number"]').forEach(function (polje) {
					if (polje.value === '') {
						polje.disabled = true;
					}
				});
				obrazac.submit();
			}
		}
		od.addEventListener('change', function () {
			primijeniKlizac(od);
		});
		kraj.addEventListener('change', function () {
			primijeniKlizac(kraj);
		});
	}

	function primijeniPretragu(polje) {
		var skupina = polje.closest('[data-filter-skupina]');
		var upit = polje.value.trim().toLowerCase();
		if (!skupina) {
			return;
		}
		skupina.classList.toggle('filter-skupina--trazi', upit !== '');
		skupina.querySelectorAll('[data-filter-redak]').forEach(function (redak) {
			var naziv = (redak.getAttribute('data-filter-naziv') || '').toLowerCase();
			redak.classList.toggle('filter-redak--trazi-skriven', upit !== '' && naziv.indexOf(upit) === -1);
		});
	}

	function poveziSkupine(korijen) {
		korijen.querySelectorAll('[data-filter-vise]').forEach(function (gumbVise) {
			gumbVise.addEventListener('click', function () {
				var skupina = gumbVise.closest('[data-filter-skupina]');
				if (!skupina) {
					return;
				}
				skupina.querySelectorAll('.filter-redak--skriven').forEach(function (redak) {
					redak.classList.remove('filter-redak--skriven');
				});
				gumbVise.hidden = true;
			});
		});

		korijen.querySelectorAll('[data-filter-trazi]').forEach(function (polje) {
			polje.addEventListener('input', function () {
				primijeniPretragu(polje);
			});
		});
	}

	function ponistiObrazac(obrazac) {
		obrazac.querySelectorAll('input[type="checkbox"]').forEach(function (polje) {
			polje.checked = false;
		});
		obrazac.querySelectorAll('input[type="number"]').forEach(function (polje) {
			polje.value = '';
		});
		obrazac.querySelectorAll('[data-filter-cijena]').forEach(function (okvir) {
			var od = okvir.querySelector('[data-filter-klizac-od]');
			var kraj = okvir.querySelector('[data-filter-klizac-do]');
			if (od) {
				od.value = okvir.getAttribute('data-min') || od.min;
			}
			if (kraj) {
				kraj.value = okvir.getAttribute('data-max') || kraj.max;
			}
		});
		obrazac.querySelectorAll('[data-filter-trazi]').forEach(function (polje) {
			polje.value = '';
			primijeniPretragu(polje);
		});
	}

	if (gumb && sloj) {
		gumb.addEventListener('click', otvori);
		sloj.querySelectorAll('[data-filter-zatvori]').forEach(function (element) {
			element.addEventListener('click', zatvori);
		});
		document.addEventListener('keydown', function (dogadaj) {
			if (dogadaj.key === 'Escape' && sloj && !sloj.hidden) {
				zatvori();
			}
			if (dogadaj.key !== 'Tab' || !sloj || sloj.hidden) {
				return;
			}
			var popis = fokusabilni();
			if (!popis.length) {
				return;
			}
			var prvi = popis[0];
			var zadnji = popis[popis.length - 1];
			if (dogadaj.shiftKey && document.activeElement === prvi) {
				dogadaj.preventDefault();
				zadnji.focus();
			} else if (!dogadaj.shiftKey && document.activeElement === zadnji) {
				dogadaj.preventDefault();
				prvi.focus();
			}
		});
	}

	if (mobilni) {
		poveziKlizace(mobilni);
		poveziSkupine(mobilni);
		mobilni.addEventListener('submit', function () {
			mobilni.querySelectorAll('input[type="number"]').forEach(function (polje) {
				if (polje.value === '') {
					polje.disabled = true;
				}
			});
		});
		mobilni.addEventListener('change', osvjeziBroj);
		mobilni.addEventListener('input', osvjeziBroj);
		var ponisti = document.querySelector('[data-filter-ponisti]');
		if (ponisti) {
			ponisti.addEventListener('click', function () {
				ponistiObrazac(mobilni);
				osvjeziBroj();
			});
		}
	}

	if (desktop) {
		poveziKlizace(desktop);
		poveziSkupine(desktop);
		desktop.addEventListener('change', function (dogadaj) {
			if (dogadaj.target && (dogadaj.target.type === 'range' || dogadaj.target.type === 'search')) {
				return;
			}
			desktop.querySelectorAll('input[type="number"]').forEach(function (polje) {
				if (polje.value === '') {
					polje.disabled = true;
				}
			});
			desktop.submit();
		});
	}
})();
