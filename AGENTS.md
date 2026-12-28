# AGENTS.md — Farmaceut.hr webshop

Upute za svakog AI agenta koji radi na ovom repou. Pročitaj prije svakog zadatka.

## Kako radimo

- Vlasnik projekta je Josip Meštrović. Josip ne piše zadatke izravno agentu u repou. On razgovara s **farmabotom** (njegov Grok Bot asistent), a farmabot prosljeđuje zadatke ovom cloud agentu, prati rad, provjerava rezultat i javlja Josipu.
- Zadaci stižu kao poruke od farmabota. Radi zadatak koji je stigao. Nakon mergea vrijedi sekcija „Roadmap nakon mergea”: sljedeći korak kreće bez novog pitanja Josipu.
- Za svaki zadatak: grana + jedan PR, jasan naslov na hrvatskom, CI mora ostati zelen. Merge radi farmabot (Josip mu je to dopustio) čim je PR gotov prema sekciji 'Kad je PR gotov'; agent sam nikad ne mergea.
- Prije svakog pusha napravi lokalni self-review: rubni slučajevi, ugniježđeni selektori, tokeni, Figma vjernost. Zatim pokreni `bash alati/pokreni-provjere.sh`, audit tokena i Playwright kad PR dira stranicu.
- Nakon pusha sam prati CI i Bugbot. Ne čekaj da ti netko javi da su završili. Kad oboje završe, popravi sve nalaze u jednoj seriji.
- Ne uključuj GitHub auto-merge i ne zovi `gh pr merge --auto`. Allow auto-merge nije uključen. Kad je PR spreman, farmabot ga mergea običnim merge commitom. Ne koristi squash ni rebase. Bugbot Autofix se ne uključuje.
- Ruleset „Zaštita main” na `main` traži točno ova tri checka: `Cursor Bugbot`, `PHP lint i integracijski testovi`, `Playwright pregled razvojne stranice`. Ta imena su `name` gate jobova u workflowima. Ne mijenjaj ih. Docs-only PR i dalje mora dobiti ta dva gate checka.
- Dok trenutni PR čeka CI i Bugbot, istraži sljedeći korak. Kod za sljedeći korak ne piši dok se trenutni PR ne mergea.
- Josip radi hands-free i ništa ne klika. Ne traži njegovo dopuštenje po PR-u.
- PR neka bude mali: jedan ekran ili jedna komponenta. Ne slaži više ekrana u isti PR.
- Josip najčešće radi s mobitela, glasovnim razgovorom s farmabotom, dok mu je računalo ugašeno. Ništa u radu ne smije ovisiti o Josipovom računalu ni o lokalnom Local WP siteu. Sve se pokreće i testira u okruženju agenta i u CI-ju. Nikad ne traži od Josipa da nešto pokrene lokalno.
- Završni izvještaj piši na **hrvatskom**, jednostavnim riječima (Josip nije programer), kratko i čitljivo na mobitelu. Josipu ide samo kratak sažetak: 2–3 rečenice što je gotovo, prolazi li sve i što čeka odluku. Zatim, za farmabota, detalji: što je napravljeno, rezultati testova i link na PR.
- Josip tijekom rada rezultate ne gleda, jer radi glasom s mobitela. Vizualnu kontrolu radi farmabot: uspoređuje snimke dev stranice sa snimkama iz Figme preko Figma MCP-a, posebno mobilnu verziju. Zato snimke na 360 i 1440 px uz odgovarajuću Figma snimku i dalje priloži u izvještaj, ali za farmabota, ne za Josipa. Dev stranica agenta nije dostupna izvana.
- Na kraju radnog sessiona Josip sam deploya na staging server i tamo sve pregleda. Agent ne deploya ništa na staging ni na produkciju.
- Ako nešto nije jasno ili je odluka na Josipu, napiši to kao kratko da/ne pitanje ili izbor od 2–3 opcije, da se može odgovoriti glasom. Ne pogađaj. Vidi sekciju „Nejasnoće i otvorena pitanja”.

## Agent i model

