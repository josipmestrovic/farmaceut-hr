(function () {
	'use strict';

	var toast = document.querySelector('[data-preklop-toast]');
	var toastTimer = 0;
	var otvoreni = null;
	var okidac = null;

	function fokusabilni(korijen) {
		if (!korijen) {
			return [];
		}
		return Array.prototype.slice.call(
			korijen.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')
		).filter(function (cvor) {
			return !cvor.hidden && cvor.getAttribute('aria-hidden') !== 'true';
		});
	}

	function zakljucaj(ukljuceno) {
		document.body.classList.toggle('preklop-otvoren', ukljuceno);
	}

	function zatvori(korijen) {
		var cilj = korijen || otvoreni;
		if (!cilj || cilj.hidden) {
			return;
		}
		cilj.hidden = true;
		if (otvoreni === cilj) {
			otvoreni = null;
			zakljucaj(false);
			if (okidac && typeof okidac.focus === 'function') {
				okidac.focus();
			}
			okidac = null;
		}
	}

	function otvori(korijen, izvor) {
		if (!korijen) {
			return;
		}
		if (otvoreni && otvoreni !== korijen) {
			zatvori(otvoreni);
		}
		okidac = izvor || document.activeElement;
		otvoreni = korijen;
		korijen.hidden = false;
		zakljucaj(true);
		var okvir = korijen.querySelector('.preklop__okvir');
		var prvi = fokusabilni(korijen)[0];
		if (prvi) {
			prvi.focus();
		} else if (okvir) {
			okvir.focus();
		}
	}

	function fokusUToastu() {
		return Boolean(toast && toast.contains(document.activeElement));
	}

	function vratiFokusUPreklop() {
		if (!otvoreni) {
			return;
		}
		var prvi = fokusabilni(otvoreni)[0];
		var okvir = otvoreni.querySelector('.preklop__okvir');
		if (prvi) {
			prvi.focus();
		} else if (okvir) {
			okvir.focus();
		}
	}

	function zatvoriToast() {
		if (!toast || toast.hidden) {
			return;
		}
		var vratiti = fokusUToastu();
		toast.hidden = true;
		if (vratiti) {
			vratiFokusUPreklop();
		}
	}

	function dozvoljeniFokus() {
		var stavke = otvoreni ? fokusabilni(otvoreni) : [];
		if (toast && !toast.hidden) {
			stavke = stavke.concat(fokusabilni(toast));
		}
		return stavke;
	}

	function unutarPreklopa(cvor) {
		if (!cvor) {
			return false;
		}
		if (otvoreni && otvoreni.contains(cvor)) {
			return true;
		}
		return Boolean(toast && !toast.hidden && toast.contains(cvor));
	}

	function pokaziToast(poruka, greska) {
		if (!toast || !poruka) {
			return;
		}
		var tekst = toast.querySelector('[data-preklop-toast-tekst]');
		if (tekst) {
			tekst.textContent = poruka;
		}
		toast.hidden = false;
		toast.classList.toggle('preklop-toast--greska', Boolean(greska));
		window.clearTimeout(toastTimer);
		toastTimer = window.setTimeout(zatvoriToast, 4000);
	}

	document.addEventListener('click', function (dogadaj) {
		var zasto = dogadaj.target.closest('[data-zasto-racun]');
		if (zasto) {
			otvori(document.querySelector('[data-zasto-racun-popup]'), zasto);
			zasto.setAttribute('aria-expanded', 'true');
			return;
		}
		var zatvarac = dogadaj.target.closest('[data-preklop-zatvori]');
		if (zatvarac) {
			var korijen = zatvarac.closest('[data-preklop]');
			var gumbi = document.querySelectorAll('[data-zasto-racun]');
			zatvori(korijen);
			gumbi.forEach(function (gumb) {
				gumb.setAttribute('aria-expanded', 'false');
			});
		}
		if (dogadaj.target.closest('[data-preklop-toast-zatvori]')) {
			zatvoriToast();
		}
	});

	document.addEventListener('keydown', function (dogadaj) {
		if (dogadaj.key === 'Escape') {
			if (otvoreni) {
				var gumbi = document.querySelectorAll('[data-zasto-racun]');
				zatvori(otvoreni);
				gumbi.forEach(function (gumb) {
					gumb.setAttribute('aria-expanded', 'false');
				});
			}
			zatvoriToast();
			return;
		}
		if (dogadaj.key !== 'Tab' || !otvoreni) {
			return;
		}
		var stavke = dozvoljeniFokus();
		if (!stavke.length) {
			dogadaj.preventDefault();
			return;
		}
		var prvi = stavke[0];
		var zadnji = stavke[stavke.length - 1];
		if (!unutarPreklopa(document.activeElement)) {
			dogadaj.preventDefault();
			(dogadaj.shiftKey ? zadnji : prvi).focus();
			return;
		}
		if (dogadaj.shiftKey && document.activeElement === prvi) {
			dogadaj.preventDefault();
			zadnji.focus();
		} else if (!dogadaj.shiftKey && document.activeElement === zadnji) {
			dogadaj.preventDefault();
			prvi.focus();
		}
	});

	document.addEventListener('focusin', function (dogadaj) {
		if (!otvoreni || unutarPreklopa(dogadaj.target)) {
			return;
		}
		vratiFokusUPreklop();
	});

	window.farmaceutPreklop = {
		otvori: otvori,
		zatvori: zatvori,
		toast: pokaziToast,
		zatvoriToast: zatvoriToast,
	};
})();
