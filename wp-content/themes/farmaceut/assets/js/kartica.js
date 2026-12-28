(function () {
	var dijalog = document.getElementById('kartica-opcije');
	var popis = dijalog ? dijalog.querySelector('[data-kartica-popis]') : null;
	var naslov = dijalog ? dijalog.querySelector('[data-kartica-naslov]') : null;
	var dodajOpciju = dijalog ? dijalog.querySelector('[data-kartica-dodaj-opciju]') : null;

	function ajaxUrl() {
		if (window.farmaceutKartica && window.farmaceutKartica.ajax) {
			return window.farmaceutKartica.ajax;
		}
		return '/?wc-ajax=add_to_cart';
	}

	function osvjeziKosaricu(podaci) {
		if (window.jQuery) {
			window.jQuery(document.body).trigger('added_to_cart', [podaci.fragments, podaci.cart_hash]);
		}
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
				if (podaci && podaci.fragments) {
					osvjeziKosaricu(podaci);
				}
				return podaci;
			})
			.finally(function () {
				if (gumb) {
					gumb.disabled = false;
				}
			});
	}

	document.addEventListener('click', function (dogadaj) {
		var gumb = dogadaj.target.closest('[data-kartica-dodaj]');
		if (!gumb || gumb.disabled) {
			return;
		}
		var tijelo = new URLSearchParams();
		tijelo.set('product_id', gumb.getAttribute('data-proizvod') || '');
		tijelo.set('quantity', '1');
		dodaj(tijelo, gumb);
	});

	function otvoriOpcije(gumb) {
		if (!dijalog || !popis || !naslov || typeof dijalog.showModal !== 'function') {
			return;
		}
		var varijacije = [];
		try {
			varijacije = JSON.parse(gumb.getAttribute('data-varijacije') || '[]');
		} catch (greska) {
			varijacije = [];
			void greska;
		}
		naslov.textContent = gumb.getAttribute('data-naziv') || '';
		popis.replaceChildren();
		var oznacena = false;
		varijacije.forEach(function (varijacija) {
			var stavka = document.createElement('li');
			stavka.className = 'kartica-opcije__stavka';
			var unos = document.createElement('input');
			unos.type = 'radio';
			unos.name = 'kartica-varijacija';
			unos.value = String(varijacija.id);
			unos.disabled = !varijacija.dostupna;
			unos.id = 'kartica-varijacija-' + String(varijacija.id);
			if (varijacija.atributi) {
				unos.setAttribute('data-atributi', JSON.stringify(varijacija.atributi));
			}
			if (!oznacena && varijacija.dostupna) {
				unos.checked = true;
				oznacena = true;
			}
			var natpis = document.createElement('label');
			natpis.setAttribute('for', unos.id);
			natpis.textContent = varijacija.naziv + (varijacija.cijena ? ' — ' + varijacija.cijena : '');
			stavka.appendChild(unos);
			stavka.appendChild(natpis);
			popis.appendChild(stavka);
		});
		dijalog.showModal();
	}

	document.addEventListener('click', function (dogadaj) {
		var gumb = dogadaj.target.closest('[data-kartica-opcije]');
		if (!gumb || gumb.disabled) {
			return;
		}
		otvoriOpcije(gumb);
	});

	if (dijalog) {
		dijalog.addEventListener('click', function (dogadaj) {
			if (dogadaj.target === dijalog) {
				dijalog.close();
			}
		});
		var zatvori = dijalog.querySelector('[data-kartica-zatvori]');
		if (zatvori) {
			zatvori.addEventListener('click', function () {
				dijalog.close();
			});
		}
	}

	if (dodajOpciju) {
		dodajOpciju.addEventListener('click', function () {
			var odabrana = dijalog ? dijalog.querySelector('input[name="kartica-varijacija"]:checked') : null;
			if (!odabrana) {
				return;
			}
			var tijelo = new URLSearchParams();
			// WooCommerce AJAX prima ID varijacije kao product_id.
			tijelo.set('product_id', odabrana.value);
			tijelo.set('quantity', '1');
			dodaj(tijelo, dodajOpciju).then(function (podaci) {
				if (dijalog && podaci && !podaci.error) {
					dijalog.close();
				}
			});
		});
	}
})();
