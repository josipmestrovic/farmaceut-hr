/**
 * Ljuska za modal i toast.
 * Modal je nativni dialog. Toast je popover u top layeru.
 */
(function () {
	var toastMjesto = null;
	var zadnjiDodirY = 0;

	function modal() {
		return document.getElementById('farmaceut-modal');
	}

	function spremnik() {
		return document.getElementById('farmaceut-toast-spremnik');
	}

	function modalOtvoren() {
		var dijalog = modal();
		return Boolean(dijalog && dijalog.open);
	}

	function pomakRazmaka() {
		return parseFloat(window.getComputedStyle(document.documentElement).getPropertyValue('--razmak-250')) || 0;
	}

	function osvjeziToastProstor() {
		var korijen = spremnik();
		var zauzeto = 0;
		if (modalOtvoren() && korijen && korijen.querySelector('.toast')) {
			zauzeto = Math.ceil(korijen.getBoundingClientRect().bottom) + pomakRazmaka();
		}
		document.documentElement.style.setProperty('--toast-zauzeto', zauzeto + 'px');
	}

	function otvoriPopover() {
		var korijen = spremnik();
		if (!korijen) {
			return;
		}
		if (typeof korijen.showPopover === 'function') {
			if (!korijen.matches(':popover-open')) {
				korijen.showPopover();
			}
			return;
		}
		korijen.classList.add('toast-spremnik--otvoren');
	}

	function zatvoriPopoverAkoPrazan() {
		var korijen = spremnik();
		if (!korijen || korijen.querySelector('.toast')) {
			return;
		}
		if (typeof korijen.hidePopover === 'function' && korijen.matches(':popover-open')) {
			korijen.hidePopover();
		}
		korijen.classList.remove('toast-spremnik--otvoren');
	}

	function premjestiToast(cilj) {
		var korijen = spremnik();
		if (!korijen || !cilj || korijen.parentNode === cilj) {
			return;
		}
		if (typeof korijen.hidePopover === 'function' && korijen.matches(':popover-open')) {
			korijen.hidePopover();
		}
		cilj.appendChild(korijen);
		if (korijen.querySelector('.toast')) {
			otvoriPopover();
		}
	}

	function otvoriModal() {
		var dijalog = modal();
		if (!dijalog || dijalog.open || typeof dijalog.showModal !== 'function') {
			return;
		}
		document.documentElement.classList.add('modal-otvoren');
		dijalog.showModal();
		premjestiToast(dijalog);
		osvjeziToastProstor();
	}

	function zatvoriModal() {
		var dijalog = modal();
		if (!dijalog || !dijalog.open) {
			return;
		}
		dijalog.close();
		nakonZatvaranjaModala();
	}

	function nakonZatvaranjaModala() {
		var dijalog = modal();
		if (dijalog && dijalog.open) {
			return;
		}
		document.documentElement.classList.remove('modal-otvoren');
		if (toastMjesto) {
			premjestiToast(toastMjesto);
		}
		osvjeziToastProstor();
	}

	function vratiFokusNakonToasta(susjed, okidac) {
		var gumb = susjed ? susjed.querySelector('.toast__zatvori') : null;
		if (gumb) {
			gumb.focus();
			return;
		}
		var dijalog = modal();
		if (dijalog && dijalog.open) {
			var zatvori = dijalog.querySelector('.modal__zatvori');
			if (zatvori) {
				zatvori.focus();
			}
			return;
		}
		if (okidac && typeof okidac.focus === 'function') {
			okidac.focus();
		}
	}

	function toast(tekst, okidac) {
		var korijen = spremnik();
		if (!korijen) {
			return;
		}
		var stavka = document.createElement('div');
		stavka.className = 'toast';
		var ikona = document.createElement('img');
		ikona.src = korijen.getAttribute('data-ikona-provjera') || '';
		ikona.alt = '';
		ikona.width = 18;
		ikona.height = 18;
		var poruka = document.createElement('p');
		poruka.className = 'toast__tekst';
		poruka.textContent = tekst;
		var gumb = document.createElement('button');
		gumb.type = 'button';
		gumb.className = 'toast__zatvori';
		gumb.setAttribute('aria-label', 'Zatvori obavijest');
		var krug = document.createElement('span');
		krug.className = 'toast__zatvori-krug';
		var zatvoriIkona = document.createElement('img');
		zatvoriIkona.src = korijen.getAttribute('data-ikona-zatvori') || '';
		zatvoriIkona.alt = '';
		zatvoriIkona.width = 18;
		zatvoriIkona.height = 18;
		krug.appendChild(zatvoriIkona);
		gumb.appendChild(krug);
		gumb.addEventListener('click', function (dogadaj) {
			dogadaj.stopPropagation();
			var imaoFokus = stavka.contains(document.activeElement);
			var susjed = stavka.nextElementSibling || stavka.previousElementSibling;
			stavka.remove();
			zatvoriPopoverAkoPrazan();
			osvjeziToastProstor();
			if (imaoFokus) {
				vratiFokusNakonToasta(susjed, okidac);
			}
		});
		stavka.appendChild(ikona);
		stavka.appendChild(poruka);
		stavka.appendChild(gumb);
		otvoriPopover();
		korijen.appendChild(stavka);
		osvjeziToastProstor();
	}

	function skrolabilniSpremnik(cilj) {
		if (!(cilj instanceof Element)) {
			return null;
		}
		return cilj.closest('.modal__sadrzaj, .toast-spremnik');
	}

	function jeKontrola(cilj) {
		return cilj instanceof Element && Boolean(cilj.closest('button, a, input, select, textarea, label'));
	}

	function sprijeciPozadinskiDodir(dogadaj) {
		if (!modalOtvoren() || !dogadaj.touches || !dogadaj.touches[0]) {
			return;
		}
		if (jeKontrola(dogadaj.target)) {
			return;
		}
		var skrol = skrolabilniSpremnik(dogadaj.target);
		if (!skrol || skrol.scrollHeight <= skrol.clientHeight) {
			dogadaj.preventDefault();
			return;
		}
		var y = dogadaj.touches[0].clientY;
		var delta = zadnjiDodirY - y;
		zadnjiDodirY = y;
		var naVrhu = skrol.scrollTop <= 0;
		var naDnu = skrol.scrollTop + skrol.clientHeight >= skrol.scrollHeight - 1;
		if ((delta < 0 && naVrhu) || (delta > 0 && naDnu)) {
			dogadaj.preventDefault();
		}
	}

	function zapamtiDodir(dogadaj) {
		if (dogadaj.touches && dogadaj.touches[0]) {
			zadnjiDodirY = dogadaj.touches[0].clientY;
		}
	}

	function pripremi() {
		var korijen = spremnik();
		var dijalog = modal();
		if (korijen) {
			toastMjesto = korijen.parentNode;
		}
		if (!dijalog) {
			return;
		}
		dijalog.addEventListener('close', nakonZatvaranjaModala);
		dijalog.addEventListener('cancel', function () {
			window.setTimeout(nakonZatvaranjaModala, 0);
		});
		dijalog.addEventListener('click', function (dogadaj) {
			var cilj = dogadaj.target;
			if (!(cilj instanceof Element)) {
				return;
			}
			if (cilj === dijalog || !cilj.closest('.modal__okvir, .toast-spremnik')) {
				zatvoriModal();
			}
		});
	}

	document.addEventListener('click', function (dogadaj) {
		var cilj = dogadaj.target;
		if (!(cilj instanceof Element)) {
			return;
		}
		if (cilj.closest('[data-farmaceut-modal-otvori]')) {
			otvoriModal();
		}
		if (cilj.closest('[data-farmaceut-modal-zatvori]')) {
			zatvoriModal();
		}
		var toastGumb = cilj.closest('[data-farmaceut-toast]');
		if (toastGumb) {
			toast(toastGumb.getAttribute('data-farmaceut-toast') || '', toastGumb);
		}
	});

	window.addEventListener('resize', osvjeziToastProstor);
	document.addEventListener('touchstart', zapamtiDodir, { passive: true });
	document.addEventListener('touchmove', sprijeciPozadinskiDodir, { passive: false });
	pripremi();
})();
