(function () {
	'use strict';

	var tekst = window.farmaceutKosarica || {};
	var popup = document.querySelector('[data-dodano]');
	var opcije = document.querySelector('[data-opcije-kartice]');
	var okidac = null;
	var opcijeStanje = null;
	var preklop = window.farmaceutPreklop || null;

	function ajaxUrl() {
		return tekst.ajax || '/?wc-ajax=farmaceut_dodaj';
	}

	function primijeniFragmente(fragmenti) {
		if (!fragmenti) {
			return;
		}
		Object.keys(fragmenti).forEach(function (selektor) {
			document.querySelectorAll(selektor).forEach(function (cvor) {
				var omot = document.createElement('div');
				omot.innerHTML = fragmenti[selektor];
				if (omot.firstElementChild) {
					cvor.replaceWith(omot.firstElementChild);
				}
			});
		});
		if (window.jQuery) {
			window.jQuery(document.body).trigger('wc_fragments_refreshed');
		}
	}

	function pokaziToast(poruka) {
		if (preklop && poruka) {
			preklop.toast(poruka, true);
		}
	}

	function otvoriDodano(gumb) {
		if (!popup || !preklop) {
			return;
		}
		okidac = gumb || okidac;
		preklop.otvori(popup, okidac);
	}

	function dodaj(tijelo, gumb) {
		if (gumb) {
			gumb.disabled = true;
		}
		return fetch(ajaxUrl(), {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: tijelo.toString(),
		})
			.then(function (odgovor) {
				return odgovor.json();
			})
			.then(function (podaci) {
				if (!podaci || podaci.error) {
					pokaziToast((podaci && podaci.poruka) || tekst.greska || '');
					return podaci;
				}
				primijeniFragmente(podaci.fragments);
				otvoriDodano(gumb);
				return podaci;
			})
			.catch(function () {
				pokaziToast(tekst.greska || '');
			})
			.finally(function () {
				if (gumb) {
					gumb.disabled = false;
				}
			});
	}

	function tijeloIzForme(forma) {
		var tijelo = new URLSearchParams();
		var kolicina = forma.querySelector('input.qty');
		var varijacija = forma.querySelector('input.variation_id');
		var proizvod = forma.querySelector('[name="add-to-cart"], [name="product_id"]');
		var id = varijacija && varijacija.value && varijacija.value !== '0' ? varijacija.value : (proizvod ? proizvod.value : '');
		tijelo.set('product_id', id);
		tijelo.set('quantity', kolicina ? kolicina.value : '1');
		forma.querySelectorAll('[name^="attribute_"]').forEach(function (polje) {
			if (polje.value) {
				tijelo.set(polje.name, polje.value);
			}
		});
		return tijelo;
	}

	function formaZaAjax(forma) {
		if (!forma || !forma.matches || !forma.matches('form.cart')) {
			return false;
		}
		if (forma.classList.contains('grouped_form') || forma.querySelector('[name^="quantity["]')) {
			return false;
		}
		return Boolean(forma.querySelector('.single_add_to_cart_button'));
	}

	function zatvoriOpcije() {
		if (preklop) {
			preklop.zatvori(opcije);
		}
	}

	function sveOdabrano() {
		if (!opcijeStanje || !opcijeStanje.grupe.length) {
			return false;
		}
		return opcijeStanje.grupe.every(function (grupa) {
			return Boolean(opcijeStanje.odabir['attribute_' + grupa.kljuc]);
		});
	}

	function varijacijaOdgovara(varijacija, samoTocno) {
		return opcijeStanje.grupe.every(function (grupa) {
			var kljuc = 'attribute_' + grupa.kljuc;
			var vrijednost = varijacija.atributi[kljuc] || '';
			if (samoTocno) {
				return vrijednost === opcijeStanje.odabir[kljuc];
			}
			return !vrijednost || vrijednost === opcijeStanje.odabir[kljuc];
		});
	}

	function odabranaVarijacija() {
		if (!sveOdabrano()) {
			return null;
		}
		var tocna = opcijeStanje.varijacije.find(function (varijacija) {
			return varijacijaOdgovara(varijacija, true);
		});
		if (tocna) {
			return tocna;
		}
		return opcijeStanje.varijacije.find(function (varijacija) {
			return varijacijaOdgovara(varijacija, false);
		}) || null;
	}

	function osvjeziOpcije() {
		if (!opcije || !opcijeStanje) {
			return;
		}
		var tijelo = opcije.querySelector('[data-opcije-kartice-tijelo]');
		if (!tijelo) {
			return;
		}
		var varijacija = odabranaVarijacija();
		if (varijacija) {
			var min = varijacija.min ? varijacija.min : 1;
			var max = varijacija.max ? varijacija.max : 10;
			opcijeStanje.kolicina = Math.max(min, Math.min(max, opcijeStanje.kolicina));
		}
		tijelo.querySelectorAll('[data-opcija-cip]').forEach(function (cip) {
			var kljuc = 'attribute_' + cip.getAttribute('data-atribut');
			var vrijednost = cip.getAttribute('data-vrijednost');
			var dostupna = opcijeStanje.varijacije.some(function (stavka) {
				var atribut = stavka.atributi[kljuc] || '';
				if (atribut && atribut !== vrijednost) {
					return false;
				}
				if (!stavka.dostupna) {
					return false;
				}
				return Object.keys(opcijeStanje.odabir).every(function (drugi) {
					if (drugi === kljuc || !opcijeStanje.odabir[drugi]) {
						return true;
					}
					var odabrano = stavka.atributi[drugi] || '';
					return !odabrano || odabrano === opcijeStanje.odabir[drugi];
				});
			});
			cip.disabled = !dostupna;
			cip.setAttribute('aria-pressed', opcijeStanje.odabir[kljuc] === vrijednost ? 'true' : 'false');
		});
		var ukupno = tijelo.querySelector('[data-opcija-ukupno]');
		var zaliha = tijelo.querySelector('[data-opcija-zaliha]');
		var omnibus = tijelo.querySelector('[data-opcija-omnibus]');
		var bazna = tijelo.querySelector('[data-opcija-bazna]');
		var broj = tijelo.querySelector('[data-opcija-kolicina]');
		if (ukupno) {
			var iznos = varijacija ? Number(varijacija.cijena) * opcijeStanje.kolicina : 0;
			ukupno.textContent = varijacija ? 'Ukupno: ' + new Intl.NumberFormat('hr-HR', { style: 'currency', currency: 'EUR' }).format(iznos) : '';
		}
		if (zaliha) {
			zaliha.textContent = varijacija ? varijacija.zaliha : '';
			zaliha.hidden = !varijacija || varijacija.stanje !== 'niska';
		}
		if (omnibus) {
			omnibus.textContent = varijacija && varijacija.omnibus ? 'Najniža cijena u zadnjih 30 dana: ' + varijacija.omnibus : '';
			omnibus.hidden = !varijacija || !varijacija.omnibus;
		}
		if (bazna) {
			bazna.textContent = varijacija && varijacija.bazna ? varijacija.bazna : '';
			bazna.hidden = !varijacija || !varijacija.bazna;
		}
		if (broj) {
			broj.textContent = String(opcijeStanje.kolicina);
		}
		var dodajGumb = tijelo.querySelector('[data-opcija-dodaj]');
		if (dodajGumb) {
			dodajGumb.disabled = !varijacija || !varijacija.dostupna;
		}
	}

	function otvoriOpcije(gumb) {
		if (!opcije) {
			return;
		}
		var podaci;
		try {
			podaci = JSON.parse(gumb.getAttribute('data-kartica-opcije-podaci') || '{}');
		} catch (greska) {
			podaci = {};
			void greska;
		}
		opcijeStanje = {
			grupe: podaci.grupe || [],
			varijacije: podaci.varijacije || [],
			odabir: {},
			kolicina: 1,
		};
		var tijelo = opcije.querySelector('[data-opcije-kartice-tijelo]');
		if (!tijelo) {
			return;
		}
		tijelo.replaceChildren();
		opcijeStanje.grupe.forEach(function (grupa) {
			var blok = document.createElement('div');
			blok.className = 'opcije-kartice__grupa';
			var oznaka = document.createElement('p');
			oznaka.className = 'opcije-kartice__oznaka';
			oznaka.textContent = grupa.oznaka + ':';
			var mreza = document.createElement('div');
			mreza.className = 'opcije-kartice__mreza';
			(grupa.opcije || []).forEach(function (opcija) {
				var cip = document.createElement('button');
				cip.type = 'button';
				cip.className = 'pdp-cip ' + (grupa.okus ? 'pdp-cip--okus' : 'pdp-cip--velicina');
				cip.setAttribute('data-opcija-cip', '');
				cip.setAttribute('data-atribut', grupa.kljuc);
				cip.setAttribute('data-vrijednost', opcija.vrijednost);
				cip.setAttribute('aria-pressed', 'false');
				if (grupa.okus && opcija.slika) {
					var slika = document.createElement('img');
					slika.className = 'pdp-cip__slika';
					slika.src = opcija.slika;
					slika.alt = '';
					cip.appendChild(slika);
				}
				var tekstCipa = document.createElement('span');
				tekstCipa.className = 'pdp-cip__tekst';
				tekstCipa.textContent = opcija.naziv;
				if (!grupa.okus && opcija.cijena) {
					var cijena = document.createElement('span');
					cijena.textContent = opcija.cijena;
					tekstCipa.appendChild(cijena);
				}
				if (!grupa.okus && opcija.jedinicna) {
					var jedinicna = document.createElement('span');
					jedinicna.textContent = opcija.jedinicna;
					tekstCipa.appendChild(jedinicna);
				}
				cip.appendChild(tekstCipa);
				mreza.appendChild(cip);
			});
			blok.appendChild(oznaka);
			blok.appendChild(mreza);
			tijelo.appendChild(blok);
		});
		var zaliha = document.createElement('p');
		zaliha.className = 'opcije-kartice__zaliha';
		zaliha.setAttribute('data-opcija-zaliha', '');
		zaliha.hidden = true;
		tijelo.appendChild(zaliha);
		var omnibus = document.createElement('p');
		omnibus.className = 'opcije-kartice__pomocna';
		omnibus.setAttribute('data-opcija-omnibus', '');
		omnibus.hidden = true;
		tijelo.appendChild(omnibus);
		var bazna = document.createElement('p');
		bazna.className = 'opcije-kartice__pomocna';
		bazna.setAttribute('data-opcija-bazna', '');
		bazna.hidden = true;
		tijelo.appendChild(bazna);
		var kupnja = document.createElement('div');
		kupnja.className = 'opcije-kartice__kupnja';
		var ukupno = document.createElement('p');
		ukupno.className = 'opcije-kartice__ukupno';
		ukupno.setAttribute('data-opcija-ukupno', '');
		var kolicina = document.createElement('div');
		kolicina.className = 'pdp-kolicina';
		var manje = document.createElement('button');
		manje.type = 'button';
		manje.className = 'pdp-kolicina__gumb';
		manje.setAttribute('data-opcija-manje', '');
		manje.setAttribute('aria-label', 'Smanji količinu');
		var minusIkona = document.querySelector('[data-opcija-minus]');
		if (minusIkona) {
			manje.appendChild(minusIkona.content.cloneNode(true));
		}
		var brojKolicine = document.createElement('span');
		brojKolicine.className = 'pdp-kolicina__vrijednost';
		brojKolicine.setAttribute('data-opcija-kolicina', '');
		brojKolicine.textContent = '1';
		var vise = document.createElement('button');
		vise.type = 'button';
		vise.className = 'pdp-kolicina__gumb';
		vise.setAttribute('data-opcija-vise', '');
		vise.setAttribute('aria-label', 'Povećaj količinu');
		var plusIkona = document.querySelector('[data-opcija-plus]');
		if (plusIkona) {
			vise.appendChild(plusIkona.content.cloneNode(true));
		}
		kolicina.appendChild(manje);
		kolicina.appendChild(brojKolicine);
		kolicina.appendChild(vise);
		kupnja.appendChild(ukupno);
		kupnja.appendChild(kolicina);
		tijelo.appendChild(kupnja);
		var dodajGumb = document.createElement('button');
		dodajGumb.type = 'button';
		dodajGumb.className = 'opcije-kartice__dodaj';
		dodajGumb.setAttribute('data-opcija-dodaj', '');
		dodajGumb.textContent = 'Dodaj u košaricu';
		tijelo.appendChild(dodajGumb);
		okidac = gumb;
		if (preklop) {
			preklop.otvori(opcije, gumb);
		}
		osvjeziOpcije();
	}

	document.addEventListener('click', function (dogadaj) {
		var dodajGumb = dogadaj.target.closest('[data-kartica-dodaj]');
		var opcijeGumb = dogadaj.target.closest('[data-kartica-opcije]');
		if (dodajGumb && !dodajGumb.disabled) {
			dogadaj.preventDefault();
			var tijelo = new URLSearchParams();
			tijelo.set('product_id', dodajGumb.getAttribute('data-proizvod') || '');
			tijelo.set('quantity', dodajGumb.getAttribute('data-min') || '1');
			dodaj(tijelo, dodajGumb);
		}
		if (opcijeGumb && !opcijeGumb.disabled) {
			dogadaj.preventDefault();
			otvoriOpcije(opcijeGumb);
			if (opcijeGumb.hasAttribute('data-kosarica-promijeni')) {
				var atributi = {};
				try {
					atributi = JSON.parse(opcijeGumb.getAttribute('data-kosarica-atributi') || '{}');
				} catch (greskaAtributa) {
					atributi = {};
					void greskaAtributa;
				}
				opcije.setAttribute('data-kosarica-zamjena', opcijeGumb.getAttribute('data-kosarica-kljuc') || '');
				opcijeStanje.odabir = atributi && typeof atributi === 'object' ? atributi : {};
				opcijeStanje.kolicina = parseInt(opcijeGumb.getAttribute('data-kosarica-kolicina') || '1', 10);
				var spremi = opcije.querySelector('[data-opcija-dodaj]');
				if (spremi) {
					spremi.textContent = 'Spremi izmjenu';
				}
				osvjeziOpcije();
			} else if (opcije) {
				opcije.removeAttribute('data-kosarica-zamjena');
				var dodajNatpis = opcije.querySelector('[data-opcija-dodaj]');
				if (dodajNatpis) {
					dodajNatpis.textContent = 'Dodaj u košaricu';
				}
			}
		}
		var cip = dogadaj.target.closest('[data-opcija-cip]');
		if (cip && !cip.disabled && opcijeStanje) {
			opcijeStanje.odabir['attribute_' + cip.getAttribute('data-atribut')] = cip.getAttribute('data-vrijednost');
			osvjeziOpcije();
		}
		if (dogadaj.target.closest('[data-opcija-manje]') && opcijeStanje) {
			var odabranaMin = odabranaVarijacija();
			var min = odabranaMin && odabranaMin.min ? odabranaMin.min : 1;
			opcijeStanje.kolicina = Math.max(min, opcijeStanje.kolicina - 1);
			osvjeziOpcije();
		}
		if (dogadaj.target.closest('[data-opcija-vise]') && opcijeStanje) {
			var varijacija = odabranaVarijacija();
			var max = varijacija && varijacija.max ? varijacija.max : 10;
			opcijeStanje.kolicina = Math.min(max, opcijeStanje.kolicina + 1);
			osvjeziOpcije();
		}
		if (dogadaj.target.closest('[data-opcija-dodaj]') && opcijeStanje) {
			var odabrana = odabranaVarijacija();
			if (!odabrana) {
				return;
			}
			var zamjena = opcije ? opcije.getAttribute('data-kosarica-zamjena') : '';
			if (zamjena) {
				var detalj = {
					kljuc: zamjena,
					variation_id: String(odabrana.id),
					kolicina: String(opcijeStanje.kolicina),
				};
				Object.keys(opcijeStanje.odabir).forEach(function (kljuc) {
					detalj[kljuc] = opcijeStanje.odabir[kljuc];
				});
				document.dispatchEvent(new CustomEvent('farmaceut-kosarica-varijacija', { detail: detalj }));
				zatvoriOpcije();
				opcije.removeAttribute('data-kosarica-zamjena');
				return;
			}
			var zahtjev = new URLSearchParams();
			zahtjev.set('product_id', String(odabrana.id));
			zahtjev.set('quantity', String(opcijeStanje.kolicina));
			Object.keys(opcijeStanje.odabir).forEach(function (kljuc) {
				zahtjev.set(kljuc, opcijeStanje.odabir[kljuc]);
			});
			dodaj(zahtjev, dogadaj.target.closest('[data-opcija-dodaj]')).then(function (podaci) {
				if (podaci && !podaci.error) {
					zatvoriOpcije();
					otvoriDodano(okidac);
				}
			});
		}
	});

	document.addEventListener('submit', function (dogadaj) {
		var forma = dogadaj.target;
		if (!formaZaAjax(forma)) {
			return;
		}
		dogadaj.preventDefault();
		var gumb = forma.querySelector('.single_add_to_cart_button');
		dodaj(tijeloIzForme(forma), gumb);
	});
})();
