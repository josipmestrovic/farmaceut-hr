(function () {
	var sloj = document.querySelector('[data-pretraga-sloj]');
	if (!sloj) {
		return;
	}

	var overlayPolje = sloj.querySelector('[data-pretraga-overlay-polje]');
	var overlayObrazac = sloj.querySelector('[data-pretraga-overlay-obrazac]');
	var ocisti = sloj.querySelector('[data-pretraga-ocisti]');
	var fokus = sloj.querySelector('[data-pretraga-fokus]');
	var tipkanje = sloj.querySelector('[data-pretraga-tipkanje]');
	var nedavneOkvir = sloj.querySelector('[data-pretraga-nedavne]');
	var nedavnePopis = sloj.querySelector('[data-pretraga-nedavne-popis]');
	var pojmoviPopis = sloj.querySelector('[data-pretraga-pojmovi]');
	var proizvodiPopis = sloj.querySelector('[data-pretraga-proizvodi]');
	var sve = sloj.querySelector('[data-pretraga-sve]');
	var polja = document.querySelectorAll('[data-pretraga-polje]');
	var kljuc = 'farmaceut_nedavne_pretrage';
	var prijedloziUrl = (window.farmaceutPretraga && window.farmaceutPretraga.prijedlozi) || '';
	var zadnjiOkidac = null;
	var zanemariFokus = false;
	var zahtjev = 0;
	var prekid = null;
	var kasnjenje = null;
	var upravoOtvoreno = false;

	function jeDesktop() {
		return window.matchMedia('(width >= 1024px)').matches;
	}

	function procitajNedavne() {
		try {
			var spremljeno = JSON.parse(window.localStorage.getItem(kljuc) || '[]');
			return Array.isArray(spremljeno) ? spremljeno.filter(function (stavka) { return typeof stavka === 'string' && stavka; }) : [];
		} catch (greska) {
			return [];
		}
	}

	function spremiNedavne(popis) {
		window.localStorage.setItem(kljuc, JSON.stringify(popis.slice(0, 6)));
	}

	function zapamti(pojam) {
		pojam = (pojam || '').trim();
		if (!pojam) {
			return;
		}
		var popis = procitajNedavne().filter(function (stavka) {
			return stavka.toLocaleLowerCase('hr') !== pojam.toLocaleLowerCase('hr');
		});
		popis.unshift(pojam);
		spremiNedavne(popis);
	}

	function urlPojma(pojam) {
		var url = new URL((window.farmaceutPretraga && window.farmaceutPretraga.rezultati) || '/', window.location.origin);
		url.searchParams.set('s', pojam);
		url.searchParams.set('post_type', 'product');
		return url.toString();
	}

	function ikona(ime) {
		var predlozak = document.querySelector('[data-pretraga-' + ime + ']');
		return predlozak ? predlozak.content.cloneNode(true) : document.createDocumentFragment();
	}

	function crtajNedavne() {
		var popis = procitajNedavne();
		nedavnePopis.replaceChildren();
		nedavneOkvir.hidden = popis.length === 0;
		popis.forEach(function (pojam) {
			var stavka = document.createElement('li');
			stavka.className = 'pretraga-nedavne__stavka';
			var veza = document.createElement('a');
			veza.className = 'pretraga-nedavne__veza';
			veza.href = urlPojma(pojam);
			veza.appendChild(ikona('sat'));
			var tekst = document.createElement('span');
			tekst.textContent = pojam;
			veza.appendChild(tekst);
			veza.addEventListener('click', function () {
				zapamti(pojam);
			});
			var brisi = document.createElement('button');
			brisi.type = 'button';
			brisi.className = 'pretraga-nedavne__izbrisi';
			brisi.textContent = 'Izbriši';
			brisi.addEventListener('click', function () {
				spremiNedavne(procitajNedavne().filter(function (stavkaPojma) {
					return stavkaPojma !== pojam;
				}));
				crtajNedavne();
			});
			stavka.appendChild(veza);
			stavka.appendChild(brisi);
			nedavnePopis.appendChild(stavka);
		});
	}

	function pokaziFokus() {
		fokus.hidden = false;
		tipkanje.hidden = true;
		crtajNedavne();
	}

	function postaviOkvir() {
		if (!jeDesktop() || !zadnjiOkidac) {
			sloj.style.removeProperty('--pretraga-vrh');
			sloj.style.removeProperty('--pretraga-lijevo');
			return;
		}
		var okvir = zadnjiOkidac.closest('.zaglavlje-pretraga') || zadnjiOkidac;
		var pravokutnik = okvir.getBoundingClientRect();
		sloj.style.setProperty('--pretraga-vrh', Math.round(pravokutnik.bottom + 8) + 'px');
		sloj.style.setProperty('--pretraga-lijevo', Math.round(pravokutnik.left) + 'px');
	}

	function otvori(okidac) {
		if (zanemariFokus) {
			return;
		}
		zadnjiOkidac = okidac || zadnjiOkidac;
		sloj.hidden = false;
		upravoOtvoreno = true;
		window.setTimeout(function () {
			upravoOtvoreno = false;
		}, 0);
		document.body.classList.add('pretraga-otvorena');
		postaviOkvir();
		var pocetni = '';
		if (okidac && okidac.value) {
			pocetni = okidac.value;
		}
		overlayPolje.value = pocetni;
		ocisti.hidden = pocetni === '';
		if (pocetni) {
			trazi(pocetni);
		} else {
			pokaziFokus();
		}
		window.setTimeout(function () {
			if (jeDesktop() && zadnjiOkidac) {
				zadnjiOkidac.focus();
			} else {
				overlayPolje.focus();
			}
		}, 0);
	}

	function sinkronizirajPolja(vrijednost) {
		overlayPolje.value = vrijednost;
		Array.prototype.forEach.call(polja, function (polje) {
			polje.value = vrijednost;
		});
	}

	function zatvori(vratiFokus) {
		sinkronizirajPolja(overlayPolje.value);
		sloj.hidden = true;
		document.body.classList.remove('pretraga-otvorena');
		if (false !== vratiFokus && zadnjiOkidac) {
			zanemariFokus = true;
			zadnjiOkidac.focus();
			window.setTimeout(function () {
				zanemariFokus = false;
			}, 0);
		}
	}

	function crtajPojmove(pojmovi) {
		pojmoviPopis.replaceChildren();
		(pojmovi || []).forEach(function (pojam) {
			var stavka = document.createElement('li');
			stavka.className = 'pretraga-pojam';
			var veza = document.createElement('a');
			veza.className = 'pretraga-pojam__veza';
			veza.href = pojam.url;
			veza.appendChild(ikona('lupa'));
			var tekst = document.createElement('span');
			tekst.className = 'pretraga-pojam__tekst';
			var naziv = document.createElement('span');
			naziv.textContent = pojam.tekst;
			tekst.appendChild(naziv);
			if (pojam.kategorija) {
				var kategorija = document.createElement('span');
				kategorija.className = 'pretraga-pojam__kategorija';
				kategorija.appendChild(document.createTextNode('U kategoriji '));
				var jako = document.createElement('strong');
				jako.textContent = pojam.kategorija;
				kategorija.appendChild(jako);
				tekst.appendChild(kategorija);
			}
			veza.appendChild(tekst);
			veza.addEventListener('click', function () {
				zapamti(pojam.tekst);
			});
			stavka.appendChild(veza);
			pojmoviPopis.appendChild(stavka);
		});
	}

	function crtajProizvode(proizvodi) {
		proizvodiPopis.replaceChildren();
		(proizvodi || []).forEach(function (proizvod) {
			var stavka = document.createElement('li');
			var veza = document.createElement('a');
			veza.className = 'pretraga-kartica';
			veza.href = proizvod.url;
			if (proizvod.slika) {
				var slika = document.createElement('img');
				slika.src = proizvod.slika;
				slika.alt = '';
				veza.appendChild(slika);
			}
			var tekst = document.createElement('span');
			var naziv = document.createElement('p');
			naziv.className = 'pretraga-kartica__naziv';
			naziv.textContent = proizvod.naziv;
			var cijena = document.createElement('p');
			cijena.className = 'pretraga-kartica__cijena';
			cijena.textContent = proizvod.cijena;
			tekst.appendChild(naziv);
			tekst.appendChild(cijena);
			veza.appendChild(tekst);
			stavka.appendChild(veza);
			proizvodiPopis.appendChild(stavka);
		});
	}

	function trazi(pojam) {
		pojam = (pojam || '').trim();
		ocisti.hidden = pojam === '';
		if (!pojam) {
			pokaziFokus();
			return;
		}
		fokus.hidden = true;
		tipkanje.hidden = false;
		if (sve) {
			sve.href = urlPojma(pojam);
		}
		if (!prijedloziUrl) {
			return;
		}
		var redni = ++zahtjev;
		if (prekid) {
			prekid.abort();
		}
		prekid = new AbortController();
		fetch(prijedloziUrl + '?q=' + encodeURIComponent(pojam), { credentials: 'same-origin', signal: prekid.signal })
			.then(function (odgovor) { return odgovor.json(); })
			.then(function (podaci) {
				if (redni !== zahtjev) {
					return;
				}
				crtajPojmove(podaci.pojmovi || []);
				crtajProizvode(podaci.proizvodi || []);
				if (sve && podaci.sve) {
					sve.href = podaci.sve;
				}
			})
			.catch(function (greska) {
				if (greska && greska.name === 'AbortError') {
					return;
				}
			});
	}

	Array.prototype.forEach.call(polja, function (polje) {
		polje.addEventListener('focus', function () {
			otvori(polje);
		});
		polje.addEventListener('input', function () {
			if (sloj.hidden) {
				otvori(polje);
			}
			overlayPolje.value = polje.value;
			window.clearTimeout(kasnjenje);
			kasnjenje = window.setTimeout(function () {
				trazi(polje.value);
			}, 180);
		});
		polje.form.addEventListener('submit', function () {
			zapamti(polje.value);
		});
	});

	overlayPolje.addEventListener('input', function () {
		Array.prototype.forEach.call(polja, function (polje) {
			polje.value = overlayPolje.value;
		});
		window.clearTimeout(kasnjenje);
		kasnjenje = window.setTimeout(function () {
			trazi(overlayPolje.value);
		}, 180);
	});

	overlayObrazac.addEventListener('submit', function () {
		zapamti(overlayPolje.value);
	});

	ocisti.addEventListener('click', function () {
		sinkronizirajPolja('');
		overlayPolje.focus();
		pokaziFokus();
		ocisti.hidden = true;
	});

	Array.prototype.forEach.call(sloj.querySelectorAll('.pretraga-popularne__cip'), function (veza) {
		veza.addEventListener('click', function () {
			zapamti(veza.textContent);
		});
	});

	if (sve) {
		sve.addEventListener('click', function () {
			zapamti(overlayPolje.value || (zadnjiOkidac && zadnjiOkidac.value) || '');
		});
	}

	sloj.querySelector('[data-pretraga-izbrisi-sve]').addEventListener('click', function () {
		spremiNedavne([]);
		crtajNedavne();
	});

	Array.prototype.forEach.call(sloj.querySelectorAll('[data-pretraga-zatvori]'), function (gumb) {
		gumb.addEventListener('click', zatvori);
	});

	document.addEventListener('keydown', function (dogadaj) {
		if (dogadaj.key === 'Escape' && !sloj.hidden) {
			zatvori();
		}
	});

	document.addEventListener('click', function (dogadaj) {
		if (sloj.hidden || !jeDesktop() || upravoOtvoreno) {
			return;
		}
		var cilj = dogadaj.target;
		if (!(cilj instanceof Element)) {
			return;
		}
		if (sloj.contains(cilj) || cilj.closest('.zaglavlje-pretraga')) {
			return;
		}
		zatvori(false);
	});

	window.addEventListener('resize', function () {
		if (!sloj.hidden) {
			postaviOkvir();
		}
	});
})();
