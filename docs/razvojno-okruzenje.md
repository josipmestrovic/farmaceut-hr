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

Playwright pregled diže PHP poslužitelj s više radnika. Ako master padne, radnici mogu ostati na portu. Skripta `alati/osiguraj-dev-posluzitelj.sh` tada ugasi te procese, ponovno digne poslužitelj i pričeka da početna odgovori. Log poslužitelja u CI-ju završi u artefaktu pregleda kao `php-posluzitelj.log`.

## Testovi

Iste provjere kao workflow „Provjera koda”:

```bash
bash alati/pokreni-provjere.sh
```

Ta skripta pokreće `php -l`, PHPCS, PHPStan, Stylelint, ESLint, audit tokena i PHPUnit. Playwright pregled stranica je odvojen, jer treba upaljenu razvojnu stranicu.

Ručno:

```bash
composer install
npm ci
composer lint
composer analyse
composer lint-css
composer lint-js
composer test-instalacija
composer test
```

Stylelint zabranjuje sirove boje i traži `var()` za boje, razmake, font, radijus i sjenu. Iznimka je samo datoteka tokena. Postojeći `glavni.css` i CSS plugina privremeno su izuzeti dok korak tokena ne prebaci te datoteke na tokene.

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

Isti uzorci mogu se automatski staviti na staging, bez ručnog unosa:

1. GitHub → Actions
2. **Staging - testni proizvodi**
3. **Run workflow**
4. `dodaj` ili `ukloni`

`dodaj` ponovno stvara proizvode sa SKU `FARM-DEV-…`. `ukloni` briše samo te proizvode, njihove seed slike i seed kupone. Workflow radi samo s grane `main` i samo na staging putanji. Ne mijenja WooCommerce postavke staginga i ne dira produkciju.

## Snimke zaslona

```bash
bash alati/snimi-pocetnu.sh
```

Snima početnu na širinama 375 px i 1440 px. Datoteke idu u `/opt/cursor/artifacts/`, ili u mapu iz `FARMACEUT_SHOT_DIR`.

## Playwright pregled stranica

Ovo je zaštitni pregled. Hvata stranice koje se ne otvaraju, PHP ili JS greške, vodoravni scroll i krivi prikaz cijena.

Razvojna stranica mora već raditi. Zatim:

```bash
bash alati/pokreni-pregled-stranica.sh
```

Isto pokreće i:

```bash
composer test-pregled
```

Pregled otvara ove stranice: početna, trgovina, jednostavan proizvod, proizvod na akciji, varijabilni proizvod, kategorija, košarica, naplata, račun i cjenik. Za košaricu i naplatu prvo doda uzorak proizvoda u košaricu.

Širine za provjere: 360×800, 768×1024 i 1280×800. Najmanja podržana širina je 360 px. Na 1440 px pregled samo sprema snimku cijele stranice, bez provjera, za usporedbu s Figmom.

Na svakoj stranici i širini provjerava:

- HTTP 200
- nema PHP greške u HTML-u
- nema JS greške u konzoli
- nema vodoravnog scrolla
- cijene su u hrvatskom formatu, npr. `12,90 €`
- jedinična cijena je na stranici proizvoda
- na proizvodu na akciji vidi se prekrižena i akcijska cijena

Za svaku stranicu i širinu sprema snimku cijele stranice, uključujući 1440 px. Mapa je `/opt/cursor/artifacts/pregled-stranica/`, ili `FARMACEUT_PREGLED_DIR`.

Provjera pristupačnosti (samo ozbiljne i kritične stavke) i dodirnih površina manjih od 44×44 px samo se zapisuje u `izvjestaj.json`. Zasad ne ruši pregled, jer je tema još minimalna.

Novi ekran dodaj u `alati/screenshot/konfiguracija.mjs`.

Na GitHubu isti pregled pokreće workflow `.github/workflows/pregled-stranica.yml`. Snimke se tamo spremaju kao artifact `playwright-pregled-stranica`.

## Audit tokena

```bash
node alati/audit-tokena.mjs
```

Uspoređuje tokene s `alati/figma-varijable.json`. Tu datoteku agent osvježi preko Figma MCP-a. CI ne zove Figmu i u repou nema Figma tokena.

## Vizualna usporedba

Vidi `docs/vizualna-usporedba.md`. Zasad ne blokira CI.

## Rollback

Vidi `docs/rollback.md`. Svaki merge u `main` dobije oznaku izdanja.

## Figma

Prije bilo kakvog pretvaranja Figme u kod treba pročitati `.cursor/skills/figma-design-to-code/SKILL.md`.

Figma se spaja preko službenog Figma MCP poslužitelja na Cursor računu. U repozitorij se ne stavlja Figma token.

Datoteka dizajna: `Farmaceut - Shop`, ključ `ltZ6rvmG0z2bUh4gHAb6QG`.

Pregled ekrana, komponenti i poveznica je u `docs/figma-pregled.md`. Popis čvorova se može ponovno složiti iz Figma MCP ispisa:

```bash
python3 alati/figma-pregled.py izvezi /putanja/do-mcp-xml
python3 alati/figma-pregled.py napravi
python3 alati/figma-pregled.py provjeri
```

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
- Pravila za agente su u `AGENTS.md`.