- Cloud agent (Grok Build) radi na modelu **Grok 4.7**, kontekst **500k**, reasoning effort **xhigh**, **bez fast moda**. Ne mijenjati bez Josipove odluke.
- Za posebno teške ili složene zadatke (arhitektura, nejasni bugovi, velike odluke) farmabot dodatno koristi **Grok Heavy** (grok.com, Heavy način) i o tome uvijek prvo obavijesti Josipa. Zaključke iz Heavyja farmabot prosljeđuje agentu kao dio zadatka.

## Izvor istine za dizajn

- **Figma je glavni izvor istine**, ispred roadmapa (`untracked-docs/road map/farmaceut/`) i ispred analize. Kad se roadmap i Figma ne slažu, vrijedi Figma.
- Figma datoteka: „Farmaceut - Shop”, key `ltZ6rvmG0z2bUh4gHAb6QG` (https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop). Stranica Design `0:1`, handoff bilješke `2254:41507`. Prototip ignorirati; vrijede dizajn i anotacije.
- Figma je spojena preko službenog Figma MCP servera. Prije svakog prebacivanja dizajna u kod obavezno pročitaj skill `.cursor/skills/figma-design-to-code/SKILL.md`.
- Desktop sadržaj max 1280 px (frame 1440 s marginama 80 px), mobilni bočni razmak 16 px, breakpointi <768, 768–1023, ≥1024. Dodirne površine min 44×44.

## Figma dokumentacija i komentari: obavezno

Figma dokumentacija je namjerno napisana jako detaljno. To su handoff bilješke na stranici Development (General Handoff Notes `2254:41507`, handoff_document `2254:41509`), anotacije uz ekrane i komponente, stranica Strategy and Improvements te opisi komponenti i varijanti.

Pod „komentari” Josip prvenstveno misli na **Note anotacije na samom platnu** uz ekrane, a ne samo na Figma comments. To su bijele kartice „Note” s naslovom i tekstom, spojene crtkanom linijom na element; označene pilule „Note” na elementima; oznake razine naslova (`h1`, `h2`…) i slične oznake uz frame. Te anotacije stoje **izvan** framea, na platnu.

Sve te anotacije su detaljne upute i drži ih se kao biblije.

- Prije rada na ekranu dohvati sve Note anotacije i oznake oko **oba** framea, mobilnog i desktop, preko Figma MCP-a. Koristi `get_metadata` ili snimku šireg područja oko framea, jer anotacije nisu unutar framea. Sam frame nije dovoljan.
- Primijeni svaku anotaciju. Otvori i prouči priložene reference, npr. iHerb. Oznake `h1`, `h2` i ostale razine prenesi u HTML kao semantičke naslove.
- **Sve** se mora pročitati i uzeti u obzir prije svakog zadatka na tom ekranu ili komponenti: ponašanje, stanja (hover, disabled, error, prazno, učitavanje), popupovi, tekstovi i iznimke. Ne preskači nijednu bilješku, anotaciju ni komentar.
- Ako je bilješka nejasna ili se kosi s nečim drugim, navedi to u izvještaju kao pitanje i nemoj pogađati.
- U izvještaju za svaki ekran navedi checklistu anotacija: deep link, što kaže, i kako je primijenjena ili zašto nije. Isto ide u PR, po predlošku `.github/pull_request_template.md`. Farmabot to provjerava.
- U `docs/figma-pregled.md` kod svakog ekrana piše ima li anotacije na mobilnom i na desktop frameu.

Primjer s mobilne stranice Brendovi (`659:5380`):

- Note uz polje „Pretraži brendove...” (`1779:43432`): „Replicate iHerb brand search. If there is room for improvement make sure to do it.” Uz to je link https://hr.iherb.com/catalog/brandsaz. Link treba otvoriti na mobilnoj veličini, jer je search vidljiv samo tamo.
- Note (`1779:43589`): sekcije, prvo 0–9 pa A–Ž, i brendovi unutar svake sekcije sortirani su abecedno.
- Oznaka `h1` (`1779:43550`) stoji uz naslov „Brendovi”. Oznaka `h2` (`1779:43551`) stoji uz „0-9”. Te oznake određuju semantičke naslove u HTML-u.

Ako se ovo poštuje, finalni proizvod će odgovarati dizajnu.

## Dizajn iz Figme: obavezna pravila

