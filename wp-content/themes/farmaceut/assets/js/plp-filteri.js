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
	var ajaxZahtjev = 0;
	var ajaxPrekid = null;

	function fokusabilni() {
		if (!sloj) {
			return [];
		}
		return Array.prototype.slice.call(sloj.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), summary'));
	}

	function otvori(zadrziPovrat) {
		if (!sloj || !gumb) {
			return;
		}
		if (!zadrziPovrat) {
			zadnjiFokus = document.activeElement;
		}
		sloj.hidden = false;
		document.body.classList.add('filter-otvoren');
		gumb.setAttribute('aria-expanded', 'true');
		var zatvoriGumb = sloj.querySelector('.filter-zatvori');
		if (zatvoriGumb) {
			zatvoriGumb.focus();
		}
	}

	function zatvori() {
		if (!sloj || !gumb) {
			return;
		}
		sloj.hidden = true;
		document.body.classList.remove('filter-otvoren');
		gumb.setAttribute('aria-expanded', 'false');
		if (zadnjiFokus && document.contains(zadnjiFokus) && typeof zadnjiFokus.focus === 'function') {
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

	function urlIzObrasca(obrazac) {
		var cilj = new URL(obrazac.getAttribute('action') || window.location.href, window.location.origin);
		var podaci = parametri(obrazac);
		podaci.delete('kontekst');
		cilj.search = podaci.toString();
		return cilj.toString();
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

	function zamijeni(selektor, dokument) {
		var stari = document.querySelector(selektor);
		var novi = dokument.querySelector(selektor);
		if (stari && novi) {
			stari.replaceWith(novi);
			return;
		}
		if (stari && !novi) {
			stari.remove();
			return;
		}
		if (!stari && novi) {
			var glavno = document.querySelector('.katalog-glavno');
			if (glavno) {
				glavno.appendChild(novi);
			}
		}
	}

	function osvjeziTekst(selektor, dokument) {
		var stari = document.querySelector(selektor);
		var novi = dokument.querySelector(selektor);
		if (stari && novi) {
			stari.textContent = novi.textContent;
		}
	}

	function osvjeziSort(dokument) {
		var stari = document.querySelectorAll('.katalog-sort a[href], .katalog-sort__bez-skripte a[href]');
		var novi = dokument.querySelectorAll('.katalog-sort a[href], .katalog-sort__bez-skripte a[href]');
		var i;
		for (i = 0; i < stari.length && i < novi.length; i += 1) {
			stari[i].setAttribute('href', novi[i].getAttribute('href'));
		}
	}

	function primijeniHtml(html, url, zatvoriSloj) {
		var dokument = new DOMParser().parseFromString(html, 'text/html');
		var otvorene = [];
		var slojOtvoren = Boolean(sloj && !sloj.hidden);
		document.querySelectorAll('[data-filter-skupina][open] .filter-skupina__naslov').forEach(function (naslov) {
			otvorene.push(naslov.textContent.trim());
		});
		var pomak = window.scrollY;
		zamijeni('[data-katalog-popis]', dokument);
		zamijeni('[data-katalog-stranicenje]', dokument);
		zamijeni('.katalog-prazno', dokument);
		zamijeni('.filter-bocna', dokument);
		zamijeni('[data-filter-sloj]', dokument);
		zamijeni('.katalog-cipovi-mobilni', dokument);
		osvjeziTekst('.katalog-alatna__iznos', dokument);
		osvjeziTekst('.katalog-rezultati__iznos', dokument);
		osvjeziSort(dokument);
		var gumbFiltera = document.querySelector('[data-filter-gumb] span');
		var noviGumb = dokument.querySelector('[data-filter-gumb] span');
		if (gumbFiltera && noviGumb) {
			gumbFiltera.textContent = noviGumb.textContent;
		}
		document.querySelectorAll('[data-filter-skupina]').forEach(function (skupina) {
			var naslov = skupina.querySelector('.filter-skupina__naslov');
			if (naslov && otvorene.indexOf(naslov.textContent.trim()) !== -1) {
				skupina.open = true;
			}
		});
		window.history.pushState({ farmaceutFilteri: true }, '', url);
		poveziSve();
		window.scrollTo(0, pomak);
		if (zatvoriSloj) {
			zatvori();
		} else if (slojOtvoren) {
			otvori(true);
		} else {
			document.body.classList.remove('filter-otvoren');
		}
	}

	function dohvatiFilter(url, zatvoriSloj, fallback) {
		var redni = ++ajaxZahtjev;
		if (ajaxPrekid) {
			ajaxPrekid.abort();
		}
		ajaxPrekid = new AbortController();
		document.documentElement.classList.add('filter-ucitava');
		fetch(url, { credentials: 'same-origin', signal: ajaxPrekid.signal })
			.then(function (odgovor) {
				if (!odgovor.ok) {
					throw new Error('filteri');
				}
				return odgovor.text();
			})
			.then(function (html) {
				if (redni !== ajaxZahtjev) {
					return;
				}
				primijeniHtml(html, url, zatvoriSloj);
			})
			.catch(function (greska) {
				if ((greska && greska.name === 'AbortError') || redni !== ajaxZahtjev) {
					return;
				}
				fallback();
			})
			.finally(function () {
				if (redni === ajaxZahtjev) {
					document.documentElement.classList.remove('filter-ucitava');
				}
			});
	}

	function primijeniAjax(obrazac, zatvoriSloj) {
		dohvatiFilter(urlIzObrasca(obrazac), zatvoriSloj, function () {
			obrazac.submit();
		});
	}

	function osvjeziHistogram(okvir) {
		var od = okvir.querySelector('[data-filter-klizac-od]');
		var kraj = okvir.querySelector('[data-filter-klizac-do]');
		var min = Number(okvir.getAttribute('data-min') || 0);
		var max = Number(okvir.getAttribute('data-max') || 0);
		if (!od || !kraj || max <= min) {
			return;
		}
		var sirina = (max - min) / 8;
		okvir.querySelectorAll('[data-filter-stupac]').forEach(function (stupac) {
			var i = Number(stupac.getAttribute('data-filter-stupac') || 0);
			var pocetak = min + i * sirina;
			var zavrsetak = i === 7 ? max : min + (i + 1) * sirina;
			var aktivan = zavrsetak >= Number(od.value) && pocetak <= Number(kraj.value);
			stupac.classList.toggle('filter-cijena__stupac--izvan', !aktivan);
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
			osvjeziHistogram(okvir);
		}

		function izPolja() {
			var a = poljeOd.value === '' ? Number(od.min) : Number(poljeOd.value);
			var b = poljeDo.value === '' ? Number(kraj.max) : Number(poljeDo.value);
			if (a > b) {
				var zamjena = a;
				a = b;
				b = zamjena;
			}
			od.value = String(a);
			kraj.value = String(b);
			poljeOd.value = poljeOd.value === '' ? '' : String(a);
			poljeDo.value = poljeDo.value === '' ? '' : String(b);
			osvjeziHistogram(okvir);
		}

		function ocistiBrzi() {
			var obrazac = okvir.closest('form');
			if (!obrazac) {
				return;
			}
			obrazac.querySelectorAll('input[name="cijena_raspon[]"]').forEach(function (polje) {
				polje.checked = false;
			});
		}

		od.addEventListener('input', function () {
			izKlizaca(od);
			ocistiBrzi();
		});
		kraj.addEventListener('input', function () {
			izKlizaca(kraj);
			ocistiBrzi();
		});
		poljeOd.addEventListener('change', function () {
			izPolja();
			ocistiBrzi();
		});
		poljeDo.addEventListener('change', function () {
			izPolja();
			ocistiBrzi();
		});
		function primijeniKlizac(izvor) {
			izKlizaca(izvor);
			ocistiBrzi();
			var obrazac = okvir.closest('form');
			if (obrazac && obrazac.getAttribute('data-filter-obrazac') === 'desktop') {
				primijeniAjax(obrazac, false);
			} else {
				osvjeziBroj();
			}
		}
		od.addEventListener('change', function () {
			primijeniKlizac(od);
		});
		kraj.addEventListener('change', function () {
			primijeniKlizac(kraj);
		});
		osvjeziHistogram(okvir);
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
				var otvoreno = skupina.classList.toggle('filter-skupina--sve');
				var natpis = gumbVise.querySelector('span');
				var ukupno = gumbVise.getAttribute('data-filter-vise-ukupno') || '';
				if (natpis) {
					natpis.textContent = otvoreno ? 'Prikaži manje' : 'Prikaži sve (' + ukupno + ')';
				}
			});
		});

		korijen.querySelectorAll('[data-filter-trazi]').forEach(function (polje) {
			polje.addEventListener('input', function () {
				primijeniPretragu(polje);
			});
		});
	}

	function osvjeziSazetke(obrazac) {
		obrazac.querySelectorAll('[data-filter-skupina]').forEach(function (skupina) {
			var sazetak = skupina.querySelector('[data-filter-sazetak]');
			if (!sazetak) {
				return;
			}
			var nazivi = [];
			skupina.querySelectorAll('input[type="checkbox"]:checked, input[type="radio"]:checked').forEach(function (polje) {
				var redak = polje.closest('[data-filter-redak]');
				var natpis = redak ? redak.querySelector('.filter-redak__natpis') : null;
				if (natpis && natpis.textContent.trim()) {
					nazivi.push(natpis.textContent.trim());
				}
			});
			var od = skupina.querySelector('[data-filter-od]');
			var kraj = skupina.querySelector('[data-filter-do]');
			if (od && od.value && kraj && kraj.value) {
				nazivi.push(od.value + ' - ' + kraj.value);
			} else if (od && od.value) {
				nazivi.push('Od ' + od.value);
			} else if (kraj && kraj.value) {
				nazivi.push('Do ' + kraj.value);
			}
			sazetak.textContent = '';
			if (!nazivi.length) {
				sazetak.classList.remove('filter-skupina__sazetak--odabrano');
				sazetak.textContent = sazetak.getAttribute('data-filter-placeholder') || '';
				return;
			}
			sazetak.classList.add('filter-skupina__sazetak--odabrano');
			var oznaka = document.createElement('span');
			oznaka.className = 'filter-skupina__odabrano';
			oznaka.textContent = (sazetak.getAttribute('data-filter-odabrano') || 'Odabrano (%d):').replace('%d', String(nazivi.length));
			var vrijednosti = document.createElement('span');
			vrijednosti.className = 'filter-skupina__vrijednosti';
			vrijednosti.textContent = nazivi.join(', ');
			sazetak.appendChild(oznaka);
			sazetak.appendChild(vrijednosti);
		});
	}

	function ponistiObrazac(obrazac) {
		obrazac.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach(function (polje) {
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
			osvjeziHistogram(okvir);
		});
		obrazac.querySelectorAll('[data-filter-trazi]').forEach(function (polje) {
			polje.value = '';
			primijeniPretragu(polje);
		});
		osvjeziSazetke(obrazac);
	}

	function poveziSloj() {
		gumb = document.querySelector('[data-filter-gumb]');
		sloj = document.querySelector('[data-filter-sloj]');
		if (!sloj) {
			return;
		}
		sloj.querySelectorAll('[data-filter-zatvori]').forEach(function (element) {
			element.addEventListener('click', zatvori);
		});
	}

	function poveziObrasce() {
		mobilni = document.querySelector('[data-filter-obrazac="mobilni"]');
		desktop = document.querySelector('[data-filter-obrazac="desktop"]');

		if (mobilni) {
			poveziKlizace(mobilni);
			poveziSkupine(mobilni);
			mobilni.addEventListener('submit', function (dogadaj) {
				mobilni.querySelectorAll('input[type="number"]').forEach(function (polje) {
					if (polje.value === '') {
						polje.disabled = true;
					}
				});
				dogadaj.preventDefault();
				primijeniAjax(mobilni, true);
			});
			mobilni.addEventListener('change', function (dogadaj) {
				if (dogadaj.target && dogadaj.target.name === 'cijena_raspon[]') {
					mobilni.querySelectorAll('[data-filter-od], [data-filter-do]').forEach(function (polje) {
						polje.value = '';
					});
				}
				osvjeziSazetke(mobilni);
				osvjeziBroj();
			});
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
				if (dogadaj.target && dogadaj.target.name === 'cijena_raspon[]') {
					desktop.querySelectorAll('[data-filter-od], [data-filter-do]').forEach(function (polje) {
						polje.value = '';
					});
				}
				desktop.querySelectorAll('input[type="number"]').forEach(function (polje) {
					if (polje.value === '') {
						polje.disabled = true;
					}
				});
				primijeniAjax(desktop, false);
			});
			desktop.addEventListener('submit', function (dogadaj) {
				dogadaj.preventDefault();
				primijeniAjax(desktop, false);
			});
		}
	}

	function poveziSve() {
		poveziSloj();
		poveziObrasce();
	}

	document.addEventListener('click', function (dogadaj) {
		if (dogadaj.target.closest('[data-filter-gumb]')) {
			otvori();
			return;
		}
		var cip = dogadaj.target.closest('.filter-cip, .filter-ocisti');
		if (!cip || cip.tagName !== 'A' || !cip.href) {
			return;
		}
		if (dogadaj.metaKey || dogadaj.ctrlKey || dogadaj.shiftKey || dogadaj.altKey) {
			return;
		}
		dogadaj.preventDefault();
		var obrazac = document.querySelector('[data-filter-obrazac="desktop"]') || document.querySelector('[data-filter-obrazac="mobilni"]');
		if (!obrazac) {
			window.location.href = cip.href;
			return;
		}
		dohvatiFilter(cip.href, false, function () {
			window.location.href = cip.href;
		});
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

	window.addEventListener('popstate', function () {
		window.location.reload();
	});

	poveziSve();
})();
