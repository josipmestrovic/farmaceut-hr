(function () {
	'use strict';

	var tekst = window.farmaceutBlagajna || {};
	var preklop = window.farmaceutPreklop || null;
	var forma = document.querySelector('[data-blagajna-forma]');
	if (!forma) {
		return;
	}

	function otvori(id, izvor) {
		var korijen = document.getElementById(id);
		if (preklop && korijen) {
			preklop.otvori(korijen, izvor || null);
		}
	}

	function paketomatOdabran() {
		var odabrano = forma.querySelector('input.shipping_method:checked');
		return Boolean(odabrano && odabrano.getAttribute('data-paketomat') === '1');
	}

	function osvjeziOdabir() {
		forma.querySelectorAll('label.blagajna-opcija').forEach(function (label) {
			var radio = label.querySelector('input[type="radio"]');
			label.classList.toggle('blagajna-opcija--odabrana', Boolean(radio && radio.checked));
		});
		var opis = forma.querySelector('[data-blagajna-pouzece-opis]');
		var cod = forma.querySelector('input[name="payment_method"][value="cod"]');
		if (opis) {
			opis.hidden = !(cod && cod.checked);
		}
	}

	function osvjeziUkupno() {
		var izvor = document.querySelector('.blagajna-sazetak [data-blagajna-ukupno]');
		if (!izvor) {
			return;
		}
		document.querySelectorAll('[data-blagajna-ukupno]').forEach(function (cilj) {
			if (cilj !== izvor) {
				cilj.innerHTML = izvor.innerHTML;
			}
		});
		document.querySelectorAll('#blagajna-detalji .blagajna-sazetak__ukupno strong, #blagajna-proizvodi .blagajna-sazetak__ukupno strong').forEach(function (cilj) {
			cilj.innerHTML = izvor.innerHTML;
		});
		var dostava = document.querySelector('[data-blagajna-dostava-iznos]');
		var besplatno = forma.querySelector('[data-blagajna-besplatno]');
		if (besplatno && dostava) {
			besplatno.hidden = parseFloat(dostava.getAttribute('data-iznos') || '0') > 0;
		}
	}

	function osvjeziApple() {
		var apple = forma.querySelector('[data-blagajna-apple]');
		if (apple && window.ApplePaySession && window.ApplePaySession.canMakePayments()) {
			apple.hidden = false;
		}
	}

	function osvjeziPaketomat() {
		var paket = paketomatOdabran();
		forma.querySelectorAll('[data-blagajna-paketomat]').forEach(function (gumb) {
			var label = gumb.closest('label');
			var radio = label ? label.querySelector('input.shipping_method') : null;
			var odabran = Boolean(radio && radio.checked);
			gumb.hidden = !odabran;
			var prikaz = label ? label.querySelector('[data-blagajna-paketomat-odabir]') : null;
			var id = forma.querySelector('[data-blagajna-paketomat-id]');
			if (prikaz) {
				prikaz.hidden = !(odabran && id && id.value);
			}
			var rok = label ? label.querySelector('[data-blagajna-rok-paketomat="1"]') : null;
			if (rok) {
				rok.textContent = id && id.value ? (tekst.rokOdabran || '') : (tekst.rokPaketomat || '');
			}
			var natpis = gumb.querySelector('[data-blagajna-paketomat-gumb]');
			if (natpis) {
				natpis.textContent = id && id.value ? (tekst.promijeni || '') : (tekst.odaberi || '');
			}
		});
		if (!paket) {
			var skriveniId = forma.querySelector('[data-blagajna-paketomat-id]');
			var skriveniNaziv = forma.querySelector('[data-blagajna-paketomat-vrijednost]');
			if (skriveniId) {
				skriveniId.value = '';
			}
			if (skriveniNaziv) {
				skriveniNaziv.value = '';
			}
		}
		var info = forma.querySelector('[data-blagajna-pouzece-info]');
		if (info) {
			info.hidden = !paket;
		}
		var cod = forma.querySelector('input[name="payment_method"][value="cod"]');
		if (cod && paket) {
			cod.setAttribute('data-blagajna-cod-blok', '1');
			if (cod.checked) {
				var drugi = forma.querySelector('input[name="payment_method"]:not([value="cod"])');
				if (drugi) {
					drugi.checked = true;
					drugi.dispatchEvent(new Event('change', { bubbles: true }));
				}
			}
		} else if (cod) {
			cod.removeAttribute('data-blagajna-cod-blok');
		}
	}

	function kopirajNaplatu() {
		var ista = forma.querySelector('[data-blagajna-ista]');
		if (!ista || ista.value !== '1') {
			return;
		}
		['first_name', 'last_name', 'address_1', 'address_2', 'city', 'postcode', 'state'].forEach(function (dio) {
			var izvor = forma.querySelector('[name="shipping_' + dio + '"]');
			var cilj = forma.querySelector('[name="billing_' + dio + '"]');
			if (izvor && cilj) {
				cilj.value = izvor.value;
			}
		});
	}

	function posalji(url, podaci) {
		var tijelo = new URLSearchParams();
		Object.keys(podaci).forEach(function (kljuc) {
			tijelo.set(kljuc, podaci[kljuc]);
		});
		return fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: tijelo.toString(),
		}).then(function (odgovor) {
			return odgovor.json();
		});
	}

	document.addEventListener('click', function (dogadaj) {
		var cilj = dogadaj.target;
		if (!(cilj instanceof Element)) {
			return;
		}

		var izlaz = cilj.closest('[data-blagajna-izlaz]');
		if (izlaz) {
			dogadaj.preventDefault();
			otvori('blagajna-izlaz', izlaz);
			return;
		}

		if (cilj.closest('[data-blagajna-proizvodi]')) {
			otvori('blagajna-proizvodi', cilj.closest('[data-blagajna-proizvodi]'));
			return;
		}
		if (cilj.closest('[data-blagajna-detalji]')) {
			otvori('blagajna-detalji', cilj.closest('[data-blagajna-detalji]'));
			return;
		}
		if (cilj.closest('[data-blagajna-prijava]')) {
			otvori('blagajna-prijava', cilj.closest('[data-blagajna-prijava]'));
			return;
		}
		if (cilj.closest('[data-blagajna-paketomat]')) {
			dogadaj.preventDefault();
			otvori('blagajna-paketomat', cilj.closest('[data-blagajna-paketomat]'));
			return;
		}

		var codBlok = cilj.closest('[data-blagajna-cod-blok], .blagajna-placanje__stavka--onemogucena');
		if (codBlok && paketomatOdabran()) {
			dogadaj.preventDefault();
			otvori('blagajna-pouzece', codBlok);
			return;
		}

		var manje = cilj.closest('[data-blagajna-manje]');
		var vise = cilj.closest('[data-blagajna-vise]');
		if (manje || vise) {
			var stavka = cilj.closest('[data-kljuc]');
			if (!stavka) {
				return;
			}
			var broj = parseInt(stavka.querySelector('.blagajna-stavka__kolicina span').textContent || '1', 10);
			broj = vise ? broj + 1 : Math.max(0, broj - 1);
			posalji(tekst.kolicina, {
				nonce: tekst.nonceKosarica,
				kljuc: stavka.getAttribute('data-kljuc') || '',
				kolicina: String(broj),
			}).then(function () {
				window.location.reload();
			});
		}
	});

	forma.addEventListener('change', function (dogadaj) {
		var cilj = dogadaj.target;
		if (!(cilj instanceof Element)) {
			return;
		}
		if (cilj.matches('[data-blagajna-izmijeni-naplatu]')) {
			var polja = forma.querySelector('[data-blagajna-naplata]');
			var ista = forma.querySelector('[data-blagajna-ista]');
			var izmijeni = cilj.checked;
			if (polja) {
				polja.hidden = !izmijeni;
				polja.querySelectorAll('input, select').forEach(function (polje) {
					if (polje.name === 'billing_address_2') {
						return;
					}
					polje.required = izmijeni;
				});
			}
			if (ista) {
				ista.value = izmijeni ? '' : '1';
			}
		}
		if (cilj.matches('[data-blagajna-kupon-kvacica]')) {
			var kupon = forma.querySelector('[data-blagajna-kupon]');
			if (kupon) {
				kupon.hidden = !cilj.checked;
			}
		}
		if (cilj.matches('[data-blagajna-napomena-kvacica]')) {
			var napomena = forma.querySelector('[data-blagajna-napomena]');
			if (napomena) {
				napomena.hidden = !cilj.checked;
			}
		}
		if (cilj.matches('input.shipping_method') || cilj.matches('input[name="payment_method"]')) {
			osvjeziOdabir();
			osvjeziPaketomat();
			if (cilj.matches('input[name="payment_method"]') && window.jQuery) {
				window.jQuery(document.body).trigger('update_checkout');
			}
		}
		if (cilj.matches('input[name="payment_method"][data-blagajna-cod-blok]')) {
			cilj.checked = false;
			otvori('blagajna-pouzece', cilj);
		}
	});

	var primijeni = forma.querySelector('[data-blagajna-kupon-primijeni]');
	var poljeKupona = forma.querySelector('[data-blagajna-kupon-polje]');
	var kuponUToku = false;
	if (poljeKupona && primijeni) {
		poljeKupona.addEventListener('keydown', function (dogadaj) {
			if (dogadaj.key === 'Enter' && !dogadaj.repeat) {
				dogadaj.preventDefault();
				primijeni.click();
			}
		});
	}
	if (primijeni) {
		primijeni.addEventListener('click', function (dogadaj) {
			dogadaj.preventDefault();
			if (kuponUToku) {
				return;
			}
			kuponUToku = true;
			primijeni.disabled = true;
			var polje = forma.querySelector('[data-blagajna-kupon-polje]');
			var greska = forma.querySelector('[data-blagajna-kupon-greska]');
			posalji(tekst.kupon, {
				nonce: tekst.nonceKosarica,
				kupon: polje ? polje.value : '',
			}).then(function (podaci) {
				if (!podaci || !podaci.uspjeh) {
					if (greska) {
						greska.hidden = false;
						greska.textContent = (podaci && podaci.poruka) || tekst.greska;
					}
					kuponUToku = false;
					primijeni.disabled = false;
					return;
				}
				window.location.reload();
			}).catch(function () {
				if (greska) {
					greska.hidden = false;
					greska.textContent = tekst.greska || '';
				}
				kuponUToku = false;
				primijeni.disabled = false;
			});
		});
	}

	var ukloni = forma.querySelector('[data-blagajna-kupon-ukloni]');
	if (ukloni) {
		ukloni.addEventListener('click', function (dogadaj) {
			dogadaj.preventDefault();
			var kod = forma.querySelector('.blagajna-kupon__uspjeh strong');
			posalji(tekst.bezKupona, {
				nonce: tekst.nonceKosarica,
				kupon: kod ? kod.textContent : '',
			}).then(function () {
				window.location.reload();
			});
		});
	}

	var prijava = document.querySelector('[data-blagajna-prijava-forma]');
	if (prijava) {
		prijava.addEventListener('submit', function (dogadaj) {
			dogadaj.preventDefault();
			var greska = prijava.querySelector('[data-blagajna-prijava-greska]');
			posalji(tekst.prijava, {
				nonce: tekst.nonce,
				korisnik: prijava.korisnik.value,
				lozinka: prijava.lozinka.value,
			}).then(function (podaci) {
				if (!podaci || !podaci.success) {
					if (greska) {
						greska.hidden = false;
						greska.textContent = (podaci && podaci.data && podaci.data.poruka) || tekst.greska;
					}
					return;
				}
				if (preklop) {
					preklop.toast(tekst.prijavaUspjeh || 'Uspješna prijava');
				}
				window.location.reload();
			});
		});
	}

	function nacrtajPaketomate(mjesta) {
		var popis = document.querySelector('[data-blagajna-paketomat-popis]');
		var prazno = document.querySelector('[data-blagajna-paketomat-prazno]');
		if (!popis) {
			return;
		}
		popis.innerHTML = '';
		(mjesta || []).forEach(function (mjesto) {
			var stavka = document.createElement('li');
			var gumb = document.createElement('button');
			gumb.type = 'button';
			gumb.className = 'blagajna-paketomat-popis__stavka';
			gumb.setAttribute('data-blagajna-paketomat-odaberi', mjesto.id || '');
			gumb.textContent = mjesto.prikaz || mjesto.naziv || '';
			stavka.appendChild(gumb);
			popis.appendChild(stavka);
		});
		if (prazno) {
			prazno.hidden = Boolean(mjesta && mjesta.length);
		}
	}

	function ucitajPaketomate(upit) {
		if (!tekst.paketomati) {
			return;
		}
		posalji(tekst.paketomati, {
			nonce: tekst.nonce,
			upit: upit || '',
		}).then(function (podaci) {
			var mjesta = podaci && podaci.success && podaci.data ? podaci.data.mjesta : [];
			nacrtajPaketomate(mjesta);
		});
	}

	var pretragaPaketa = document.querySelector('[data-blagajna-paketomat-pretraga]');
	if (pretragaPaketa) {
		pretragaPaketa.addEventListener('input', function () {
			ucitajPaketomate(pretragaPaketa.value);
		});
	}

	document.addEventListener('click', function (dogadaj) {
		var cilj = dogadaj.target;
		if (!(cilj instanceof Element)) {
			return;
		}
		if (cilj.closest('[data-blagajna-paketomat]')) {
			ucitajPaketomate(pretragaPaketa ? pretragaPaketa.value : '');
		}
		var odabir = cilj.closest('[data-blagajna-paketomat-odaberi]');
		if (!odabir) {
			return;
		}
		var id = odabir.getAttribute('data-blagajna-paketomat-odaberi') || '';
		posalji(tekst.paketomat, {
			nonce: tekst.nonce,
			paketomat: id,
		}).then(function (podaci) {
			if (!podaci || !podaci.success || !podaci.data) {
				return;
			}
			var skriveniId = forma.querySelector('[data-blagajna-paketomat-id]');
			var skriveniNaziv = forma.querySelector('[data-blagajna-paketomat-vrijednost]');
			if (skriveniId) {
				skriveniId.value = podaci.data.id || '';
			}
			if (skriveniNaziv) {
				skriveniNaziv.value = podaci.data.paketomat || '';
			}
			forma.querySelectorAll('[data-blagajna-paketomat-prikaz]').forEach(function (cilj) {
				cilj.textContent = podaci.data.paketomat || '';
			});
			osvjeziPaketomat();
			if (window.jQuery) {
				window.jQuery(document.body).trigger('update_checkout');
			}
			if (preklop) {
				preklop.zatvori(document.getElementById('blagajna-paketomat'));
			}
		});
	});

	forma.addEventListener('submit', function (dogadaj) {
		kopirajNaplatu();
		var prvi = null;
		forma.querySelectorAll('input[required], select[required]').forEach(function (polje) {
			var omot = polje.closest('.blagajna-polje');
			var prazno = !polje.value;
			if (omot) {
				omot.classList.toggle('blagajna-polje--greska', prazno);
			}
			if (prazno && !prvi && polje.offsetParent !== null) {
				prvi = polje;
			}
		});
		if (paketomatOdabran()) {
			var paket = forma.querySelector('[data-blagajna-paketomat-id]');
			if (paket && !paket.value) {
				dogadaj.preventDefault();
				otvori('blagajna-paketomat', forma.querySelector('[data-blagajna-paketomat]'));
				return;
			}
		}
		if (prvi) {
			dogadaj.preventDefault();
			prvi.scrollIntoView({ block: 'center' });
			prvi.focus();
			return;
		}
		forma.querySelectorAll('[name="woocommerce_checkout_place_order"]').forEach(function (gumb) {
			gumb.disabled = true;
		});
	});

	if (window.jQuery) {
		window.jQuery(document.body).on('updated_checkout', function () {
			osvjeziOdabir();
			osvjeziPaketomat();
			osvjeziUkupno();
			osvjeziApple();
		});
		window.jQuery(document.body).on('checkout_error', function () {
			forma.querySelectorAll('[name="woocommerce_checkout_place_order"]').forEach(function (gumb) {
				gumb.disabled = false;
			});
			var greska = document.querySelector('.woocommerce-error, .woocommerce-NoticeGroup-checkout');
			if (greska) {
				greska.scrollIntoView({ block: 'center' });
			}
		});
	}

	osvjeziApple();
	osvjeziOdabir();
	osvjeziPaketomat();
})();