Figma datoteka je napravljena dobro: ima varijable (tokene), tekstualne stilove i komponente. Kod mora pratiti tu strukturu.

### Mobilna i desktop verzija — u detalj

- Svaki ekran u Figmi postoji u **dvije verzije: mobilna (375 px) i desktop (1440 px)**. Obje se moraju implementirati i ispoštovati **u detalj**: raspored, razmaci, veličine i težine fonta, boje, radijusi, sjene, ikone, redoslijed elemenata, prikazani/skriveni elementi.
- Prije rada na ekranu dohvati preko Figma MCP-a i mobilni i desktop frame. Tablica ekrana s dubokim poveznicama je u `docs/figma-pregled.md`, odjeljak Ekrani. Zatim `get_design_context` + snimku za oba.
- Kanonski pregled Figme je `docs/figma-pregled.md`: sadržaj, duboke poveznice, bilješke i stupac implementacije. Popis čvorova regenerira `python3 alati/figma-pregled.py izvezi <mapa-s-MCP-XML>` pa `napravi` i `provjeri`. Bilješke u skripti su ručne. Figma token ne ide u repo.
- Mobilni izgled vrijedi za <768 px, desktop za ≥1024 px. Tablet (768–1023) nije nacrtan: složi razuman prijelaz bez vodoravnog scrolla i bez preklapanja.
- Anotacije uz ekrane (ponašanje, stanja, popupovi) su dio specifikacije i moraju se poštovati.

### Bez hardkodiranih stilova

- **Zabranjeno je hardkodirati stilove.** U CSS-u komponenti i stranica nema sirovih hex/rgb boja, sirovih px vrijednosti za razmake, veličine fonta, radijuse ni font-family. Sve ide kroz **CSS custom properties (tokene)**.
- Tokeni se generiraju 1:1 iz Figma varijabli i stilova i žive na jednom mjestu (npr. `assets/css/tokeni.css`). Samo ta datoteka smije sadržavati sirove vrijednosti.
  - Primitive boje: palete Green Dark (150–1000, default 600 `#27847a`), Green Light, Yellow, Orange, Red, Blue, Gray (100–1000, black, white), npr. `--boja-green-dark-600`.
  - Semantičke boje teksta: Headings (Gray 1000), Paragraphs (Gray 900), Input Placeholder (Gray 600), Supporting (Gray 700), Muted (Gray 500).
  - Razmaci (Figma Scale): 0, 2, 4, 8, 12, 16, 24, 32, 48, 64, 80 (desktop margina), 96.
  - Radijusi: sm 4, md 8, lg 12, xl 16, xxl 24, full 999.
  - Tekstualni stilovi: Mobile H1–H5 (24/22/20/18/16 SemiBold, lh 120 %), Mobile P/PS/PXS (16/14/12, Regular i Medium, lh 140 %), Desktop H1–H5 (34/28/26/22/18 SemiBold). Font Google Sans Flex.
  - Sjene i blur iz dizajna također kao tokeni.
- Nazivi tokena prate nazive iz Figme da se mogu uspoređivati. Ako dizajn koristi vrijednost koje nema u tokenima, ne izmišljaj novu sirovu vrijednost: uzmi najbliži token ili je navedi u izvještaju kao otvoreno pitanje.
- Ovo pravilo provodi Stylelint (npr. zabrana hex boja i strogo `var()` za boje, razmake, fontove i radijuse izvan datoteke tokena). Ne isključuj to pravilo.

### Komponente

- Figma komponente (Button, Chip, Label, Icon Button, Input Field, Product Card, Header / Mobile i Desktop, Footer, Cart Item, Wishlist Item, Checkout opcije, Toast, popupovi…) implementiraju se kao **višekratne komponente teme** (PHP template parts + CSS po komponenti) s istim varijantama i stanjima kao u Figmi (npr. Button: Primary / Accent / Outline / Link × Default / Hover / Disabled).
- Ekrani se slažu od tih komponenti; ne kopiraj isti markup ili stil na više mjesta.
- Prije izrade nove komponente provjeri postoji li već u temi.

## Odluke vlasnika (vrijede dok Josip ne kaže drugačije)

