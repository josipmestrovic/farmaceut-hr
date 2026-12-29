(function () {
	var korijen = document.querySelector('[data-mega]');
	var okidaci = document.querySelectorAll('[data-mega-okidac]');
	var otvaranje = 0;
	var zatvaranje = 0;
	var aktivni = '';
	var prviDodir = false;
	var zanemariFokus = false;

	function ploca(ime) {
		return korijen ? korijen.querySelector('[data-mega-ploca="' + ime + '"]') : null;
	}

	function okidacZa(ime) {
		return document.querySelector('[data-mega-okidac="' + ime + '"]');
	}

	function zatvori(vratiFokus) {
		var prethodni = aktivni;
		var unutra = !!(korijen && document.activeElement && korijen.contains(document.activeElement));
		window.clearTimeout(otvaranje);
		window.clearTimeout(zatvaranje);
		aktivni = '';
		prviDodir = false;
		if (!korijen) {
			return;
		}
		korijen.hidden = true;
		korijen.querySelectorAll('[data-mega-ploca]').forEach(function (stavka) {
			stavka.hidden = true;
		});
		okidaci.forEach(function (okidac) {
			okidac.setAttribute('aria-expanded', 'false');
		});
		if (vratiFokus && unutra && prethodni) {
			var okidac = okidacZa(prethodni);
			if (okidac) {
				zanemariFokus = true;
				okidac.focus();
				zanemariFokus = false;
			}
		}
	}

	function otvori(ime) {
		if (!korijen || !ploca(ime)) {
			return;
		}
		aktivni = ime;
		korijen.hidden = false;
		korijen.querySelectorAll('[data-mega-ploca]').forEach(function (stavka) {
			stavka.hidden = stavka.getAttribute('data-mega-ploca') !== ime;
		});
		okidaci.forEach(function (okidac) {
			okidac.setAttribute('aria-expanded', okidac.getAttribute('data-mega-okidac') === ime ? 'true' : 'false');
		});
	}

	function zakaziOtvaranje(ime) {
		window.clearTimeout(zatvaranje);
		window.clearTimeout(otvaranje);
		otvaranje = window.setTimeout(function () {
			otvori(ime);
		}, 180);
	}

	function zakaziZatvaranje() {
		window.clearTimeout(otvaranje);
		window.clearTimeout(zatvaranje);
		zatvaranje = window.setTimeout(function () {
			zatvori(false);
		}, 250);
	}

	okidaci.forEach(function (okidac) {
		var ime = okidac.getAttribute('data-mega-okidac') || '';
		okidac.setAttribute('aria-expanded', 'false');
		okidac.setAttribute('aria-haspopup', 'true');

		okidac.addEventListener('mouseenter', function () {
			zakaziOtvaranje(ime);
		});
		okidac.addEventListener('pointerdown', function () {
			prviDodir = window.matchMedia('(hover: none)').matches && aktivni !== ime;
		});
		okidac.addEventListener('pointercancel', function () {
			prviDodir = false;
		});
		okidac.addEventListener('focus', function () {
			if (zanemariFokus) {
				return;
			}
			otvori(ime);
		});
		okidac.addEventListener('click', function (dogadaj) {
			if (window.matchMedia('(hover: none)').matches && prviDodir && dogadaj.detail !== 0) {
				dogadaj.preventDefault();
				otvori(ime);
			}
			prviDodir = false;
		});
		okidac.addEventListener('keydown', function (dogadaj) {
			prviDodir = false;
			if (dogadaj.key === 'ArrowDown') {
				dogadaj.preventDefault();
				otvori(ime);
				var prva = ploca(ime) ? ploca(ime).querySelector('a') : null;
				if (prva) {
					prva.focus();
				}
			}
		});
	});

	if (korijen) {
		korijen.addEventListener('mouseenter', function () {
			window.clearTimeout(zatvaranje);
		});
		korijen.addEventListener('mouseleave', zakaziZatvaranje);
		korijen.addEventListener('keydown', function (dogadaj) {
			var veze = Array.prototype.slice.call(korijen.querySelectorAll('[data-mega-ploca]:not([hidden]) a'));
			var indeks = veze.indexOf(document.activeElement);
			if (dogadaj.key === 'ArrowDown' || dogadaj.key === 'ArrowRight') {
				dogadaj.preventDefault();
				if (veze[indeks + 1]) {
					veze[indeks + 1].focus();
				}
			}
			if (dogadaj.key === 'ArrowUp' || dogadaj.key === 'ArrowLeft') {
				dogadaj.preventDefault();
				if (veze[indeks - 1]) {
					veze[indeks - 1].focus();
				}
			}
		});
	}

	okidaci.forEach(function (okidac) {
		okidac.addEventListener('mouseleave', zakaziZatvaranje);
	});

	document.addEventListener(
		'keydown',
		function (dogadaj) {
			var sloj;
			if (dogadaj.key !== 'Escape' || !aktivni) {
				return;
			}
			sloj = document.querySelector('[data-pretraga-sloj]');
			if (sloj && !sloj.hidden) {
				return;
			}
			var padajuci = document.activeElement && document.activeElement.closest('[data-padajuci]');
			var gumbPadajuci = padajuci ? padajuci.querySelector('[data-padajuci-gumb]') : null;
			if (gumbPadajuci && gumbPadajuci.getAttribute('aria-expanded') === 'true') {
				return;
			}
			dogadaj.stopImmediatePropagation();
			document.querySelectorAll('[data-padajuci]').forEach(function (blok) {
				var gumb = blok.querySelector('[data-padajuci-gumb]');
				var plocaPadajuca = blok.querySelector('[data-padajuci-ploca]');
				if (gumb) {
					gumb.setAttribute('aria-expanded', 'false');
				}
				if (plocaPadajuca) {
					plocaPadajuca.hidden = true;
				}
			});
			zatvori(true);
		},
		true
	);

	document.addEventListener('click', function (dogadaj) {
		if (!aktivni) {
			return;
		}
		if (dogadaj.target.closest('[data-mega]') || dogadaj.target.closest('[data-mega-okidac]')) {
			return;
		}
		zatvori(false);
	});

	var izbornik = document.getElementById('zaglavlje-izbornik');
	var stabloEl = document.querySelector('[data-mega-stablo]');
	var drill = document.querySelector('[data-izbornik-drill]');
	var natrag = document.querySelector('[data-izbornik-natrag]');
	var chevron = document.getElementById('izbornik-drill-chevron');
	var stablo = [];
	try {
		stablo = stabloEl ? JSON.parse(stabloEl.textContent || '[]') : [];
	} catch (e) {
		stablo = [];
		void e;
	}
	var put = [];
	var okidaciDrilla = [];

	function trenutnaRazina() {
		var razina = stablo;
		put.forEach(function (korak) {
			razina = korak.djeca || [];
		});
		return razina;
	}

	function fokusirajNatrag() {
		if (natrag) {
			natrag.focus();
		}
	}

	function crtajDrill() {
		if (!izbornik || !drill) {
			return;
		}
		var naslov = put.length ? put[put.length - 1].naziv : '';
		var url = put.length ? put[put.length - 1].url : '';
		var popis = drill.querySelector('[data-izbornik-drill-popis]');
		var naslovEl = drill.querySelector('[data-izbornik-drill-naslov]');
		var sve = drill.querySelector('[data-izbornik-drill-sve]');
		if (naslovEl) {
			naslovEl.textContent = naslov;
		}
		if (sve) {
			sve.setAttribute('href', url);
		}
		if (!popis) {
			return;
		}
		popis.innerHTML = '';
		trenutnaRazina().forEach(function (stavka) {
			var li = document.createElement('li');
			if (stavka.djeca && stavka.djeca.length) {
				var gumb = document.createElement('button');
				gumb.type = 'button';
				gumb.className = 'zaglavlje-izbornik__drill-stavka';
				gumb.setAttribute('data-izbornik-drill-id', String(stavka.id));
				gumb.textContent = stavka.naziv;
				if (chevron) {
					gumb.appendChild(chevron.content.cloneNode(true));
				}
				gumb.addEventListener('click', function () {
					okidaciDrilla.push(String(stavka.id));
					put.push(stavka);
					crtajDrill();
					fokusirajNatrag();
				});
				li.appendChild(gumb);
			} else {
				var veza = document.createElement('a');
				veza.className = 'zaglavlje-izbornik__drill-stavka';
				veza.href = stavka.url;
				veza.textContent = stavka.naziv;
				li.appendChild(veza);
			}
			popis.appendChild(li);
		});
	}

	function otvoriDrill(stavke, naslov, url) {
		if (!izbornik) {
			return;
		}
		put = [{ naziv: naslov, url: url, djeca: stavke }];
		okidaciDrilla = [];
		izbornik.classList.add('je-drill');
		crtajDrill();
		fokusirajNatrag();
	}

	document.querySelectorAll('[data-izbornik-drill-otvori]').forEach(function (gumb) {
		gumb.addEventListener('click', function () {
			var vrsta = gumb.getAttribute('data-izbornik-drill-otvori');
			if (vrsta === 'kategorije') {
				otvoriDrill(stablo, gumb.getAttribute('data-naslov') || '', gumb.getAttribute('data-url') || '');
			}
		});
	});

	if (natrag) {
		natrag.addEventListener('click', function () {
			if (put.length > 1) {
				var vraceni = okidaciDrilla.pop();
				put.pop();
				crtajDrill();
				var gumb = vraceni && drill ? drill.querySelector('[data-izbornik-drill-id="' + vraceni + '"]') : null;
				if (gumb) {
					gumb.focus();
				} else {
					fokusirajNatrag();
				}
				return;
			}
			put = [];
			okidaciDrilla = [];
			if (izbornik) {
				izbornik.classList.remove('je-drill');
			}
			var korijenGumb = document.querySelector('[data-izbornik-drill-otvori="kategorije"]');
			if (korijenGumb) {
				korijenGumb.focus();
			}
		});
	}

	if (izbornik) {
		izbornik.addEventListener('close', function () {
			put = [];
			okidaciDrilla = [];
			izbornik.classList.remove('je-drill');
		});
	}
})();
