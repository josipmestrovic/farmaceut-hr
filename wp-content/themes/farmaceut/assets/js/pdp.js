(function () {
	'use strict';

	var tekst = window.farmaceutPdp || {};
	var toast = document.querySelector('[data-pdp-toast]');
	var toastTimer = 0;

	function pokaziToast(poruka) {
		if (!toast || !poruka) {
			return;
		}
		toast.hidden = false;
		toast.textContent = poruka;
		window.clearTimeout(toastTimer);
		toastTimer = window.setTimeout(function () {
			toast.hidden = true;
		}, 2400);
	}

	var podijeli = document.querySelector('[data-pdp-podijeli]');
	if (podijeli) {
		podijeli.addEventListener('click', function () {
			var url = window.location.href;
			function uspjeh() {
				pokaziToast(tekst.kopirano || '');
			}
			function neuspjeh() {
				pokaziToast(tekst.kopiranjeNe || '');
			}
			function rezervno() {
				var polje = document.createElement('textarea');
				polje.value = url;
				polje.setAttribute('readonly', '');
				polje.style.position = 'fixed';
				polje.style.left = '-9999px';
				document.body.appendChild(polje);
				polje.select();
				var uspjelo = false;
				try {
					uspjelo = document.execCommand('copy');
				} catch (greska) {
					uspjelo = false;
				}
				document.body.removeChild(polje);
				if (uspjelo) {
					uspjeh();
				} else {
					neuspjeh();
				}
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(url).then(uspjeh).catch(rezervno);
				return;
			}
			rezervno();
		});
	}

	var zelja = document.querySelector('[data-pdp-zelja]');
	if (zelja) {
		var kljuc = 'farmaceut_lista_zelja';
		var id = document.querySelector('.pdp-proizvod');
		var proizvodId = id ? (id.getAttribute('id') || '').replace('product-', '') : '';
		function procitaj() {
			try {
				var spremljeno = JSON.parse(window.localStorage.getItem(kljuc) || '[]');
				return Array.isArray(spremljeno) ? spremljeno : [];
			} catch (greska) {
				return [];
			}
		}
		function osvjezi() {
			var ima = procitaj().indexOf(proizvodId) !== -1;
			zelja.setAttribute('aria-pressed', ima ? 'true' : 'false');
			zelja.classList.toggle('je-spremljeno', ima);
		}
		osvjezi();
		zelja.addEventListener('click', function () {
			var lista = procitaj();
			var mjesto = lista.indexOf(proizvodId);
			if (mjesto === -1) {
				lista.push(proizvodId);
				pokaziToast(tekst.zeljaDodaj || '');
			} else {
				lista.splice(mjesto, 1);
				pokaziToast(tekst.zeljaMakni || '');
			}
			window.localStorage.setItem(kljuc, JSON.stringify(lista));
			osvjezi();
		});
	}

	var popup = document.querySelector('[data-pdp-mrvice-popup]');
	var otvoriMrvice = document.querySelector('[data-pdp-mrvice-otvori]');
	var zatvoriMrvice = document.querySelector('[data-pdp-mrvice-zatvori]');
	function zatvoriPopup() {
		if (!popup) {
			return;
		}
		popup.hidden = true;
		if (otvoriMrvice) {
			otvoriMrvice.setAttribute('aria-expanded', 'false');
		}
	}
	if (otvoriMrvice && popup) {
		otvoriMrvice.addEventListener('click', function () {
			popup.hidden = false;
			otvoriMrvice.setAttribute('aria-expanded', 'true');
		});
	}
	if (zatvoriMrvice) {
		zatvoriMrvice.addEventListener('click', zatvoriPopup);
	}
	if (popup) {
		popup.addEventListener('click', function (dogadaj) {
			if (dogadaj.target === popup) {
				zatvoriPopup();
			}
		});
	}
	document.addEventListener('keydown', function (dogadaj) {
		if (dogadaj.key === 'Escape') {
			zatvoriPopup();
		}
	});

	var sekcije = document.querySelectorAll('[data-pdp-sekcija]');
	function jeDesktop() {
		return window.matchMedia('(min-width: 1024px)').matches;
	}
	function uskladiSekcije() {
		sekcije.forEach(function (sekcija) {
			var gumb = sekcija.querySelector('[data-pdp-sekcija-gumb]');
			var tijelo = sekcija.querySelector('.pdp-sekcija__tijelo');
			if (!gumb || !tijelo) {
				return;
			}
			if (jeDesktop()) {
				tijelo.hidden = false;
				gumb.setAttribute('aria-expanded', 'true');
			} else if (gumb.getAttribute('aria-expanded') !== 'true') {
				tijelo.hidden = true;
			}
		});
	}
	sekcije.forEach(function (sekcija) {
		var gumb = sekcija.querySelector('[data-pdp-sekcija-gumb]');
		var tijelo = sekcija.querySelector('.pdp-sekcija__tijelo');
		if (!gumb || !tijelo) {
			return;
		}
		gumb.addEventListener('click', function () {
			if (jeDesktop()) {
				return;
			}
			var otvoreno = gumb.getAttribute('aria-expanded') === 'true';
			gumb.setAttribute('aria-expanded', otvoreno ? 'false' : 'true');
			tijelo.hidden = otvoreno;
			sekcija.classList.toggle('je-otvorena', !otvoreno);
		});
	});
	uskladiSekcije();
	window.addEventListener('resize', uskladiSekcije);

	function postaviZalihu(zaliha) {
		if (!zaliha || !zaliha.stanje) {
			return;
		}
		document.querySelectorAll('.pdp-zaliha').forEach(function (blok) {
			blok.classList.remove('pdp-zaliha--dostupno', 'pdp-zaliha--niska', 'pdp-zaliha--rasprodano');
			blok.classList.add('pdp-zaliha--' + zaliha.stanje);
			var tekstZalihe = blok.querySelector('.pdp-zaliha__tekst');
			if (tekstZalihe) {
				tekstZalihe.textContent = zaliha.tekst || '';
			}
		});
	}

	function postaviDostavu(raspon) {
		var blok = document.querySelector('[data-pdp-dostava]');
		var cilj = document.querySelector('[data-pdp-dostava-raspon]');
		if (!blok || !cilj) {
			return;
		}
		cilj.textContent = raspon || '';
		blok.hidden = !raspon;
	}

	function postaviDan(html) {
		var red = document.querySelector('.pdp-ukupno__red');
		var dan = document.querySelector('.pdp-ukupno__dan');
		var razdjelnik = document.querySelector('.pdp-ukupno__razdjelnik');
		var tekstDana = html ? String(html) : '';

		if (tekstDana) {
			if (!dan && red) {
				razdjelnik = document.createElement('span');
				razdjelnik.className = 'pdp-ukupno__razdjelnik';
				razdjelnik.setAttribute('aria-hidden', 'true');
				dan = document.createElement('span');
				dan.className = 'pdp-ukupno__dan';
				red.appendChild(razdjelnik);
				red.appendChild(dan);
			}
			if (dan) {
				dan.hidden = false;
				dan.innerHTML = tekstDana;
			}
			if (razdjelnik) {
				razdjelnik.hidden = false;
			}
			return;
		}

		if (dan) {
			dan.innerHTML = '';
			dan.hidden = true;
		}
		if (razdjelnik) {
			razdjelnik.hidden = true;
		}
	}

	function ukloniDan() {
		var dan = document.querySelector('.pdp-ukupno__dan');
		var razdjelnik = document.querySelector('.pdp-ukupno__razdjelnik');
		if (dan) {
			dan.remove();
		}
		if (razdjelnik) {
			razdjelnik.remove();
		}
	}

	function postaviCijenu(variation) {
		var korijen = document.querySelector('[data-farmaceut-cjenik-root]');
		if (korijen && variation && variation.farmaceut_pdp_cjenik) {
			var omot = document.createElement('div');
			omot.innerHTML = variation.farmaceut_pdp_cjenik;
			var novi = omot.querySelector('[data-farmaceut-cjenik-root]');
			if (novi) {
				korijen.replaceWith(novi);
			}
		}
		var iznos = document.querySelector('.pdp-ukupno__iznos');
		if (iznos && variation && variation.farmaceut_pdp_cijena) {
			iznos.innerHTML = variation.farmaceut_pdp_cijena;
			iznos.classList.toggle('pdp-ukupno__iznos--akcija', !!variation.farmaceut_pdp_akcija);
		}
		postaviDan(variation && variation.farmaceut_pdp_dan ? variation.farmaceut_pdp_dan : '');
	}

	var pocetniCjenik = document.querySelector('[data-farmaceut-cjenik-root]');
	var pocetniCjenikHtml = pocetniCjenik ? pocetniCjenik.outerHTML : '';
	var pocetnaCijena = document.querySelector('.pdp-ukupno__iznos');
	var pocetnaCijenaHtml = pocetnaCijena ? pocetnaCijena.innerHTML : '';
	var pocetnaAkcija = pocetnaCijena ? pocetnaCijena.classList.contains('pdp-ukupno__iznos--akcija') : false;
	var pocetniDan = document.querySelector('.pdp-ukupno__dan');
	var pocetniDanHtml = pocetniDan ? pocetniDan.innerHTML : '';
	var pocetniImaDan = Boolean(pocetniDanHtml.trim());
	var pocetnaZaliha = document.querySelector('.pdp-zaliha');
	var pocetnaZalihaStanje = '';
	var pocetnaZalihaTekst = '';
	if (pocetnaZaliha) {
		['dostupno', 'niska', 'rasprodano'].forEach(function (stanje) {
			if (pocetnaZaliha.classList.contains('pdp-zaliha--' + stanje)) {
				pocetnaZalihaStanje = stanje;
			}
		});
		var pocetniTekst = pocetnaZaliha.querySelector('.pdp-zaliha__tekst');
		pocetnaZalihaTekst = pocetniTekst ? pocetniTekst.textContent : '';
	}
	var pocetnaDostava = document.querySelector('[data-pdp-dostava-raspon]');
	var pocetnaDostavaTekst = pocetnaDostava ? pocetnaDostava.textContent : '';

	if (window.jQuery) {
		window.jQuery(document.body).on('found_variation', 'form.variations_form', function (dogadaj, variation) {
			postaviCijenu(variation);
			if (variation && variation.farmaceut_pdp_zaliha) {
				postaviZalihu(variation.farmaceut_pdp_zaliha);
			}
			postaviDostavu(variation && variation.farmaceut_pdp_dostava ? variation.farmaceut_pdp_dostava : '');
		});
		window.jQuery(document.body).on('reset_data', 'form.variations_form', function () {
			var korijen = document.querySelector('[data-farmaceut-cjenik-root]');
			if (korijen && pocetniCjenikHtml) {
				korijen.outerHTML = pocetniCjenikHtml;
			}
			var iznos = document.querySelector('.pdp-ukupno__iznos');
			if (iznos) {
				iznos.innerHTML = pocetnaCijenaHtml;
				iznos.classList.toggle('pdp-ukupno__iznos--akcija', pocetnaAkcija);
			}
			if (pocetniImaDan) {
				postaviDan(pocetniDanHtml);
			} else {
				ukloniDan();
			}
			postaviZalihu({ stanje: pocetnaZalihaStanje, tekst: pocetnaZalihaTekst });
			postaviDostavu(pocetnaDostavaTekst);
		});
	}
})();
