(function () {
	'use strict';

	var tekst = window.farmaceutRacun || {};
	var preklop = window.farmaceutPreklop;

	function toast(poruka) {
		if (poruka && preklop && typeof preklop.toast === 'function') {
			preklop.toast(poruka);
		}
	}

	function porukaPolja(polje, poruka) {
		var okvir = polje.closest('.polje') || polje.closest('.racun-kvacica');
		if (!okvir) {
			return;
		}
		okvir.classList.toggle('polje--greska', Boolean(poruka));
		var postojeca = okvir.querySelector('.polje__greska');
		if (!poruka) {
			if (postojeca) {
				postojeca.remove();
			}
			return;
		}
		if (!postojeca) {
			postojeca = document.createElement('span');
			postojeca.className = 'polje__greska';
			okvir.appendChild(postojeca);
		}
		postojeca.textContent = poruka;
	}

	function provjeriObrazac(obrazac) {
		var valjan = true;
		obrazac.querySelectorAll('input, select, textarea').forEach(function (polje) {
			if (polje.disabled || polje.type === 'hidden' || polje.type === 'checkbox' || polje.type === 'submit') {
				return;
			}
			if (polje.required && !String(polje.value || '').trim()) {
				porukaPolja(polje, tekst.obavezno || '');
				valjan = false;
				return;
			}
			if (polje.type === 'email' && polje.value && !polje.checkValidity()) {
				porukaPolja(polje, tekst.email || '');
				valjan = false;
				return;
			}
			porukaPolja(polje, '');
		});
		var uvjeti = obrazac.querySelector('input[name="farmaceut_uvjeti"]');
		if (uvjeti && !uvjeti.checked) {
			porukaPolja(uvjeti, tekst.uvjeti || '');
			valjan = false;
		} else if (uvjeti) {
			porukaPolja(uvjeti, '');
		}
		if (!valjan) {
			var prva = obrazac.querySelector('.polje--greska input, .polje--greska select, .polje--greska textarea, .racun-kvacica.polje--greska input');
			if (prva && typeof prva.scrollIntoView === 'function') {
				prva.scrollIntoView({ block: 'center' });
			}
			if (prva && typeof prva.focus === 'function') {
				prva.focus();
			}
		}
		return valjan;
	}

	toast(tekst.prijava);
	toast(tekst.odjava);
	toast(tekst.spremljeno);
	if (!tekst.spremljeno && document.querySelector('.woocommerce-message')) {
		toast('Promjene su spremljene.');
	}

	document.querySelectorAll('[data-racun-lozinka]').forEach(function (gumb) {
		gumb.addEventListener('click', function () {
			var polje = document.getElementById(gumb.getAttribute('aria-controls') || '');
			if (!polje) {
				return;
			}
			var vidljivo = polje.type === 'text';
			polje.type = vidljivo ? 'password' : 'text';
			gumb.setAttribute('aria-pressed', vidljivo ? 'false' : 'true');
			var skriveno = gumb.querySelector('[data-racun-oko="skriveno"]');
			var otvoreno = gumb.querySelector('[data-racun-oko="vidljivo"]');
			if (skriveno) {
				skriveno.hidden = !vidljivo;
			}
			if (otvoreno) {
				otvoreno.hidden = vidljivo;
			}
			var natpis = gumb.querySelector('.screen-reader-text');
			if (natpis) {
				natpis.textContent = vidljivo ? (tekst.prikazi || '') : (tekst.sakrij || '');
			}
		});
	});

	document.querySelectorAll('[data-racun-obrazac]').forEach(function (obrazac) {
		obrazac.addEventListener('submit', function (dogadaj) {
			if (!provjeriObrazac(obrazac)) {
				dogadaj.preventDefault();
				return;
			}
			obrazac.setAttribute('aria-busy', 'true');
		});
	});

	document.querySelectorAll('[data-racun-natrag]').forEach(function (veza) {
		veza.addEventListener('click', function (dogadaj) {
			var referer = document.referrer;
			if (!referer || window.history.length < 2) {
				return;
			}
			try {
				var url = new URL(referer);
				if (url.origin !== window.location.origin || url.href === window.location.href) {
					return;
				}
			} catch (greska) {
				void greska;
				return;
			}
			dogadaj.preventDefault();
			window.history.back();
		});
	});

	var zeljaBroj = document.querySelector('[data-racun-zelja-broj]');
	if (zeljaBroj) {
		try {
			var lista = JSON.parse(window.localStorage.getItem('farmaceut_lista_zelja') || '[]');
			if (Array.isArray(lista) && lista.length) {
				zeljaBroj.hidden = false;
				zeljaBroj.textContent = String(lista.length);
			}
		} catch (greska) {
			zeljaBroj.hidden = true;
			void greska;
		}
	}

	document.querySelectorAll('[data-racun-info]').forEach(function (gumb) {
		gumb.addEventListener('click', function () {
			var popup = document.getElementById(gumb.getAttribute('data-racun-info') || '');
			if (popup && preklop && typeof preklop.otvori === 'function') {
				preklop.otvori(popup, gumb);
			}
		});
	});

	if (window.location.hash === '#registracija') {
		var registracija = document.getElementById('registracija');
		if (registracija && typeof registracija.scrollIntoView === 'function') {
			registracija.scrollIntoView();
		}
	}
})();
