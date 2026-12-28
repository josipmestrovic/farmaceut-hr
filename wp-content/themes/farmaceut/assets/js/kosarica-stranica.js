(function () {
	'use strict';

	var tekst = window.farmaceutKosaricaStranica || {};
	var preklop = window.farmaceutPreklop || null;
	var korijen = document.querySelector('[data-kosarica]');
	var ceka = 0;
	var pickerKljuc = '';

	function ajax(url, podaci) {
		var tijelo = new URLSearchParams();
		tijelo.set('nonce', tekst.nonce || '');
		Object.keys(podaci).forEach(function (kljuc) {
			tijelo.set(kljuc, podaci[kljuc]);
		});
		if (korijen) {
			korijen.classList.add('kosarica-stranica--zauzeta');
		}
		document.querySelectorAll('[data-kosarica-blagajna]').forEach(function (veza) {
			veza.setAttribute('aria-disabled', 'true');
		});
		return fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: tijelo.toString(),
		})
			.then(function (odgovor) {
				return odgovor.json();
			})
			.then(function (podaciOdgovora) {
				if (!podaciOdgovora || !podaciOdgovora.uspjeh) {
					if (preklop) {
						preklop.toast((podaciOdgovora && podaciOdgovora.poruka) || tekst.greska || '', true);
					}
					return podaciOdgovora;
				}
				primijeni(podaciOdgovora);
				if (podaciOdgovora.poruka && preklop) {
					preklop.toast(podaciOdgovora.poruka, false);
				}
				return podaciOdgovora;
			})
			.catch(function () {
				if (preklop) {
					preklop.toast(tekst.greska || '', true);
				}
			})
			.finally(function () {
				var trenutni = document.querySelector('[data-kosarica]');
				if (trenutni) {
					trenutni.classList.remove('kosarica-stranica--zauzeta');
				}
			});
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

	function postaviKolicinu(stavka, kolicina) {
		if (!stavka) {
			return;
		}
		window.clearTimeout(ceka);
		ceka = window.setTimeout(function () {
			ajax(tekst.kolicina, {
				kljuc: stavka.getAttribute('data-kljuc') || '',
				kolicina: String(kolicina),
			});
		}, 250);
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
		var trenutna = parseInt(stavka.getAttribute('data-kolicina') || '1', 10);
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
		var stavka = stavkaIz(cilj);
		if (cilj.closest('[data-kosarica-isprazni]')) {
			var prazni = document.querySelector('[data-ukloni-kosaricu]');
			if (preklop && prazni) {
				preklop.otvori(prazni, cilj.closest('[data-kosarica-isprazni]'));
			}
			return;
		}
		if (cilj.closest('[data-kosarica-isprazni-potvrda]')) {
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
			ajax(tekst.ukloni, { kljuc: stavka.getAttribute('data-kljuc') || '' });
			return;
		}
		if (cilj.closest('[data-kosarica-manje]') && stavka) {
			postaviKolicinu(stavka, parseInt(stavka.getAttribute('data-kolicina') || '1', 10) - 1);
			return;
		}
		if (cilj.closest('[data-kosarica-vise]') && stavka) {
			postaviKolicinu(stavka, parseInt(stavka.getAttribute('data-kolicina') || '1', 10) + 1);
			return;
		}
		if (cilj.closest('[data-kosarica-picker]') && stavka) {
			otvoriPicker(stavka);
			return;
		}
		var opcija = cilj.closest('[data-kosarica-picker-opcija]');
		if (opcija && pickerKljuc) {
			ajax(tekst.kolicina, {
				kljuc: pickerKljuc,
				kolicina: opcija.getAttribute('data-kosarica-picker-opcija') || '1',
			});
			if (preklop) {
				preklop.zatvori(document.querySelector('[data-kosarica-picker-popup]'));
			}
		}
	});

	document.addEventListener('submit', function (dogadaj) {
		var forma = dogadaj.target;
		if (!(forma instanceof HTMLFormElement) || !forma.matches('[data-promo-forma]')) {
			return;
		}
		dogadaj.preventDefault();
		var polje = forma.querySelector('[name="kupon"]');
		var greska = document.querySelector('[data-promo-greska]');
		ajax(tekst.kupon, { kupon: polje ? polje.value : '' }).then(function (podaci) {
			if (podaci && podaci.uspjeh) {
				if (greska) {
					greska.hidden = true;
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