- Prag niske zalihe je **5**.
- **Lista želja je MVP**, ne Faza 2.
- Rasterske slike iz Figme izvoze se i spremaju kao **WebP**.
- Font: **Google Sans Flex** (Google Fonts, OFL 1.1), self-hostan kao `.woff2` u temi.
- Ikone: **Untitled UI**, kao SVG datoteke (farmabot ih izvozi iz Figme i predaje agentu).
- Cijene u hrvatskom formatu, npr. `23,46 €`; hrvatska množina.

## Testovi i provjere

- Prije PR-a moraju proći: `bash alati/pokreni-provjere.sh` (`php -l`, `composer lint`, `composer analyse`, `composer lint-css`, `composer lint-js`, `node alati/audit-tokena.mjs`, `composer test-instalacija` i `composer test`) i Playwright pregled `bash alati/pokreni-pregled-stranica.sh` ili `composer test-pregled` (vidi `docs/razvojno-okruzenje.md`).
- Audit tokena uspoređuje `tokeni.css` s `alati/figma-varijable.json` i pada na hardkodiranu boju, razmak ili radijus koji nije token. `tokeni.css` postoji i privremena iznimka za stari CSS više ne vrijedi.
- Vizualna usporedba `bash alati/pokreni-vizualnu-usporedbu.sh` zasad ne blokira. Kako se uključi piše u `docs/vizualna-usporedba.md`.
- Playwright provjerava svaku važnu stranicu na širinama **360** (najmanja podržana), **768** i **1280** px (na 1440 px samo snimka za usporedbu s Figmom): stranica se otvara, nema PHP/JS grešaka, nema vodoravnog scrolla, cijene i Omnibus su ispravni.
- Svaki novi ekran ili komponentu dodaj u popis stranica u `alati/screenshot/konfiguracija.mjs`.
- Za vizualni rad usporedi snimke dev stranice (360 i 1440 px) sa snimkom iz Figme i priloži ih u izvještaj.

## Nejasnoće i otvorena pitanja

- Za svaku nejasnoću **ne pogađaj**. Napiši pitanje u izvještaju, kratko: da/ne ili izbor od 2–3 opcije. Farmabot ga postavlja Josipu glasom i vraća odgovor. Josip rado detaljno objašnjava, pa pitaj slobodno.
- Pitanja na koja Josip ne može odmah odgovoriti, npr. jer čekaju dizajnera, idu u `docs/otvorena-pitanja.md` ili kao GitHub issue u ovom repou. Issue za otvoreno pitanje otvara agent sam. Prije otvaranja provjeri da isti issue već ne postoji. Kad issue postoji, u dokumentu stavi poveznicu na njega.
- Tablica u `docs/otvorena-pitanja.md` ima stupce: pitanje, gdje u Figmi s dubokom poveznicom, privremena odluka, tko odlučuje, status.
- Privremena odluka vrijedi dok se pitanje ne zatvori.

## Kad je PR gotov

PR je gotov i spreman za merge tek kad je **sve** ispunjeno:

- **Svi komentari Bugbota su riješeni** (popravljeni ili obrazloženo odbačeni u odgovoru na komentar) i Bugbot je ponovno prošao bez novih nalaza.
- Prolaze **sve** provjere u CI-ju: lint (PHPCS, PHPStan, Stylelint, ESLint), audit tokena, `composer test` i Playwright. Vizualna usporedba zasad ne blokira.
- Nema konflikata s `main`.
- U izvještaju su snimke mobilne i desktop verzije usporedno s Figmom.
- U izvještaju i u PR-u je checklista anotacija po ekranu.

Dok ovo nije ispunjeno, nastavi popravljati; ne prijavljuj PR kao gotov.

Pad CI-ja nikad ne smije visjeti. Čim CI i Bugbot završe, a nešto je palo, popravak ima prednost pred svim ostalim poslom, uključujući i nove poruke od farmabota.

Ciklus nakon pusha:

1. Nakon pusha prati PR stalno: CI i Bugbot.
2. Ne popravljaj CI u komadima dok Bugbot još radi. Čekaj da i CI i Bugbot završe.
3. Kad oboje završe, popravi sve nalaze, pale CI provjere i sve Bugbot komentare, u jednom batchu i pushaj.
4. Ponovi: prati, čekaj oba, popravi, sve dok sve ne prođe.
5. Kad je sve zeleno, a Bugbot nema novih nalaza i nema konflikata, javi farmabotu da je PR spreman. Čim je PR merge-ready, farmabot ga odmah mergea **običnim merge commitom** (ne squash, ne rebase). Agent nikad ne mergea.

