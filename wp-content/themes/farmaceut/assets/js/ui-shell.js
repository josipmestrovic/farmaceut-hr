/**
 * Ljuska za modal i toast.
 * Esc i klik na pozadinu zatvaraju modal. Toast koristi aria-live.
 */
(function () {
	var zadnjiFokus = null;

	function modal() {
		return document.getElementById('farmaceut-modal');
	}

	function fokusabilni(korijen) {
		return Array.prototype.slice.call(
			korijen.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')
		);
	}

	function otvoriModal() {
		var korijen = modal();
		if (!korijen) {
			return;
		}
		zadnjiFokus = document.activeElement;
		korijen.hidden = false;
		korijen.classList.add('modal--otvoren');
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
		if (zadnjiFokus && typeof zadnjiFokus.focus === 'function') {
			zadnjiFokus.focus();
		}
	}

	function toast(tekst) {
		var spremnik = document.getElementById('farmaceut-toast-spremnik');
		if (!spremnik) {
			return;
		}
		var stavka = document.createElement('div');
		stavka.className = 'toast';
		stavka.setAttribute('role', 'status');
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
			stavka.remove();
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
			toast(toastGumb.getAttribute('data-farmaceut-toast') || '');
		}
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
		var stavke = fokusabilni(korijen);
		if (!stavke.length) {
			return;
		}
		var prvi = stavke[0];
		var zadnji = stavke[stavke.length - 1];
		if (dogadaj.shiftKey && document.activeElement === prvi) {
			dogadaj.preventDefault();
			zadnji.focus();
		} else if (!dogadaj.shiftKey && document.activeElement === zadnji) {
			dogadaj.preventDefault();
			prvi.focus();
		}
	});
})();
