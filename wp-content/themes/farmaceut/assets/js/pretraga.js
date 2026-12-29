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
	var prijedloziOkvir = sloj.querySelector('[data-pretraga-prijedlozi]');
	var sve = sloj.querySelector('[data-pretraga-sve]');
	var nema = sloj.querySelector('[data-pretraga-nema]');
	var popularnePrazno = sloj.querySelector('[data-pretraga-popularne-prazno]');
	var najava = sloj.querySelector('[data-pretraga-najava]');
	var natragKartice = sloj.querySelector('[data-pretraga-natrag]');
	var naprijedKartice = sloj.querySelector('[data-pretraga-naprijed]');
	var polja = document.querySelectorAll('[data-pretraga-polje]');
	var kljuc = 'farmaceut_nedavne_pretrage';
	var prijedloziUrl = (window.farmaceutPretraga && window.farmaceutPretraga.prijedlozi) || '';
	var zadnjiOkidac = null;
	var zanemariFokus = false;
	var zahtjev = 0;
	var prekid = null;
	var kasnjenje = null;
	var upravoOtvoreno = false;
	var aktivniIndeks = -1;
	var pomakKartica = 0;

	function jeDesktop() {
		return window.matchMedia('(width >= 1024px)').matches;
	}

	function aktivnoPolje() {
		if (jeDesktop() && zadnjiOkidac) {
			return zadnjiOkidac;
		}
		return overlayPolje;
	}

	function procitajNedavne() {
		try {
			var spremljeno = JSON.parse(window.localStorage.getItem(kljuc) || '[]');
			return Array.isArray(spremljeno) ? spremljeno.filter(function (stavka) { return typeof stavka === 'string' && stavka; }) : [];
		} catch {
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

	function postaviCombobox(otvoren) {
		var polje = aktivnoPolje();
		Array.prototype.forEach.call(polja, function (unos) {
			unos.setAttribute('role', 'combobox');
			unos.setAttribute('aria-autocomplete', 'list');
			unos.setAttribute('aria-controls', 'pretraga-pojmovi');
			unos.setAttribute('aria-expanded', otvoren && unos === polje ? 'true' : 'false');
		});
		overlayPolje.setAttribute('aria-expanded', otvoren && polje === overlayPolje ? 'true' : 'false');
		if (!otvoren) {
			polje.removeAttribute('aria-activedescendant');
		}
	}

	function pokaziFokus() {
		fokus.hidden = false;
		tipkanje.hidden = true;
		aktivniIndeks = -1;
		crtajNedavne();
		postaviCombobox(false);
		if (najava) {
			najava.textContent = '';
		}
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
		if (pocetni.trim().length >= 2) {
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

	function prekiniTrazenje() {
		window.clearTimeout(kasnjenje);
		kasnjenje = null;
		zahtjev += 1;
		if (prekid) {
			prekid.abort();
			prekid = null;
		}
	}

	function zatvori(vratiFokus) {
		prekiniTrazenje();
		sinkronizirajPolja(overlayPolje.value);
		sloj.hidden = true;
		document.body.classList.remove('pretraga-otvorena');
		postaviCombobox(false);
		if (false !== vratiFokus && zadnjiOkidac) {
			zanemariFokus = true;
			zadnjiOkidac.focus();
			window.setTimeout(function () {
				zanemariFokus = false;
			}, 0);
		}
	}

	function bezDijakritika(tekst) {
		return (tekst || '').toLocaleLowerCase('hr')
			.replace(/č/g, 'c')
			.replace(/ć/g, 'c')
			.replace(/š/g, 's')
			.replace(/ž/g, 'z')
			.replace(/đ/g, 'd');
	}

	function istakni(tekst, upit) {
		var omot = document.createDocumentFragment();
		var maliTekst = bezDijakritika(tekst);
		var maliUpit = bezDijakritika(upit);
		if (maliUpit && maliTekst.indexOf(maliUpit) === 0) {
			var pocetak = document.createElement('span');
			pocetak.textContent = tekst.slice(0, upit.length);
			var ostatak = document.createElement('strong');
			ostatak.textContent = tekst.slice(upit.length);
			omot.appendChild(pocetak);
			omot.appendChild(ostatak);
			return omot;
		}
		omot.appendChild(document.createTextNode(tekst));
		return omot;
	}

	function opcije() {
		return Array.prototype.slice.call(pojmoviPopis.querySelectorAll('[role="option"]'));
	}

	function oznaci(indeks) {
		var stavke = opcije();
		aktivniIndeks = indeks;
		stavke.forEach(function (stavka, i) {
			stavka.setAttribute('aria-selected', i === indeks ? 'true' : 'false');
			stavka.classList.toggle('pretraga-pojam--aktivan', i === indeks);
		});
		var polje = aktivnoPolje();
		if (indeks >= 0 && stavke[indeks]) {
			polje.setAttribute('aria-activedescendant', stavke[indeks].id);
			stavke[indeks].scrollIntoView({ block: 'nearest' });
		} else {
			polje.removeAttribute('aria-activedescendant');
		}
	}

	function crtajPojmove(pojmovi, upit) {
		pojmoviPopis.replaceChildren();
		(pojmovi || []).forEach(function (pojam, indeks) {
			var stavka = document.createElement('li');
			stavka.className = 'pretraga-pojam';
			stavka.setAttribute('role', 'option');
			stavka.id = 'pretraga-opcija-' + String(indeks);
			stavka.setAttribute('aria-selected', 'false');
			var veza = document.createElement('a');
			veza.className = 'pretraga-pojam__veza';
			veza.href = pojam.url;
			veza.tabIndex = -1;
			veza.appendChild(ikona('lupa'));
			var tekst = document.createElement('span');
			tekst.className = 'pretraga-pojam__tekst';
			var naziv = document.createElement('span');
			naziv.appendChild(istakni(pojam.tekst, upit));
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
		aktivniIndeks = -1;
		postaviCombobox(true);
	}

	function osvjeziStrelice() {
		var kartice = proizvodiPopis.children.length;
		var treba = jeDesktop() && kartice > 3;
		var prva = proizvodiPopis.children[0];
		var razmak = parseFloat(window.getComputedStyle(proizvodiPopis).columnGap || window.getComputedStyle(proizvodiPopis).gap) || 0;
		var korak = prva ? prva.getBoundingClientRect().width + razmak : 0;
		if (natragKartice) {
			natragKartice.hidden = !treba || pomakKartica <= 0;
		}
		if (naprijedKartice) {
			naprijedKartice.hidden = !treba || pomakKartica >= kartice - 3;
		}
		proizvodiPopis.scrollTo({ left: pomakKartica * korak, behavior: 'smooth' });
	}

	function crtajProizvode(proizvodi) {
		proizvodiPopis.replaceChildren();
		pomakKartica = 0;
		(proizvodi || []).forEach(function (proizvod) {
			var stavka = document.createElement('li');
			stavka.className = 'pretraga-prijedlozi__stavka';
			if (proizvod.html) {
				stavka.innerHTML = proizvod.html;
			} else {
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
			}
			proizvodiPopis.appendChild(stavka);
		});
		if (prijedloziOkvir) {
			prijedloziOkvir.hidden = !proizvodi || proizvodi.length === 0;
		}
		osvjeziStrelice();
	}

	function najavi(broj) {
		if (!najava) {
			return;
		}
		var predlozak = (window.farmaceutPretraga && window.farmaceutPretraga.broj) || 'Pronađeno %d rezultata.';
		najava.textContent = predlozak.replace('%d', String(broj));
	}

	function pokaziNema(pojam) {
		var predlozak = (window.farmaceutPretraga && window.farmaceutPretraga.nema) || 'Nema rezultata za \'%s\'. Pokušaj s drugim pojmom.';
		if (nema) {
			nema.hidden = false;
			nema.textContent = predlozak.replace('%s', pojam);
		}
		if (popularnePrazno) {
			popularnePrazno.hidden = false;
		}
		if (sve) {
			sve.hidden = true;
		}
		if (prijedloziOkvir) {
			prijedloziOkvir.hidden = true;
		}
		pojmoviPopis.replaceChildren();
	}

	function trazi(pojam) {
		pojam = (pojam || '').trim();
		ocisti.hidden = pojam === '';
		if (pojam.length < 2) {
			pokaziFokus();
			return;
		}
		fokus.hidden = true;
		tipkanje.hidden = false;
		if (nema) {
			nema.hidden = true;
		}
		if (popularnePrazno) {
			popularnePrazno.hidden = true;
		}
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
		fetch(prijedloziUrl + '?q=' + encodeURIComponent(pojam) + '&limit=6', { credentials: 'same-origin', signal: prekid.signal })
			.then(function (odgovor) { return odgovor.json(); })
			.then(function (podaci) {
				if (redni !== zahtjev) {
					return;
				}
				var broj = Number(podaci.broj || 0);
				if (!broj) {
					pokaziNema(pojam);
					najavi(0);
					return;
				}
				crtajPojmove(podaci.pojmovi || [], pojam);
				crtajProizvode(podaci.proizvodi || []);
				if (sve) {
					sve.hidden = false;
					if (podaci.sve) {
						sve.href = podaci.sve;
					}
				}
				najavi(broj);
			})
			.catch(function (greska) {
				if (greska && greska.name === 'AbortError') {
					return;
				}
			});
	}

	function naUnos(vrijednost) {
		sinkronizirajPolja(vrijednost);
		window.clearTimeout(kasnjenje);
		kasnjenje = window.setTimeout(function () {
			trazi(vrijednost);
		}, 280);
	}

	Array.prototype.forEach.call(polja, function (polje) {
		polje.setAttribute('role', 'combobox');
		polje.setAttribute('aria-autocomplete', 'list');
		polje.setAttribute('aria-controls', 'pretraga-pojmovi');
		polje.setAttribute('aria-expanded', 'false');
		polje.addEventListener('focus', function () {
			otvori(polje);
		});
		polje.addEventListener('click', function () {
			if (sloj.hidden) {
				otvori(polje);
			}
		});
		polje.addEventListener('input', function () {
			if (sloj.hidden) {
				otvori(polje);
			}
			overlayPolje.value = polje.value;
			naUnos(polje.value);
		});
		polje.form.addEventListener('submit', function () {
			zapamti(polje.value);
		});
	});

	overlayPolje.addEventListener('input', function () {
		naUnos(overlayPolje.value);
	});

	overlayObrazac.addEventListener('submit', function () {
		zapamti(overlayPolje.value);
	});

	ocisti.addEventListener('click', function () {
		prekiniTrazenje();
		sinkronizirajPolja('');
		overlayPolje.focus();
		pokaziFokus();
		ocisti.hidden = true;
	});

	sloj.addEventListener('click', function (dogadaj) {
		var cip = dogadaj.target.closest('.pretraga-popularne__cip');
		if (cip) {
			zapamti(cip.textContent);
		}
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

	if (natragKartice) {
		natragKartice.addEventListener('click', function () {
			pomakKartica = Math.max(0, pomakKartica - 1);
			osvjeziStrelice();
		});
	}
	if (naprijedKartice) {
		naprijedKartice.addEventListener('click', function () {
			pomakKartica = Math.min(Math.max(0, proizvodiPopis.children.length - 3), pomakKartica + 1);
			osvjeziStrelice();
		});
	}

	document.addEventListener('keydown', function (dogadaj) {
		if (sloj.hidden) {
			return;
		}
		if (dogadaj.key === 'Escape') {
			if (document.querySelector('[data-preklop]:not([hidden]), [data-preklop-toast]:not([hidden])')) {
				return;
			}
			dogadaj.stopImmediatePropagation();
			zatvori();
			return;
		}
		if (tipkanje.hidden) {
			return;
		}
		var stavke = opcije();
		if (dogadaj.key === 'ArrowDown' && stavke.length) {
			dogadaj.preventDefault();
			oznaci(aktivniIndeks + 1 >= stavke.length ? 0 : aktivniIndeks + 1);
			return;
		}
		if (dogadaj.key === 'ArrowUp' && stavke.length) {
			dogadaj.preventDefault();
			oznaci(aktivniIndeks <= 0 ? stavke.length - 1 : aktivniIndeks - 1);
			return;
		}
		if (dogadaj.key === 'Enter' && aktivniIndeks >= 0 && stavke[aktivniIndeks]) {
			var veza = stavke[aktivniIndeks].querySelector('a');
			if (veza) {
				dogadaj.preventDefault();
				zapamti(overlayPolje.value);
				window.location.href = veza.href;
			}
		}
	}, true);

	document.addEventListener('click', function (dogadaj) {
		if (sloj.hidden || !jeDesktop() || upravoOtvoreno) {
			return;
		}
		var cilj = dogadaj.target;
		if (!(cilj instanceof Element)) {
			return;
		}
		if (sloj.contains(cilj) || cilj.closest('.zaglavlje-pretraga') || cilj.closest('[data-preklop], [data-preklop-toast]')) {
			return;
		}
		zatvori(false);
	});

	window.addEventListener('resize', function () {
		if (!sloj.hidden) {
			postaviOkvir();
			osvjeziStrelice();
		}
	});
})();
