(function () {
	'use strict';

	var tekst = window.farmaceutWishlist || {};
	var preklop = window.farmaceutPreklop || null;
	var idovi = Array.isArray(tekst.idovi) ? tekst.idovi.map(String) : [];
	var uTijeku = false;

	function toast(poruka, greska) {
		if (preklop && poruka) {
			preklop.toast(poruka, Boolean(greska));
		}
	}

	function posalji(radnja, proizvod) {
		var tijelo = new URLSearchParams();
		tijelo.set('action', 'farmaceut_wishlist');
		tijelo.set('nonce', tekst.nonce || '');
		tijelo.set('radnja', radnja);
		if (proizvod) {
			tijelo.set('proizvod', String(proizvod));
		}
		return fetch(tekst.ajax || '/wp-admin/admin-ajax.php', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: tijelo.toString(),
		}).then(function (odgovor) {
			return odgovor.json();
		});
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
	}

	function osvjeziSrca() {
		document.querySelectorAll('[data-zelja-gumb], [data-pdp-zelja]').forEach(function (gumb) {
			var id = gumb.getAttribute('data-proizvod') || '';
			if (!id) {
				var korijen = document.querySelector('.pdp-proizvod');
				id = korijen ? (korijen.getAttribute('id') || '').replace('product-', '') : '';
			}
			var ima = idovi.indexOf(String(id)) !== -1;
			gumb.setAttribute('aria-pressed', ima ? 'true' : 'false');
			gumb.setAttribute('aria-label', ima ? (tekst.ukloniOznaka || '') : (tekst.dodajOznaka || ''));
			gumb.classList.toggle('je-spremljeno', ima);
		});
	}

	function osvjeziBroj(broj) {
		document.querySelectorAll('[data-racun-zelja-broj], [data-zelja-broj-zaglavlje]').forEach(function (cvor) {
			var oznaka = broj > 99 ? '99+' : String(broj);
			cvor.hidden = broj < 1;
			cvor.textContent = broj < 1 ? '' : oznaka;
		});
	}

	function zamijeniSadrzaj(html) {
		var trenutni = document.querySelector('[data-zelja-sadrzaj]');
		if (!trenutni || !html) {
			return;
		}
		var prekidac = document.querySelector('[data-zelja-filter]');
		var samo = Boolean(prekidac && prekidac.checked);
		var omot = document.createElement('div');
		omot.innerHTML = html;
		if (omot.firstElementChild) {
			trenutni.replaceWith(omot.firstElementChild);
			var novi = document.querySelector('[data-zelja-filter]');
			if (novi) {
				novi.checked = samo;
			}
			primijeniFilter();
		}
	}

	function primijeniFilter() {
		var prekidac = document.querySelector('[data-zelja-filter]');
		var samo = Boolean(prekidac && prekidac.checked);
		var vidljivo = 0;
		document.querySelectorAll('[data-zelja-stavka]').forEach(function (stavka) {
			var dostupno = stavka.getAttribute('data-dostupno') === '1';
			var sakrij = samo && !dostupno;
			stavka.hidden = sakrij;
			if (!sakrij) {
				vidljivo += 1;
			}
		});
		var prazno = document.querySelector('[data-zelja-filter-prazno]');
		if (prazno) {
			prazno.hidden = !(samo && vidljivo === 0);
		}
	}

	function obradi(odgovor) {
		if (!odgovor || !odgovor.success || !odgovor.data) {
			toast((odgovor && odgovor.data && odgovor.data.poruka) || tekst.greska || '', true);
			return null;
		}
		if (Array.isArray(odgovor.data.idovi)) {
			idovi = odgovor.data.idovi.map(String);
		}
		osvjeziSrca();
		osvjeziBroj(Number(odgovor.data.broj || 0));
		if (odgovor.data.html) {
			zamijeniSadrzaj(odgovor.data.html);
		}
		primijeniFragmente(odgovor.data.fragmenti);
		return odgovor.data;
	}

	function zakljucaj() {
		if (uTijeku) {
			return false;
		}
		uTijeku = true;
		return true;
	}

	function otkljucaj() {
		uTijeku = false;
	}

	document.addEventListener('click', function (dogadaj) {
		var srce = dogadaj.target.closest('[data-zelja-gumb], [data-pdp-zelja]');
		if (srce) {
			dogadaj.preventDefault();
			if (!zakljucaj()) {
				return;
			}
			var id = srce.getAttribute('data-proizvod') || '';
			if (!id) {
				var korijen = document.querySelector('.pdp-proizvod');
				id = korijen ? (korijen.getAttribute('id') || '').replace('product-', '') : '';
			}
			posalji('prebaci', id).then(function (odgovor) {
				var podaci = obradi(odgovor);
				if (podaci) {
					toast(podaci.poruka || '');
				}
			}).catch(function () {
				toast(tekst.greska || '', true);
			}).finally(otkljucaj);
			return;
		}

		var ukloni = dogadaj.target.closest('[data-zelja-ukloni]');
		if (ukloni) {
			if (!zakljucaj()) {
				return;
			}
			posalji('ukloni', ukloni.getAttribute('data-proizvod')).then(function (odgovor) {
				var podaci = obradi(odgovor);
				if (podaci) {
					toast(podaci.poruka || tekst.uklonjeno || '');
				}
			}).catch(function () {
				toast(tekst.greska || '', true);
			}).finally(otkljucaj);
			return;
		}

		var uKosaricu = dogadaj.target.closest('[data-zelja-kosarica]');
		if (uKosaricu && !uKosaricu.disabled) {
			if (!zakljucaj()) {
				return;
			}
			var proizvodId = uKosaricu.getAttribute('data-proizvod') || '';
			uKosaricu.disabled = true;
			posalji('kosarica', proizvodId).then(function (odgovor) {
				var podaci = obradi(odgovor);
				if (podaci && preklop) {
					var popup = document.querySelector('[data-dodano]');
					var fokus = document.querySelector('[data-zelja-kosarica][data-proizvod="' + proizvodId + '"]');
					if (fokus && fokus.disabled) {
						fokus = document.querySelector('[data-zelja-ukloni][data-proizvod="' + proizvodId + '"]') || fokus;
					}
					if (popup) {
						preklop.otvori(popup, fokus || uKosaricu);
					}
				}
			}).catch(function () {
				toast(tekst.greska || '', true);
			}).finally(function () {
				uKosaricu.disabled = false;
				otkljucaj();
			});
			return;
		}

		var sve = dogadaj.target.closest('[data-zelja-sve]');
		if (sve) {
			if (!zakljucaj()) {
				return;
			}
			sve.disabled = true;
			posalji('sve').then(function (odgovor) {
				var podaci = obradi(odgovor);
				if (podaci) {
					toast(podaci.poruka || '');
				}
			}).catch(function () {
				toast(tekst.greska || '', true);
			}).finally(function () {
				sve.disabled = false;
				otkljucaj();
			});
			return;
		}

		var callout = dogadaj.target.closest('[data-zelja-callout]');
		if (callout && preklop) {
			preklop.otvori(document.querySelector('[data-zelja-callout-popup]'), callout);
			callout.setAttribute('aria-expanded', 'true');
			return;
		}

		var isprazni = dogadaj.target.closest('[data-zelja-isprazni]');
		if (isprazni && preklop) {
			preklop.otvori(document.querySelector('[data-zelja-ukloni-popup]'), isprazni);
			isprazni.setAttribute('aria-expanded', 'true');
			return;
		}

		var potvrda = dogadaj.target.closest('[data-zelja-isprazni-potvrda]');
		if (potvrda) {
			if (!zakljucaj()) {
				return;
			}
			posalji('isprazni').then(function (odgovor) {
				var podaci = obradi(odgovor);
				if (podaci && preklop) {
					preklop.zatvori(document.querySelector('[data-zelja-ukloni-popup]'));
					toast(podaci.poruka || '');
				}
			}).catch(function () {
				toast(tekst.greska || '', true);
			}).finally(otkljucaj);
		}
	});

	function zatvoriOznake() {
		document.querySelectorAll('[data-zelja-callout], [data-zelja-isprazni]').forEach(function (gumb) {
			gumb.setAttribute('aria-expanded', 'false');
		});
	}

	document.addEventListener('click', function (dogadaj) {
		if (dogadaj.target.closest('[data-preklop-zatvori]')) {
			window.setTimeout(zatvoriOznake, 0);
		}
	});

	document.addEventListener('keydown', function (dogadaj) {
		if (dogadaj.key === 'Escape') {
			window.setTimeout(zatvoriOznake, 0);
		}
	});

	document.addEventListener('change', function (dogadaj) {
		if (dogadaj.target && dogadaj.target.matches('[data-zelja-filter]')) {
			primijeniFilter();
		}
	});

	osvjeziSrca();
	osvjeziBroj(Number(tekst.broj || 0));
})();