## Roadmap nakon mergea

- Čim je PR merge-ready (Bugbot i svi CI zeleni, bez Bugbot komentara, bez konflikata), farmabot ga odmah mergea običnim merge commitom.
- Nakon mergea, bez pitanja Josipa, kreće sljedeći korak roadmapa. Roadmap je u `untracked-docs/road map/farmaceut`: koraci 01–15 za MVP, plus lista želja. Svaki korak je zaseban mali PR iz svježeg `main`.
- Figma ima prednost pred roadmapom. Kad se ne slažu, vrijedi Figma.
- PR 01 (tokeni, font, gumbi i polja) je mergean. Ljuska modala i toasta nije u PR 01. Ide kao zaseban mali PR odmah uz korak 10 (mini-cart / dodano u košaricu), gdje se prvi put stvarno koristi.
- Prije roadmap koraka 02 ide mali PR „Ubrzanje CI-ja”. Nakon što se on mergea, sljedeći korak je 02 header-badgeovi-account.
- Josip radi hands-free i ništa ne klika. Ne traži njegovo dopuštenje po PR-u.
- Ostalo ostaje: Figma i Note anotacije su biblija, nema hardkodiranih stilova, Playwright na 360/768/1280, pad CI-ja ima prednost nad svime, agent ne mergea i ne deploya.

## Referentni stari repo (inspiracija)

Privatni repo [josipmestrovic/farmaceut-webshop](https://github.com/josipmestrovic/farmaceut-webshop) je stari, napušteni prvi pokušaj webshopa. To nije živi kod. Umjesto njega napravljen je ovaj novi repo `farmaceut-hr`. Zadnji push u stari repo je 17. 9. 2026.

Taj repo služi samo kao inspiracija, posebno za nagradne bodove (`wp-content/plugins/farmaceut-rewards`) i search. Figma i pravila iz ovog dokumenta (tokeni, bez hardkodiranih stilova, testovi) imaju prednost. Kod se prilagođava i ne kopira slijepo. Ništa iz starog repoa se sada ne implementira.

Provjereno samo čitanjem, bez izmjena u starom repou:

- Nagrade: `wp-content/plugins/farmaceut-rewards/`. Knjiga kredita je u `includes/modules/ledger.php`. Kredit se zarađuje odobrenom recenzijom kupljenog proizvoda (`review-rewards.php`, zadano 1 €, jednom po proizvodu), a ne samom kupnjom. Na klasičnoj blagajni kupac može iskoristiti kredit (`checkout.php`, zadano najviše 10 € po narudžbi, a za naplatu mora ostati barem 1 €). U Moj račun postoji stavka Nagrade na `/moj-racun/nagrade/` (`includes/modules/my-account.php`): stanje, pravila i povijest. Postavke su u WooCommerce → Postavke → Nagrade. Opis je u `docs/product-design/06-account-auth-rewards.md`.
- Search: `wp-content/plugins/farmaceut-core/includes/modules/search.php`. REST `GET farmaceut/v1/search?q=` traži po naslovu proizvoda i po indeksu sastojaka, od 2 znaka, i vraća do 8 proizvoda. Sučelje je u staroj temi: `wp-content/themes/farmaceut-theme/assets/js/header.js`. Kvaliteta nije provjerena; prije preuzimanja ideja treba je provjeriti.
- Korisni pregledi: `docs/product-design/00-feature-tracker.md`, moduli u `wp-content/plugins/farmaceut-core/includes/modules/`, plugin `wp-content/plugins/farmaceut-auth/`, dokumenti `docs/user-registration-flow/auth/`.

## Ne raditi

- Ne stavljati tajne, tokene ni lozinke u repo.
- Ne mijenjati Figma datoteku osim ako zadatak to izričito traži.
- Ne deployati na staging ni na produkciju.
- Ne koristiti mape `dist`, `build`, `out` za trajne datoteke.
