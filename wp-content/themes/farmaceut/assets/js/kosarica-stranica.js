(function () {
	'use strict';

	var tekst = window.farmaceutKosaricaStranica || {};
	var preklop = window.farmaceutPreklop || null;
	var korijen = document.querySelector('[data-kosarica]');
	var cekanja = {};
	var cekanjaKolicine = {};
	var pickerKljuc = '';
	var redni = 0;
	var uToku = 0;
	var krajZahtjeva = Promise.resolve();
	var toastKupona = '';

	function promoDijalogOtvoren() {
		var promo = document.querySelector('[data-promo-kod]');
		return Boolean(promo && !promo.hidden);
	}

	function jeZahtjevKupona(url) {
		return url === tekst.kupon || url === tekst.bezKupona;
	}

	function toastElement() {
		return document.querySelector('[data-preklop-toast]');
	}

	function zaboraviToastKupona() {
		var toast = toastElement();
		toastKupona = '';
		if (toast) {
			toast.removeAttribute('data-toast-kupon');
		}
	}

	function zapamtiToastKupona(poruka) {
		var toast = toastElement();
		toastKupona = poruka || '';
		if (toast && toastKupona) {
			toast.setAttribute('data-toast-kupon', toastKupona);
		}
	}

	function pokaziToastKosarice(poruka, greska) {
		zaboraviToastKupona();
		if (preklop && poruka) {
			preklop.toast(poruka, greska);
		}
	}

	function zatvoriToastKupona() {
		var toast = toastElement();
		var oznaka = toast ? toast.getAttribute('data-toast-kupon') || '' : '';
		var natpis = toast && !toast.hidden ? toast.querySelector('[data-preklop-toast-tekst]') : null;
		if (toast && !toast.hidden && toastKupona && oznaka === toastKupona && natpis && natpis.textContent === toastKupona && preklop && typeof preklop.zatvoriToast === 'function') {
			preklop.zatvoriToast();
		}
		zaboraviToastKupona();
	}

	function oznaciBlagajnu(zauzeto) {
		document.querySelectorAll('[data-kosarica-blagajna]').forEach(function (veza) {
			if (zauzeto) {
				veza.setAttribute('aria-disabled', 'true');
			} else {
				veza.removeAttribute('aria-disabled');
			}
		});
	}

	function imaCekanje() {
		return Object.keys(cekanja).length > 0;
	}

	function pokaziObavijesti(podaciOdgovora) {
		if (!preklop || !podaciOdgovora) {
			return;
		}
		var popis = podaciOdgovora.obavijesti || [];
		popis.forEach(function (stavka) {
			if (stavka && stavka.tekst && stavka.tekst !== podaciOdgovora.poruka) {
				pokaziToastKosarice(stavka.tekst, stavka.tip === 'error');
			}
		});
	}

	function porukaJeNaStranici(poruka) {
		var blok = document.querySelector('[data-kosarica-obavijesti-wc]');
		return Boolean(blok && poruka && blok.textContent.indexOf(poruka) !== -1);
	}

	function osvjeziKontrole(stavka, kolicina) {
		if (!stavka) {
			return;
		}
		var min = parseInt(stavka.getAttribute('data-min') || '1', 10);
		var max = parseInt(stavka.getAttribute('data-max') || '10', 10);
		var ukloni = stavka.querySelector('[data-kosarica-ukloni]');
		var manje = stavka.querySelector('[data-kosarica-manje]');
		var vise = stavka.querySelector('[data-kosarica-vise]');
		if (ukloni) {
			ukloni.hidden = kolicina > min;
		}
		if (manje) {
			manje.hidden = kolicina <= min;
		}
		if (vise) {
			vise.disabled = kolicina >= max;
		}
	}

	function vratiKolicine() {
		document.querySelectorAll('[data-kosarica-stavka]').forEach(function (stavka) {
			var kolicina = stavka.getAttribute('data-kolicina') || '1';
			stavka.removeAttribute('data-kolicina-ceka');
			var vrijednost = stavka.querySelector('[data-kosarica-picker]');
			if (vrijednost) {
				vrijednost.textContent = kolicina;
			}
			osvjeziKontrole(stavka, parseInt(kolicina, 10));
		});
	}

	function otkaziCekanje(kljuc) {
		if (cekanja[kljuc]) {
			window.clearTimeout(cekanja[kljuc]);
			delete cekanja[kljuc];
		}
		delete cekanjaKolicine[kljuc];
	}

	function ajax(url, podaci) {
		var id = ++redni;
		var kuponZahtjev = jeZahtjevKupona(url);
		var tijelo = new URLSearchParams();
		tijelo.set('nonce', tekst.nonce || '');
		Object.keys(podaci).forEach(function (kljuc) {
			tijelo.set(kljuc, podaci[kljuc]);
		});
		if (korijen) {
			korijen.classList.add('kosarica-stranica--zauzeta');
		}
		uToku += 1;
		oznaciBlagajnu(true);
		var posao = fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: tijelo.toString(),
		})
			.then(function (odgovor) {
				return odgovor.json();
			})
			.then(function (podaciOdgovora) {
				if (id !== redni) {
					return podaciOdgovora;
				}
				if (!podaciOdgovora || !podaciOdgovora.uspjeh) {
					if (podaciOdgovora && podaciOdgovora.fragments) {
						primijeni(podaciOdgovora);
					} else {
						vratiKolicine();
					}
					if (preklop) {
						var greska = (podaciOdgovora && podaciOdgovora.poruka) || tekst.greska || '';
						if (greska && !porukaJeNaStranici(greska) && !promoDijalogOtvoren()) {
							if (kuponZahtjev) {
								preklop.toast(greska, true);
								zapamtiToastKupona(greska);
							} else {
								pokaziToastKosarice(greska, true);
							}
						}
					}
					if (!podaciOdgovora || !podaciOdgovora.fragments) {
						pokaziObavijesti(podaciOdgovora);
					}
					return podaciOdgovora;
				}
				primijeni(podaciOdgovora);
				if (podaciOdgovora.poruka && preklop && !porukaJeNaStranici(podaciOdgovora.poruka)) {
					if (kuponZahtjev) {
						preklop.toast(podaciOdgovora.poruka, false);
						zapamtiToastKupona(podaciOdgovora.poruka);
					} else {
						pokaziToastKosarice(podaciOdgovora.poruka, false);
					}
				}
				return podaciOdgovora;
			})
			.catch(function () {
				if (id === redni) {
					vratiKolicine();
					if (preklop && !(kuponZahtjev && promoDijalogOtvoren())) {
						if (kuponZahtjev) {
							preklop.toast(tekst.greska || '', true);
							zapamtiToastKupona(tekst.greska || '');
						} else {
							pokaziToastKosarice(tekst.greska || '', true);
						}
					}
				}
				return { uspjeh: false };
			})
			.finally(function () {
				uToku -= 1;
				if (uToku > 0) {
					return;
				}
				uToku = 0;
				var trenutni = document.querySelector('[data-kosarica]');
				if (trenutni) {
					trenutni.classList.remove('kosarica-stranica--zauzeta');
				}
				oznaciBlagajnu(false);
			});
		krajZahtjeva = krajZahtjeva.then(
			function () {
				return posao;
			},
			function () {
				return posao;
			}
		);
		return posao;
	}

	function primijeni(podaci) {
		if (!podaci || !podaci.fragments) {
			return;
		}
		Object.keys(podaci.fragments).forEach(function (selektor) {
			document.querySelectorAll(selektor).forEach(function (cvor) {
				var omot = document.createElement('div');
				omot.innerHTML = podaci.fragments[selektor];
				var zamjena = omot.querySelector(selektor) || omot.firstElementChild;
				if (zamjena) {
					cvor.replaceWith(zamjena);
				}
			});
		});
		korijen = document.querySelector('[data-kosarica]');
		if (podaci.prazna) {
			window.location.reload();
		}
		osvjeziPromo(podaci.kupon || '');
		var detalji = document.querySelector('[data-kosarica-detalji-sadrzaj]');
		var sazetak = document.querySelector('[data-kosarica-sazetak]');
		if (detalji && sazetak) {
			detalji.innerHTML = sazetak.innerHTML;
		}
	}

	function osvjeziPromo(kod) {
		var unos = document.querySelector('[data-promo-unos]');
		var uspjeh = document.querySelector('[data-promo-uspjeh]');
		var natpis = document.querySelector('[data-promo-kod-tekst]');
		if (!unos || !uspjeh) {
			return;
		}
		unos.hidden = Boolean(kod);
		uspjeh.hidden = !kod;
		if (natpis) {
			natpis.textContent = String(kod).toUpperCase();
		}
	}

	function stavkaIz(cvor) {
		return cvor ? cvor.closest('[data-kosarica-stavka]') : null;
	}

	function trenutnaKolicina(stavka) {
		return parseInt(stavka.getAttribute('data-kolicina-ceka') || stavka.getAttribute('data-kolicina') || '1', 10);
	}

	function posaljiKolicinu(kljuc, kolicina) {
		return ajax(tekst.kolicina, {
			kljuc: kljuc,
			kolicina: String(kolicina),
		});
	}

	function postaviKolicinu(stavka, kolicina) {
		if (!stavka) {
			return;
		}
		var kljuc = stavka.getAttribute('data-kljuc') || '';
		var min = parseInt(stavka.getAttribute('data-min') || '1', 10);
		var max = parseInt(stavka.getAttribute('data-max') || '10', 10);
		var sljedeca = Math.max(min, Math.min(max, kolicina));
		stavka.setAttribute('data-kolicina-ceka', String(sljedeca));
		var vrijednost = stavka.querySelector('[data-kosarica-picker]');
		if (vrijednost) {
			vrijednost.textContent = String(sljedeca);
		}
		osvjeziKontrole(stavka, sljedeca);
		cekanjaKolicine[kljuc] = sljedeca;
		window.clearTimeout(cekanja[kljuc]);
		cekanja[kljuc] = window.setTimeout(function () {
			delete cekanja[kljuc];
			var kol = cekanjaKolicine[kljuc];
			delete cekanjaKolicine[kljuc];
			posaljiKolicinu(kljuc, kol);
		}, 250);
	}

	function isprazniCekanja() {
		var poslovi = [];
		Object.keys(cekanja).forEach(function (kljuc) {
			window.clearTimeout(cekanja[kljuc]);
			delete cekanja[kljuc];
			var kol = cekanjaKolicine[kljuc];
			delete cekanjaKolicine[kljuc];
			if (kol) {
				poslovi.push(posaljiKolicinu(kljuc, kol));
			}
		});
		return Promise.all(poslovi);
	}

	function otvoriPicker(stavka) {
		var popup = document.querySelector('[data-kosarica-picker-popup]');
		var popis = document.querySelector('[data-kosarica-picker-popis]');
		if (!popup || !popis || !stavka || !preklop) {
			return;
		}
		pickerKljuc = stavka.getAttribute('data-kljuc') || '';
		var min = parseInt(stavka.getAttribute('data-min') || '1', 10);
		var max = parseInt(stavka.getAttribute('data-max') || '10', 10);
		var trenutna = trenutnaKolicina(stavka);
		popis.replaceChildren();
		for (var i = min; i <= max; i += 1) {
			var red = document.createElement('button');
			red.type = 'button';
			red.className = 'kosarica-picker__red';
			red.setAttribute('role', 'option');
			red.setAttribute('data-kosarica-picker-opcija', String(i));
			red.setAttribute('aria-selected', i === trenutna ? 'true' : 'false');
			red.textContent = String(i);
			popis.appendChild(red);
		}
		preklop.otvori(popup, stavka.querySelector('[data-kosarica-picker]'));
	}

	document.addEventListener('click', function (dogadaj) {
		var cilj = dogadaj.target;
		if (!(cilj instanceof Element)) {
			return;
		}
		var blagajna = cilj.closest('[data-kosarica-blagajna]');
		if (blagajna && (imaCekanje() || uToku > 0 || blagajna.getAttribute('aria-disabled') === 'true')) {
			dogadaj.preventDefault();
			var odrediste = blagajna.href;
			isprazniCekanja()
				.then(function (ishodi) {
					var neuspjeh = (ishodi || []).some(function (podaci) {
						return !podaci || !podaci.uspjeh;
					});
					if (neuspjeh) {
						return { uspjeh: false };
					}
					return krajZahtjeva;
				})
				.then(function (zadnji) {
					if (!zadnji || zadnji.uspjeh === false) {
						return;
					}
					if (imaCekanje() || uToku > 0) {
						return;
					}
					window.location.href = odrediste;
				});
			return;
		}
		var stavka = stavkaIz(cilj);
		if (cilj.closest('[data-kosarica-isprazni]')) {
			var prazni = document.querySelector('[data-ukloni-kosaricu]');
			if (preklop && prazni) {
				preklop.otvori(prazni, cilj.closest('[data-kosarica-isprazni]'));
			}
			return;
		}
		if (cilj.closest('[data-kosarica-isprazni-potvrda]')) {
			Object.keys(cekanja).forEach(otkaziCekanje);
			ajax(tekst.isprazni, {});
			if (preklop) {
				preklop.zatvori(document.querySelector('[data-ukloni-kosaricu]'));
			}
			return;
		}
		if (cilj.closest('[data-kosarica-callout]')) {
			var callout = document.querySelector('[data-kosarica-callout-popup]');
			if (preklop && callout) {
				preklop.otvori(callout, cilj.closest('[data-kosarica-callout]'));
			}
			return;
		}
		if (cilj.closest('[data-kosarica-detalji]')) {
			var detalji = document.querySelector('[data-kosarica-detalji-popup]');
			if (preklop && detalji) {
				preklop.otvori(detalji, cilj.closest('[data-kosarica-detalji]'));
			}
			return;
		}
		if (cilj.closest('[data-kosarica-kupon-otvori]')) {
			var promo = document.querySelector('[data-promo-kod]');
			if (preklop && promo) {
				preklop.otvori(promo, cilj.closest('[data-kosarica-kupon-otvori]'));
			}
			return;
		}
		if (cilj.closest('[data-promo-ukloni]')) {
			var kod = document.querySelector('[data-promo-kod-tekst]');
			ajax(tekst.bezKupona, { kupon: kod ? kod.textContent : '' });
			return;
		}
		if (cilj.closest('[data-kosarica-ukloni]') && stavka) {
			otkaziCekanje(stavka.getAttribute('data-kljuc') || '');
			ajax(tekst.ukloni, { kljuc: stavka.getAttribute('data-kljuc') || '' });
			return;
		}
		if (cilj.closest('[data-kosarica-manje]') && stavka) {
			postaviKolicinu(stavka, trenutnaKolicina(stavka) - 1);
			return;
		}
		if (cilj.closest('[data-kosarica-vise]') && stavka) {
			postaviKolicinu(stavka, trenutnaKolicina(stavka) + 1);
			return;
		}
		if (cilj.closest('[data-kosarica-picker]') && stavka) {
			otvoriPicker(stavka);
			return;
		}
		var opcija = cilj.closest('[data-kosarica-picker-opcija]');
		if (opcija && pickerKljuc) {
			if (cekanja[pickerKljuc]) {
				window.clearTimeout(cekanja[pickerKljuc]);
				delete cekanja[pickerKljuc];
				delete cekanjaKolicine[pickerKljuc];
			}
			ajax(tekst.kolicina, {
				kljuc: pickerKljuc,
				kolicina: opcija.getAttribute('data-kosarica-picker-opcija') || '1',
			});
			if (preklop) {
				preklop.zatvori(document.querySelector('[data-kosarica-picker-popup]'));
			}
		}
	});

	var promoUToku = false;
	document.addEventListener('submit', function (dogadaj) {
		var forma = dogadaj.target;
		if (!(forma instanceof HTMLFormElement) || !forma.matches('[data-promo-forma]')) {
			return;
		}
		dogadaj.preventDefault();
		if (promoUToku) {
			return;
		}
		promoUToku = true;
		var polje = forma.querySelector('[name="kupon"]');
		var greska = document.querySelector('[data-promo-greska]');
		ajax(tekst.kupon, { kupon: polje ? polje.value : '' }).then(function (podaci) {
			promoUToku = false;
			if (podaci && podaci.uspjeh) {
				if (greska) {
					greska.hidden = true;
				}
				var uspjeh = document.querySelector('[data-promo-uspjeh]');
				if (uspjeh && !uspjeh.hidden) {
					zatvoriToastKupona();
				}
				return;
			}
			if (greska) {
				greska.hidden = false;
				greska.textContent = (podaci && podaci.poruka) || tekst.greska || '';
			}
		});
	});

	document.addEventListener('farmaceut-kosarica-varijacija', function (dogadaj) {
		var detalj = dogadaj.detail || {};
		ajax(tekst.varijacija, detalj);
	});
})();
