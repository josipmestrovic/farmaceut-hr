# Bugbot — poznate klase grešaka

Ovaj popis pomaže reviewu. Ne zamjenjuje Figma, tokene ni testove.

## CSS parsiranje

- CSS se ne smije čitati ručnim regexom ako postoji parser. Audit tokena koristi PostCSS i `postcss-value-parser`.
- Rubni slučajevi: ugniježđene funkcije, `calc()`, custom properties, komentari unutar vrijednosti, `@media`, višeredne deklaracije.
- Ako parser padne na valjanom CSS-u, popravi parser. Ne vraćaj krhki regex.

## Ugniježđeni selektori

- Provjeri specifičnost i redoslijed. Kasniji, slabiji selektor ne smije tiho pregaziti jači, i obrnuto.
- Stylelint `no-descending-specificity` pada kad jači selektor stoji prije slabijeg istog elementa, npr. `html.stanje body` prije `body`.
- `:has()`, `:not()` i kombinirani selektori mijenjaju specifičnost. Provjeri i mobilni i desktop `@media`.

## Hardkodirani stilovi i tokeni

- Izvan `tokeni.css` nema sirovih hex/rgb boja, ni sirovih px za razmake, font, radijus ili font-family.
- Vrijednosti idu kroz `var(--...)`. Audit tokena i Stylelint to provode. Ne isključuj ta pravila.
- Viewport jedinice (`100%`, `dvh`) nisu spacing tokeni, ali razmaci, boje i tipografija jesu.

## Figma vjernost

- Figma je izvor istine, ispred roadmapa. Note anotacije uz mobilni i desktop frame su obavezne.
- Prije ekrana dohvati oba framea i anotacije izvan framea. Prenesi oznake `h1`, `h2` u HTML.
- Mobilni izgled vrijedi ispod 768 px, desktop od 1024 px. Dodirna površina najmanje 44×44.
- Ako se Figma i kod razlikuju, navedi to. Ne izmišljaj novi izgled.

## PHP server u Playwrightu

- Playwright pregled treba živu razvojnu stranicu. Ako `php -S` ili router padne, test ne smije visjeti ni lažno proći.
- `php -S` s jednim procesom pada pod naletom zahtjeva. Razvojni poslužitelj koristi `PHP_CLI_SERVER_WORKERS`.
- Master proces s radnicima može pasti, a radnici tada i dalje drže port. Restart mora ugasiti sve procese na tom portu i pričekati da stranica opet odgovori.
- Ponovni pokušaj u Playwrightu nije dovoljan ako poslužitelj ostane mrtav. Prije stranice i prije ponavljanja treba provjeriti i po potrebi dignuti poslužitelj.
- Provjeri da stranica odgovara prije pregleda, da nema PHP grešaka u HTML-u i da router servira temu, plugin i početnu.
- Ne pokreći pregled protiv produkcije ili staginga.
