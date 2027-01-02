(function () {
	'use strict';

	var tekst = window.farmaceutPdp || {};
	var forma = document.querySelector('form.cart');
	var qty = forma ? forma.querySelector('input.qty') : null;
	var glavniGumb = forma ? forma.querySelector('.single_add_to_cart_button') : null;
	var sticky = document.querySelector('[data-pdp-sticky]');
	var picker = document.querySelector('[data-pdp-picker]');
	var popup = document.querySelector('[data-pdp-opcije-popup]');
	var pickerOtvorio = null;
	var salje = false;
	var maxKolicina = 10;
	var minKolicina = 1;
	var varijacije = [];
	var odabranaVarijacija = null;
	var pocetniSticky = {
		cijena: '',
		jedinicna: '',
		max: 10,
		min: 1,
		zalihaTekst: '',
		zalihaNiska: false,
	};

	document.body.classList.add('pdp-js');

	if (forma && forma.getAttribute('data-pdp-max')) {
		maxKolicina = parseInt(forma.getAttribute('data-pdp-max'), 10) || 10;
	}
	if (forma && forma.getAttribute('data-pdp-min')) {
		minKolicina = parseInt(forma.getAttribute('data-pdp-min'), 10) || 1;
	}
	if (forma && forma.getAttribute('data-product_variations')) {
		try {
			var ucitane = JSON.parse(forma.getAttribute('data-product_variations'));
			varijacije = Array.isArray(ucitane) ? ucitane : [];
		} catch (greska) {
			varijacije = [];
		}
	}

	pocetniSticky.max = maxKolicina;
	pocetniSticky.min = minKolicina;
	pocetniSticky.cijena = document.querySelector('[data-pdp-sticky-cijena]') ? document.querySelector('[data-pdp-sticky-cijena]').innerHTML : '';
	pocetniSticky.jedinicna = document.querySelector('[data-pdp-sticky-jedinicna]') ? document.querySelector('[data-pdp-sticky-jedinicna]').textContent : '';
	var pocetnaPickerZaliha = document.querySelector('[data-pdp-picker-zaliha]');
	if (pocetnaPickerZaliha) {
		pocetniSticky.zalihaTekst = pocetnaPickerZaliha.textContent || '';
		pocetniSticky.zalihaNiska = !pocetnaPickerZaliha.hidden;
	}

	function sakrijIzvorneKontrole() {
		if (!forma) {
			return;
		}
		forma.querySelectorAll('.pdp-varijacije-izvornik select, .pdp-varijacije-izvornik a, .pdp-kolicina-izvornik input').forEach(function (kontrola) {
			kontrola.setAttribute('tabindex', '-1');
			kontrola.setAttribute('aria-hidden', 'true');
		});
	}

	function jeDesktop() {
		return window.matchMedia('(width >= 1024px)').matches;
	}

	function trenutnaKolicina() {
		var broj = qty ? parseInt(qty.value, 10) : minKolicina;
		if (!broj || broj < minKolicina) {
			return minKolicina;
		}
		return broj;
	}

	function postaviKolicinu(broj) {
		var sljedeca = Math.max(minKolicina, Math.min(maxKolicina, broj));
		if (qty) {
			qty.value = String(sljedeca);
			qty.dispatchEvent(new Event('change', { bubbles: true }));
		}
		document.querySelectorAll('[data-pdp-kolicina-broj]').forEach(function (cvor) {
			cvor.textContent = String(sljedeca);
		});
		document.querySelectorAll('[data-pdp-kolicina]').forEach(function (blok) {
			blok.setAttribute('data-max', String(maxKolicina));
		});
		if (picker) {
			osvjeziPicker();
		}
	}

	function osvjeziPicker() {
		if (!picker) {
			return;
		}
		var popis = picker.querySelector('[data-pdp-picker-popis]');
		var odabrano = trenutnaKolicina();
		if (!popis) {
			return;
		}
		popis.innerHTML = '';
		for (var i = minKolicina; i <= maxKolicina; i += 1) {
			var red = document.createElement('button');
			red.type = 'button';
			red.className = 'pdp-picker__red' + (i === odabrano ? ' pdp-picker__red--odabrano' : '');
			red.setAttribute('role', 'option');
			red.setAttribute('data-pdp-picker-opcija', String(i));
			red.setAttribute('aria-selected', i === odabrano ? 'true' : 'false');
			red.innerHTML = '<span class="pdp-picker__radio" aria-hidden="true"></span><span>' + String(i) + '</span>';
			popis.appendChild(red);
		}
	}

	function zatvoriPicker() {
		if (!picker) {
			return;
		}
		picker.hidden = true;
		document.body.classList.remove('pdp-sloj-otvoren');
		document.querySelectorAll('[data-pdp-kolicina-otvori]').forEach(function (gumb) {
			gumb.setAttribute('aria-expanded', 'false');
		});
		pickerOtvorio = null;
	}

	function otvoriPicker(gumb) {
		if (!picker) {
			return;
		}
		osvjeziPicker();
		picker.hidden = false;
		pickerOtvorio = gumb;
		gumb.setAttribute('aria-expanded', 'true');
		if (jeDesktop()) {
			var okvir = picker.querySelector('.pdp-picker__okvir');
			var rect = gumb.getBoundingClientRect();
			if (okvir) {
				okvir.style.left = rect.left + 'px';
				okvir.style.right = 'auto';
				okvir.style.top = rect.bottom + 'px';
				okvir.style.bottom = 'auto';
				var visina = okvir.getBoundingClientRect().height;
				if (rect.bottom + visina > window.innerHeight) {
					okvir.style.top = 'auto';
					okvir.style.bottom = (window.innerHeight - rect.top) + 'px';
				}
			}
		} else {
			document.body.classList.add('pdp-sloj-otvoren');
			var mobilni = picker.querySelector('.pdp-picker__okvir');
			if (mobilni) {
				mobilni.style.top = '';
				mobilni.style.left = '';
				mobilni.style.right = '';
				mobilni.style.bottom = '';
			}
		}
	}

	function odabraniAtributi() {
		var odabir = {};
		if (!forma) {
			return odabir;
		}
		forma.querySelectorAll('select[name^="attribute_"]').forEach(function (select) {
			odabir[select.name] = select.value;
		});
		return odabir;
	}

	function varijacijaOdgovara(varijacija, odabir, zanemari) {
		var atributi = varijacija.attributes || {};
		return Object.keys(odabir).every(function (kljuc) {
			if (kljuc === zanemari || !odabir[kljuc]) {
				return true;
			}
			var vrijednost = atributi[kljuc];
			return !vrijednost || vrijednost === odabir[kljuc];
		});
	}

	function opcijaOdgovara(cip, atribut, vrijednost, samoDostupne) {
		var kljuc = 'attribute_' + atribut;
		var odabir = odabraniAtributi();
		if (!varijacije.length) {
			return !samoDostupne || cip.getAttribute('data-nedostupno') !== '1';
		}
		return varijacije.some(function (varijacija) {
			var atributi = varijacija.attributes || {};
			var opcija = atributi[kljuc] || '';
			if (opcija && opcija !== vrijednost) {
				return false;
			}
			if (samoDostupne && (!varijacija.is_in_stock || varijacija.is_purchasable === false)) {
				return false;
			}
			return varijacijaOdgovara(varijacija, odabir, kljuc);
		});
	}

	function opcijaDostupna(cip, atribut, vrijednost) {
		return opcijaOdgovara(cip, atribut, vrijednost, true);
	}

	function opcijaPostoji(cip, atribut, vrijednost) {
		return opcijaOdgovara(cip, atribut, vrijednost, false);
	}

	function osvjeziCipove() {
		var odabir = odabraniAtributi();
		document.querySelectorAll('[data-pdp-cip]').forEach(function (cip) {
			var atribut = cip.getAttribute('data-atribut') || '';
			var vrijednost = cip.getAttribute('data-vrijednost') || '';
			var kljuc = 'attribute_' + atribut;
			var dostupan = opcijaDostupna(cip, atribut, vrijednost);
			var postoji = opcijaPostoji(cip, atribut, vrijednost);
			var odabran = odabir[kljuc] === vrijednost;
			cip.disabled = !postoji;
			cip.classList.toggle('pdp-cip--nedostupno', !dostupan);
			cip.setAttribute('aria-pressed', odabran ? 'true' : 'false');
		});
		document.querySelectorAll('[data-pdp-grupa]').forEach(function (grupa) {
			var atribut = grupa.getAttribute('data-pdp-grupa') || '';
			var select = forma ? forma.querySelector('select[name="attribute_' + atribut + '"]') : null;
			var sazetak = grupa.querySelector('[data-pdp-odabrano]');
			var cip = grupa.querySelector('[data-pdp-cip][aria-pressed="true"]');
			if (sazetak) {
				sazetak.textContent = cip ? cip.getAttribute('data-naziv') || '' : '';
			}
			if (select && cip) {
				sazetak.textContent = cip.getAttribute('data-naziv') || '';
			}
		});
	}

	function odaberiCip(cip) {
		if (!forma || cip.disabled) {
			return;
		}
		var atribut = cip.getAttribute('data-atribut') || '';
		var vrijednost = cip.getAttribute('data-vrijednost') || '';
		var select = forma.querySelector('select[name="attribute_' + atribut + '"]');
		if (!select) {
			return;
		}
		select.value = vrijednost;
		if (window.jQuery) {
			window.jQuery(select).trigger('change');
		} else {
			select.dispatchEvent(new Event('change', { bubbles: true }));
		}
		osvjeziCipove();
	}

	function varijacijaSpremna() {
		if (!forma || !forma.classList.contains('variations_form')) {
			return true;
		}
		var id = forma.querySelector('input.variation_id');
		return Boolean(id && id.value && id.value !== '0');
	}

	function trebaOdabir() {
		return Boolean(forma && forma.classList.contains('variations_form') && !varijacijaSpremna());
	}

	function trebaObavijest() {
		var obrazac = document.querySelector('.pdp-kosarica [data-zaliha-obrazac]');
		if (!obrazac) {
			return false;
		}
		if (!forma || !forma.classList.contains('variations_form')) {
			return true;
		}
		var id = forma.querySelector('input.variation_id');
		if (!id || !id.value || id.value === '0') {
			return obrazac.getAttribute('data-zaliha-roditelj-dostupan') !== '1';
		}
		var nadjena = null;
		if (odabranaVarijacija && String(odabranaVarijacija.variation_id) === String(id.value)) {
			nadjena = odabranaVarijacija;
		} else {
			nadjena = varijacije.find(function (varijacija) {
				return String(varijacija.variation_id) === String(id.value);
			});
		}
		return Boolean(nadjena && (!nadjena.is_in_stock || nadjena.is_purchasable === false));
	}

	function proizvodNedostupan() {
		if (trebaOdabir()) {
			return false;
		}
		return Boolean(glavniGumb && (glavniGumb.classList.contains('wc-variation-is-unavailable') || glavniGumb.classList.contains('disabled') || glavniGumb.disabled));
	}

	function osvjeziGumbe() {
		var obavijest = trebaObavijest();
		var nedostupan = proizvodNedostupan();
		var natpis = obavijest ? tekst.obavijesti || 'Obavijesti me' : nedostupan ? tekst.nedostupno || 'Trenutno nedostupno' : tekst.dodaj || 'Dodaj u košaricu';
		document.querySelectorAll('[data-pdp-sticky-dodaj], [data-pdp-popup-dodaj]').forEach(function (gumb) {
			gumb.disabled = obavijest ? false : nedostupan;
			if (obavijest) {
				gumb.setAttribute('data-zaliha-otvori', '');
			} else {
				gumb.removeAttribute('data-zaliha-otvori');
			}
			var label = gumb.querySelector('.pdp-dodaj__tekst');
			if (label) {
				label.textContent = natpis;
			}
			var kosarica = gumb.querySelector('[data-pdp-ikona-kosarica]');
			var zvono = gumb.querySelector('[data-pdp-ikona-zaliha]');
			if (kosarica) {
				kosarica.hidden = obavijest;
			}
			if (zvono) {
				zvono.hidden = !obavijest;
			}
		});
		document.querySelectorAll('.pdp-sticky .pdp-kolicina, .pdp-sticky [data-pdp-kolicina]').forEach(function (kolicina) {
			kolicina.hidden = obavijest;
		});
		if (glavniGumb) {
			var glavniNatpis = glavniGumb.querySelector('.pdp-dodaj__tekst');
			if (glavniNatpis && nedostupan) {
				glavniNatpis.textContent = natpis;
			} else if (glavniNatpis && !nedostupan) {
				glavniNatpis.textContent = tekst.dodaj || 'Dodaj u košaricu';
			}
		}
	}

	function posalji() {
		if (salje || !forma) {
			return;
		}
		if (!varijacijaSpremna()) {
			otvoriPopup();
			return;
		}
		if (proizvodNedostupan()) {
			return;
		}
		salje = true;
		if (glavniGumb) {
			glavniGumb.disabled = true;
		}
		if (glavniGumb && typeof forma.requestSubmit === 'function') {
			glavniGumb.disabled = false;
			forma.requestSubmit(glavniGumb);
		} else if (glavniGumb) {
			glavniGumb.click();
		} else {
			forma.submit();
		}
		window.setTimeout(function () {
			salje = false;
			if (glavniGumb && !proizvodNedostupan()) {
				glavniGumb.disabled = false;
			}
		}, 1200);
	}

	function otvoriPopup() {
		if (!popup) {
			return;
		}
		popup.hidden = false;
		document.body.classList.add('pdp-sloj-otvoren');
	}

	function zatvoriPopup() {
		if (!popup) {
			return;
		}
		popup.hidden = true;
		document.body.classList.remove('pdp-sloj-otvoren');
	}

	function postaviStickyCijenu(variation) {
		var iznos = document.querySelector('[data-pdp-sticky-cijena]');
		var jedinicna = document.querySelector('[data-pdp-sticky-jedinicna]');
		var razdjelnik = document.querySelector('[data-pdp-sticky-razdjelnik]');
		var popupCijena = document.querySelector('[data-pdp-popup-cijena]');
		if (variation && variation.farmaceut_pdp_cijena) {
			if (iznos) {
				iznos.innerHTML = variation.farmaceut_pdp_cijena;
			}
			if (popupCijena) {
				popupCijena.innerHTML = variation.farmaceut_pdp_cijena;
			}
		}
		var tekstJedinicne = variation && variation.farmaceut_pdp_jedinicna ? variation.farmaceut_pdp_jedinicna : '';
		if (jedinicna) {
			jedinicna.textContent = tekstJedinicne;
			jedinicna.hidden = !tekstJedinicne;
		}
		if (razdjelnik) {
			razdjelnik.hidden = !tekstJedinicne;
		}
		if (variation && variation.min_qty) {
			minKolicina = parseInt(variation.min_qty, 10) || minKolicina;
		}
		if (variation && variation.farmaceut_pdp_max) {
			maxKolicina = parseInt(variation.farmaceut_pdp_max, 10) || maxKolicina;
		}
		if (variation && (variation.min_qty || variation.farmaceut_pdp_max)) {
			postaviKolicinu(trenutnaKolicina());
		}
		var pickerZaliha = document.querySelector('[data-pdp-picker-zaliha]');
		if (pickerZaliha && variation && variation.farmaceut_pdp_zaliha) {
			pickerZaliha.textContent = variation.farmaceut_pdp_zaliha.tekst || '';
			pickerZaliha.hidden = variation.farmaceut_pdp_zaliha.stanje !== 'niska';
		}
	}

	function vratiPocetnoStanje() {
		minKolicina = pocetniSticky.min;
		maxKolicina = pocetniSticky.max;
		postaviStickyCijenu({
			farmaceut_pdp_cijena: pocetniSticky.cijena,
			farmaceut_pdp_jedinicna: pocetniSticky.jedinicna,
			farmaceut_pdp_max: pocetniSticky.max,
			min_qty: pocetniSticky.min,
			farmaceut_pdp_zaliha: {
				stanje: pocetniSticky.zalihaNiska ? 'niska' : 'dostupno',
				tekst: pocetniSticky.zalihaTekst,
			},
		});
	}

	function uskladiSticky() {
		if (!sticky) {
			return;
		}
		if (!jeDesktop()) {
			sticky.classList.add('pdp-sticky--vidljiv');
			return;
		}
		var cilj = glavniGumb || document.querySelector('.pdp-ponuda');
		if (!cilj) {
			sticky.classList.remove('pdp-sticky--vidljiv');
			return;
		}
		sticky.classList.toggle('pdp-sticky--vidljiv', cilj.getBoundingClientRect().bottom <= 0);
	}

	document.querySelectorAll('[data-pdp-cip]').forEach(function (cip) {
		cip.addEventListener('click', function () {
			odaberiCip(cip);
		});
	});

	document.addEventListener('click', function (dogadaj) {
		var manje = dogadaj.target.closest('[data-pdp-kolicina-manje]');
		var vise = dogadaj.target.closest('[data-pdp-kolicina-vise]');
		var otvori = dogadaj.target.closest('[data-pdp-kolicina-otvori]');
		var opcija = dogadaj.target.closest('[data-pdp-picker-opcija]');
		if (manje) {
			postaviKolicinu(trenutnaKolicina() - 1);
		}
		if (vise) {
			postaviKolicinu(trenutnaKolicina() + 1);
		}
		if (otvori) {
			if (picker && !picker.hidden && pickerOtvorio === otvori) {
				zatvoriPicker();
			} else {
				otvoriPicker(otvori);
			}
		}
		if (opcija) {
			postaviKolicinu(parseInt(opcija.getAttribute('data-pdp-picker-opcija'), 10) || minKolicina);
			zatvoriPicker();
		}
		if (dogadaj.target.closest('[data-pdp-picker-zatvori]')) {
			zatvoriPicker();
		}
		if (dogadaj.target.closest('[data-pdp-opcije-otvori]')) {
			otvoriPopup();
		}
		if (dogadaj.target.closest('[data-pdp-opcije-zatvori]')) {
			zatvoriPopup();
		}
		if (dogadaj.target.closest('[data-pdp-sticky-dodaj], [data-pdp-popup-dodaj]')) {
			if (dogadaj.target.closest('[data-zaliha-otvori]')) {
				return;
			}
			posalji();
		}
		if (picker && !picker.hidden && jeDesktop() && !dogadaj.target.closest('.pdp-picker__okvir') && !dogadaj.target.closest('[data-pdp-kolicina-otvori]')) {
			zatvoriPicker();
		}
	});

	document.addEventListener('keydown', function (dogadaj) {
		if (dogadaj.key === 'Escape') {
			zatvoriPicker();
			zatvoriPopup();
		}
		if (!picker || picker.hidden) {
			return;
		}
		var opcije = Array.prototype.slice.call(picker.querySelectorAll('[data-pdp-picker-opcija]'));
		var trenutni = opcije.findIndex(function (red) {
			return red.getAttribute('aria-selected') === 'true';
		});
		if (dogadaj.key === 'ArrowDown' || dogadaj.key === 'ArrowUp') {
			dogadaj.preventDefault();
			var pomak = dogadaj.key === 'ArrowDown' ? 1 : -1;
			var sljedeci = Math.max(0, Math.min(opcije.length - 1, trenutni + pomak));
			if (opcije[sljedeci]) {
				opcije[sljedeci].focus();
			}
		}
		if (dogadaj.key === 'Enter' && document.activeElement && document.activeElement.hasAttribute('data-pdp-picker-opcija')) {
			postaviKolicinu(parseInt(document.activeElement.getAttribute('data-pdp-picker-opcija'), 10) || minKolicina);
			zatvoriPicker();
		}
	});

	if (forma) {
		forma.addEventListener('submit', function () {
			if (salje) {
				return;
			}
			salje = true;
			if (glavniGumb) {
				glavniGumb.disabled = true;
			}
		});
	}

	if (window.jQuery && forma) {
		window.jQuery(forma).on('found_variation', function (dogadaj, variation) {
			odabranaVarijacija = variation || null;
			postaviStickyCijenu(variation);
			osvjeziCipove();
			osvjeziGumbe();
		});
		window.jQuery(forma).on('reset_data hide_variation', function () {
			odabranaVarijacija = null;
			vratiPocetnoStanje();
			osvjeziCipove();
			osvjeziGumbe();
		});
		window.jQuery(forma).on('woocommerce_variation_has_changed', function () {
			osvjeziCipove();
		});
	}

	window.addEventListener('scroll', uskladiSticky, { passive: true });
	window.addEventListener('resize', function () {
		uskladiSticky();
		zatvoriPicker();
	});

	sakrijIzvorneKontrole();
	postaviKolicinu(trenutnaKolicina());
	osvjeziCipove();
	osvjeziGumbe();
	uskladiSticky();
})();
