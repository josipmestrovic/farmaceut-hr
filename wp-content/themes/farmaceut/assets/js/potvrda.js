(function () {
	'use strict';

	var tekst = window.farmaceutPotvrda || {};
	var korijen = document.querySelector('[data-potvrda]');
	if (!korijen) {
		return;
	}

	function toast(poruka) {
		if (window.farmaceutPreklop && poruka) {
			window.farmaceutPreklop.toast(poruka);
		}
	}

	function nacrtajBarkod() {
		var okvir = korijen.querySelector('[data-potvrda-barkod]');
		if (!okvir || !window.PDF417Barcode) {
			return;
		}
		var hub = okvir.getAttribute('data-hub') || '';
		var bajtovi = Array.from(new TextEncoder().encode(hub));
		okvir.innerHTML = window.PDF417Barcode.toSVG(bajtovi, {
			columns: 9,
			errorLevel: 4,
			mode: 'byte',
			moduleWidth: 2,
			quietZone: 8,
		});
	}

	korijen.addEventListener('click', function (dogadaj) {
		var cilj = dogadaj.target;
		if (!(cilj instanceof Element)) {
			return;
		}
		var kopiraj = cilj.closest('[data-potvrda-kopiraj]');
		if (kopiraj) {
			var vrijednost = kopiraj.getAttribute('data-potvrda-kopiraj') || '';
			if (navigator.clipboard && vrijednost) {
				navigator.clipboard.writeText(vrijednost).then(function () {
					toast(tekst.kopirano || 'Kopirano.');
				});
			}
			return;
		}
		var preuzmi = cilj.closest('[data-potvrda-preuzmi]');
		if (!preuzmi) {
			return;
		}
		var svg = korijen.querySelector('[data-potvrda-barkod] svg');
		if (!svg) {
			return;
		}
		var slika = new Image();
		var xml = new XMLSerializer().serializeToString(svg);
		slika.onload = function () {
			var rub = 16;
			var platno = document.createElement('canvas');
			platno.width = (slika.width || 640) + rub * 2;
			platno.height = (slika.height || 240) + rub * 2;
			var ctx = platno.getContext('2d');
			if (!ctx) {
				return;
			}
			ctx.fillStyle = '#ffffff';
			ctx.fillRect(0, 0, platno.width, platno.height);
			ctx.drawImage(slika, rub, rub);
			var veza = document.createElement('a');
			veza.href = platno.toDataURL('image/png');
			veza.download = preuzmi.getAttribute('data-naziv') || 'uplata-narudzba.png';
			veza.click();
		};
		slika.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
	});

	var forma = korijen.querySelector('[data-potvrda-newsletter-forma]');
	if (forma) {
		forma.addEventListener('submit', function (dogadaj) {
			dogadaj.preventDefault();
			var polje = forma.querySelector('input[type="email"]');
			var greska = korijen.querySelector('[data-potvrda-newsletter-greska]');
			var ceka = korijen.querySelector('[data-potvrda-newsletter-ceka]');
			var mail = korijen.querySelector('[data-potvrda-newsletter-mail]');
			var vrijednost = polje ? polje.value.trim() : '';
			var ispravan = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(vrijednost);
			if (greska) {
				greska.hidden = ispravan;
			}
			if (!ispravan) {
				return;
			}
			forma.hidden = true;
			if (ceka) {
				ceka.hidden = false;
			}
			if (mail) {
				mail.textContent = vrijednost;
			}
		});
	}

	nacrtajBarkod();
})();
