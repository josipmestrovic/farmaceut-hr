# Razvojno okruženje

Ovaj dokument opisuje lokalno okruženje za Farmaceut.hr. Namijenjen je radu u cloud agentu i na Linuxu.

Dvije stvari su namjerno odvojene:

- **Testovi** koriste samo bazu `farmaceut_test`.
- **Razvojna stranica** koristi bazu `farmaceut_dev` i mapu `/home/ubuntu/farmaceut-dev`.

Lozinka baze `root` / `root` vrijedi samo lokalno, isto kao u GitHub Actions. Nije produkcijska tajna.

## Što treba biti instalirano

- PHP 8.2 s ekstenzijama: mysqli, mbstring, xml, curl, zip
- Composer 2
- MySQL 8.0 na `127.0.0.1`
- WP-CLI
- Node.js i Playwright Chromium, samo za snimke zaslona

Na cloud agentu to pripremaju skripte:

```bash
bash alati/cloud-osnova.sh
bash alati/cloud-instalacija.sh
bash alati/cloud-start.sh
```

`cloud-start.sh` pokreće MySQL i razvojnu stranicu na [http://127.0.0.1:8080/](http://127.0.0.1:8080/).

## Testovi

Iste provjere kao workflow „Provjera koda”:

```bash
bash alati/pokreni-provjere.sh
```

Ili ručno:

```bash
composer install
composer test-instalacija
composer test
```

## Razvojna stranica

Stranica ima WordPress 7.1.5, WooCommerce 11.3.1, temu `farmaceut` i plugin `farmaceut-cjenik`. Jezik je hrvatski, valuta euro.

Ako stranica još nije dignuta:

```bash
bash alati/pripremi-dev-stranicu.sh
bash alati/pokreni-dev-posluzitelj.sh
```

Prijava u lokalni admin nije u gitu. Nalazi se u datoteci:

`/home/ubuntu/farmaceut-dev/.lokalne-prijave`

Tema i plugin su povezani iz ovog repozitorija, pa se izmjene u kodu vide odmah nakon osvježavanja stranice.

Korisne adrese:

- početna: http://127.0.0.1:8080/
- trgovina: http://127.0.0.1:8080/shop/
- cjenik: http://127.0.0.1:8080/cjenici/
- admin: http://127.0.0.1:8080/wp-admin/

## Ponovno punjenje uzoraka

```bash
bash alati/seed-dev-stranicu.sh
```

Skripta briše ranije uzorke (SKU počinje s `FARM-DEV-`) i ponovno ih stvara:

- kategorije: Vitamini, Minerali, Imunitet, Probava
- jednostavni proizvodi: na zalihi, na akciji, bez zalihe, niska zaliha
- varijabilni proizvodi: Omega-3 i Multivitamin (ovaj drugi na akciji)

## Snimke zaslona

```bash
bash alati/snimi-pocetnu.sh
```

Snima početnu na širinama 375 px i 1440 px. Datoteke idu u `/opt/cursor/artifacts/`, ili u mapu iz `FARMACEUT_SHOT_DIR`.

## Figma

Prije bilo kakvog pretvaranja Figme u kod treba pročitati `.cursor/skills/figma-design-to-code/SKILL.md`.

Figma se spaja preko službenog Figma MCP poslužitelja na Cursor računu. U repozitorij se ne stavlja Figma token.

Datoteka dizajna: `Farmaceut - Shop`, ključ `ltZ6rvmG0z2bUh4gHAb6QG`.

## Što još nije u repozitoriju

Ovo namjerno nije dodano u ovom koraku:

- Font **Google Sans Flex** nije u temi. Od studenoga 2025. dostupan je besplatno na [Google Fonts](https://fonts.google.com/specimen/Google+Sans+Flex) pod licencom SIL Open Font License 1.1. Za vlastiti hosting: preuzeti datoteke s Google Fontsa ili s [github.com/googlefonts/googlesans-flex](https://github.com/googlefonts/googlesans-flex), staviti `.woff2` u temu i učitati ih s `@font-face`. Datoteke treba dodati kad krene korak dizajn tokena.
- Ikone **Untitled UI** nisu u temi. Za kasniji rad vlasnik želi SVG. Besplatni set ima 1.100+ line ikona za komercijalnu upotrebu jednog korisnika; ne smiju se preprodavati ni dijeliti kao paket. Ikone koje dizajn stvarno koristi treba izvesti iz Figme ili s [untitledui.com](https://www.untitledui.com/free-icons) i spremiti kao SVG u temu.
- Izgled trgovine iz Figme još nije građen.

## Odluke vlasnika za kasniji rad

Ovo se sada ne ugrađuje u temu. Vrijedi za sljedeće korake:

- Figma je glavni izvor istine, ispred roadmapa.
- Prag niske zalihe je 5.
- Lista želja je dio MVP-a.
- Rasterske slike izvoze se kao WebP.
- Font je Google Sans Flex, ikone su Untitled UI kao SVG.
- `AGENTS.md` s pravilima napisat će se kasnije, zajedno s vlasnikom.
