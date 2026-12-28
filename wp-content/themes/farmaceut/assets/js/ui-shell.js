/**
 * Ljuska za modal i toast.
 * Esc i klik na pozadinu zatvaraju modal. Toast koristi aria-live.
 */
(function () {
	var zadnjiFokus = null;
	var zakljucaniScroll = 0;

	function modal() {
		return document.getElementById('farmaceut-modal');
	}

	function modalOtvoren() {
		var korijen = modal();
		return Boolean(korijen && !korijen.hidden);
	}

	function fokusabilni(korijen) {
		return Array.prototype.slice.call(
			korijen.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')
		);
	}

	function toastGumbi() {
		return Array.prototype.slice.call(document.querySelectorAll('#farmaceut-toast-spremnik .toast__zatvori'));
	}

	function fokusDijaloga() {
		var korijen = modal();
		if (!korijen) {
			return [];
		}
		return fokusabilni(korijen).concat(toastGumbi());
	}

	function zakljucajStranicu() {
		zakljucaniScroll = window.scrollY || window.pageYOffset || 0;
		document.body.style.top = '-' + zakljucaniScroll + 'px';
		document.body.classList.add('modal-otvoren');
	}

	function otkljucajStranicu() {
		document.body.classList.remove('modal-otvoren');
		document.body.style.top = '';
		window.scrollTo(0, zakljucaniScroll);
	}

	function fokusirajModal() {
		var korijen = modal();
		if (!korijen) {
			return;
		}
		var cilj = zadnjiFokus && korijen.contains(zadnjiFokus) ? zadnjiFokus : fokusabilni(korijen)[0];
		if (cilj && typeof cilj.focus === 'function') {
			cilj.focus();
		}
	}

	function otvoriModal() {
		var korijen = modal();
		if (!korijen || !korijen.hidden) {
			return;
		}
		zadnjiFokus = document.activeElement;
		korijen.hidden = false;
		korijen.classList.add('modal--otvoren');
		zakljucajStranicu();
		var prvi = fokusabilni(korijen)[0];
		if (prvi) {
			prvi.focus();
		}
	}

	function zatvoriModal() {
		var korijen = modal();
		if (!korijen || korijen.hidden) {
			return;
		}
		korijen.classList.remove('modal--otvoren');
		korijen.hidden = true;
		otkljucajStranicu();
		if (zadnjiFokus && typeof zadnjiFokus.focus === 'function') {
			zadnjiFokus.focus();
		}
	}

	function vratiFokusNakonToasta(susjed, okidac) {
		var gumb = susjed ? susjed.querySelector('.toast__zatvori') : null;
		if (gumb) {
			gumb.focus();
			return;
		}
		if (modalOtvoren()) {
			fokusirajModal();
			return;
		}
		if (okidac && typeof okidac.focus === 'function') {
			okidac.focus();
		}
	}

	function toast(tekst, okidac) {
		var spremnik = document.getElementById('farmaceut-toast-spremnik');
		if (!spremnik) {
			return;
		}
		var stavka = document.createElement('div');
		stavka.className = 'toast';
		var ikona = document.createElement('img');
		ikona.src = spremnik.getAttribute('data-ikona-provjera') || '';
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
		zatvoriIkona.src = spremnik.getAttribute('data-ikona-zatvori') || '';
		zatvoriIkona.alt = '';
		zatvoriIkona.width = 18;
		zatvoriIkona.height = 18;
		krug.appendChild(zatvoriIkona);
		gumb.appendChild(krug);
		gumb.addEventListener('click', function () {
			var imaoFokus = stavka.contains(document.activeElement);
			var susjed = stavka.nextElementSibling || stavka.previousElementSibling;
			stavka.remove();
			if (imaoFokus) {
				vratiFokusNakonToasta(susjed, okidac);
			}
		});
		stavka.appendChild(ikona);
		stavka.appendChild(poruka);
		stavka.appendChild(gumb);
		spremnik.appendChild(stavka);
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

	document.addEventListener('focusin', function (dogadaj) {
		var korijen = modal();
		if (!korijen || korijen.hidden) {
			return;
		}
		var cilj = dogadaj.target;
		if (!(cilj instanceof Element)) {
			return;
		}
		if (korijen.contains(cilj) || cilj.closest('#farmaceut-toast-spremnik')) {
			return;
		}
		fokusirajModal();
	});

	document.addEventListener('keydown', function (dogadaj) {
		var korijen = modal();
		if (!korijen || korijen.hidden) {
			return;
		}
		if (dogadaj.key === 'Escape') {
			zatvoriModal();
			return;
		}
		if (dogadaj.key !== 'Tab') {
			return;
		}
		var stavke = fokusDijaloga();
		if (!stavke.length) {
			return;
		}
		dogadaj.preventDefault();
		var indeks = stavke.indexOf(document.activeElement);
		if (indeks === -1) {
			stavke[0].focus();
			return;
		}
		var sljedeci = dogadaj.shiftKey ? indeks - 1 : indeks + 1;
		if (sljedeci < 0) {
			sljedeci = stavke.length - 1;
		}
		if (sljedeci >= stavke.length) {
			sljedeci = 0;
		}
		stavke[sljedeci].focus();
	});
})();
