(function () {
	'use strict';

	var tekst = window.farmaceutZaliha || {};
	var preklop = window.farmaceutPreklop || null;

	function toast(poruka, greska) {
		if (preklop && poruka) {
			preklop.toast(poruka, Boolean(greska));
		}
	}

	function porukaObrasca(obrazac, poruka, greska) {
		var cvor = obrazac.querySelector('[data-zaliha-poruka]');
		if (!cvor) {
			return;
		}
		cvor.hidden = !poruka;
		cvor.textContent = poruka || '';
		cvor.classList.toggle('zaliha-obrazac__poruka--greska', Boolean(greska));
	}

	function posalji(obrazac) {
		var tijelo = new URLSearchParams(new FormData(obrazac));
		tijelo.set('action', 'farmaceut_zaliha');
		tijelo.set('nonce', tekst.nonce || '');
		return fetch(tekst.ajax || '/wp-admin/admin-ajax.php', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: tijelo.toString(),
		}).then(function (odgovor) {
			return odgovor.json();
		});
	}

	document.addEventListener('submit', function (dogadaj) {
		var obrazac = dogadaj.target.closest('[data-zaliha-obrazac]');
		if (!obrazac) {
			return;
		}
		dogadaj.preventDefault();
		if (!obrazac.reportValidity()) {
			return;
		}
		var gumb = obrazac.querySelector('button[type="submit"]');
		if (gumb) {
			gumb.disabled = true;
		}
		posalji(obrazac)
			.then(function (odgovor) {
				var poruka = odgovor && odgovor.data && odgovor.data.poruka ? odgovor.data.poruka : tekst.greska;
				var greska = !odgovor || !odgovor.success;
				porukaObrasca(obrazac, poruka, greska);
				toast(poruka, greska);
			})
			.catch(function () {
				porukaObrasca(obrazac, tekst.greska || '', true);
				toast(tekst.greska || '', true);
			})
			.then(function () {
				if (gumb) {
					gumb.disabled = false;
				}
			});
	});

	document.addEventListener('click', function (dogadaj) {
		var gumb = dogadaj.target.closest('[data-zaliha-otvori]');
		if (!gumb) {
			return;
		}
		var stavka = gumb.closest('[data-zelja-stavka]');
		var obrazac = stavka ? stavka.querySelector('[data-zaliha-obrazac]') : document.querySelector('[data-zaliha-obrazac]');
		if (!obrazac) {
			return;
		}
		obrazac.hidden = false;
		obrazac.scrollIntoView({ block: 'center', behavior: 'smooth' });
		var polje = obrazac.querySelector('input[type="email"]');
		if (polje) {
			polje.focus({ preventScroll: true });
		}
	});

	function obrazacProizvoda() {
		return document.querySelector('.pdp-kosarica [data-zaliha-obrazac], .pdp [data-zaliha-obrazac]');
	}

	function postaviVarijaciju(varijacija) {
		var obrazac = obrazacProizvoda();
		if (!obrazac) {
			return;
		}
		var polje = obrazac.querySelector('[data-zaliha-varijacija]');
		var nedostupna = Boolean(varijacija && varijacija.variation_id && (!varijacija.is_in_stock || varijacija.is_purchasable === false));
		if (polje) {
			polje.value = varijacija && varijacija.variation_id ? String(varijacija.variation_id) : '0';
		}
		obrazac.hidden = !nedostupna;
		document.querySelectorAll('.pdp-sticky [data-pdp-kolicina]').forEach(function (kolicina) {
			kolicina.hidden = nedostupna;
		});
		document.querySelectorAll('[data-pdp-sticky-dodaj]').forEach(function (gumb) {
			var kosarica = gumb.querySelector('[data-pdp-ikona-kosarica]');
			var zvono = gumb.querySelector('[data-pdp-ikona-zaliha]');
			if (!nedostupna) {
				gumb.removeAttribute('data-zaliha-otvori');
				if (kosarica) {
					kosarica.hidden = false;
				}
				if (zvono) {
					zvono.hidden = true;
				}
				return;
			}
			gumb.disabled = false;
			gumb.setAttribute('data-zaliha-otvori', '');
			var label = gumb.querySelector('.pdp-dodaj__tekst');
			if (label) {
				label.textContent = tekst.obavijesti || 'Obavijesti me';
			}
			if (kosarica) {
				kosarica.hidden = true;
			}
			if (zvono) {
				zvono.hidden = false;
			}
		});
	}

	if (window.jQuery) {
		window.jQuery(document.body).on('found_variation', function (dogadaj, varijacija) {
			postaviVarijaciju(varijacija);
		});
		window.jQuery(document.body).on('reset_data hide_variation', function () {
			var obrazac = obrazacProizvoda();
			if (!obrazac) {
				return;
			}
			var polje = obrazac.querySelector('[data-zaliha-varijacija]');
			if (polje) {
				polje.value = '0';
			}
			obrazac.hidden = obrazac.getAttribute('data-zaliha-roditelj-dostupan') === '1';
		});
	}

	var jednostavni = obrazacProizvoda();
	if (jednostavni && !jednostavni.hidden) {
		document.querySelectorAll('[data-pdp-sticky-dodaj]').forEach(function (gumb) {
			gumb.disabled = false;
			gumb.setAttribute('data-zaliha-otvori', '');
			var label = gumb.querySelector('.pdp-dodaj__tekst');
			if (label) {
				label.textContent = tekst.obavijesti || 'Obavijesti me';
			}
		});
	}

	var parametri = new URLSearchParams(window.location.search);
	if (parametri.get('farmaceut_zaliha_poruka') === 'ceka') {
		toast('Provjeri e-mail i potvrdi prijavu.', false);
	}
})();
