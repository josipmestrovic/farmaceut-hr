# Figma pregled — Farmaceut Shop

Kanonski pregled Figma datoteke za razvoj. ID-evi su provjereni 28. 12. 2026. uživo preko Figma MCP `get_metadata`. Figma datoteka nije mijenjana.

Datoteka: [Farmaceut - Shop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop), ključ `ltZ6rvmG0z2bUh4gHAb6QG`.

Duboka poveznica ima oblik `https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=10-487`. Dvotočka u ID-u postaje crtica.

Stupac **U repou** prati implementaciju. Dok ekran ili komponenta nisu složeni iz Figme, piše `nije još implementirano`.

Popis čvorova regenerira `python3 alati/figma-pregled.py`. Bilješke u skripti su ručne; ID i naziv dolaze iz MCP ispisa. Token za Figmu ne ide u repo.

## Sadržaj

- [Stranice](#stranice)
- [Temelji i sekcije](#temelji)
- [Ekrani](#ekrani)
- [Popupovi i preklopi](#popupovi)
- [Komponente](#komponente)
- [Handoff bilješke](#handoff)
- [Sažetak tokena](#tokeni)
- [Ostale stranice](#ostalo)
- [Ispravci u odnosu na stari pregled](#ispravci)

## Stranice

| Stranica | ID | Poveznica | Što je i gdje se koristi | U repou |
| --- | --- | --- | --- | --- |
| Design | `0:1` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=0-1) | Glavni dizajn trgovine: ekrani, popupovi, komponente, temelji i anotacije. | nije još implementirano |
| Development | `1810:31771` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1810-31771) | Otvorena pitanja i handoff bilješke za razvoj. | nije još implementirano |
| Branding / Design System | `1:19848` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1-19848) | Kopija temelja: tipografija, boje i logotip. | nije još implementirano |
| Wireframes | `1:54` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1-54) | Stariji wireframeovi, sitemap i oznake MVP / Faza 2. Nisu izvor istine za izgled. | nije još implementirano |
| Strategy and Improvements | `1155:13456` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1155-13456) | Ideje za kasnije i podjela posla. Nije specifikacija za trenutni kod. | nije još implementirano |
| Emails | `1149:13449` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1149-13449) | Dizajn automatskih e-mailova. Dizajner radi sadržaj; razvoj treba reći koji su obavezni. | nije još implementirano |

## Temelji i sekcije

| Naziv | ID | Stranica | Poveznica | Što je i gdje se koristi | U repou |
| --- | --- | --- | --- | --- | --- |
| Typography | `571:3017` | Design | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=571-3017) | Uzorci mobilne i desktop ljestvice. Koristi se pri izradi tokena teksta. | `assets/css/tokeni.css`, Google Sans Flex u `assets/fonts/` |
| Colors | `571:3416` | Design | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=571-3416) | Uzorci paleta vezani na varijable. Koristi se pri izradi tokena boja. | `assets/css/tokeni.css` |
| Logotype | `571:3459` | Design | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=571-3459) | Logotip, logotip sa segmentom, favicon i ikona. | nije još implementirano |
| Elements | `571:3013` | Design | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=571-3013) | Osnovni elementi: gumbi, inputi, oznake, razdjelnici. | nije još implementirano |
| Patterns | `571:3014` | Design | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=571-3014) | Složenije komponente: kartica proizvoda, košarica, checkout, izbornik. | nije još implementirano |
| Sections | `571:3015` | Design | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=571-3015) | Header, zaglavlje sekcije i dva popupa. Footer nije dijete ove sekcije. | nije još implementirano |
| Overlays | `571:3016` | Design | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=571-3016) | Popupovi pretrage, filtera i sortiranja, mobilni izbornici i desktop mega menu. | nije još implementirano |
| Typography | `1627:33658` | Branding / Design System | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1627-33658) | Kopija tipografije sa stranice Design. | nije još implementirano |
| Colors | `1627:33691` | Branding / Design System | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1627-33691) | Kopija boja sa stranice Design. | nije još implementirano |
| Logotype | `1627:33778` | Branding / Design System | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1627-33778) | Kopija logotipa sa stranice Design. | nije još implementirano |
| Foundations | `570:2987` | Design | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=570-2987) | Natpis Foundations iznad temelja na stranici Design. | nije još implementirano |
| Components | `570:2989` | Design | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=570-2989) | Natpis Components iznad biblioteke komponenti. | nije još implementirano |

## Ekrani

Svaki ekran ima mobilni frame (375 px) i desktop frame (1440 px). Oba se implementiraju u detalj. Mobilni i desktop stoje u istom retku.

Stupac **Anotacije** kaže ima li uz frame Note kartice, oznake naslova ili druge oznake na platnu. Anotacije stoje izvan framea. Prije rada na ekranu treba ih sve pročitati.

| Ekran | Mobilni | Desktop | Anotacije | Što je i gdje se koristi | U repou |
| --- | --- | --- | --- | --- | --- |
| Početna | [Homepage / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=10-487) `10:487` | [Homepage / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1028-14246) `1028:14246` | mobilni: da (Note 20, naslovi 12, ostalo 16); desktop: da (Note 0, naslovi 0, ostalo 2) | Naslovnica trgovine: hero, redovi proizvoda, kategorije, brendovi, blog i forum. | nije još implementirano |
| Kategorija | [Category / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=236-4053) `236:4053` | [Category / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1332-14904) `1332:14904` | mobilni: da (Note 10, naslovi 3, ostalo 3); desktop: da (Note 4, naslovi 3, ostalo 2) | Popis proizvoda u kategoriji, s filterima i sortiranjem. | nije još implementirano |
| Rezultati pretrage | [Search Results / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=928-11507) `928:11507` | [Search Results / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1352-24955) `1352:24955` | mobilni: da (Note 2, naslovi 3, ostalo 0); desktop: da (Note 0, naslovi 3, ostalo 0) | Rezultati pretrage proizvoda. | nije još implementirano |
| Pojedini brend | [Single Brand / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1678-61839) `1678:61839` | [Single Brand / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1678-61879) `1678:61879` | mobilni: da (Note 4, naslovi 3, ostalo 0); desktop: da (Note 2, naslovi 3, ostalo 0) | Stranica jednog brenda. | nije još implementirano |
| Brendovi | [Brands / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=659-5380) `659:5380` | [Brands / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1364-30068) `1364:30068` | mobilni: da (Note 4, naslovi 4, ostalo 0); desktop: da (Note 0, naslovi 4, ostalo 0) | Abecedni popis brendova. | nije još implementirano |
| Najprodavanije | [Bestsellers / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=646-4001) `646:4001` | [Bestsellers / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1352-27638) `1352:27638` | mobilni: da (Note 4, naslovi 5, ostalo 2); desktop: da (Note 0, naslovi 5, ostalo 0) | Popis najprodavanijih proizvoda. | nije još implementirano |
| Proizvodi na akciji | [Discounted Products / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2188-48992) `2188:48992` | [Discounted Products / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2188-49037) `2188:49037` | mobilni: da (Note 0, naslovi 1, ostalo 0); desktop: da (Note 2, naslovi 1, ostalo 0) | Popis proizvoda na popustu. | nije još implementirano |
| Proizvod | [Single Product / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=146-8809) `146:8809` | [Single Product / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1289-14461) `1289:14461` | mobilni: da (Note 18, naslovi 15, ostalo 18); desktop: da (Note 0, naslovi 15, ostalo 6) | Stranica pojedinog proizvoda. | galerija, cijene, zaliha, varijacije, količina, ljepljiva košarica, informacije i brend; recenzije i karuseli još nisu |
| Lista želja | [Wishlist / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=669-6265) `669:6265` | [Wishlist / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1380-15516) `1380:15516` | mobilni: da (Note 4, naslovi 1, ostalo 16); desktop: da (Note 0, naslovi 1, ostalo 1) | Spremljeni proizvodi. Lista želja je MVP. | stranica, filter zalihe, stavke i dodavanje u košaricu |
| Košarica | [Cart / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=691-8492) `691:8492` | [Cart / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1380-15908) `1380:15908` | mobilni: da (Note 6, naslovi 1, ostalo 10); desktop: da (Note 0, naslovi 1, ostalo 4) | Košarica prije blagajne. | stavke, količina, dostava, sažetak, ljepljivo dno i potvrde |
| Blagajna | [Checkout / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=715-6416) `715:6416` | [Checkout / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1392-17122) `1392:17122` | mobilni: da (Note 31, naslovi 9, ostalo 16); desktop: da (Note 0, naslovi 10, ostalo 7) | Naplata. Nema standardnog footera. | kontakt, adrese, dostava, plaćanje, sažetak i popupi |
| Potvrda — uspjeh | [Order Confirmation - Success / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1908-76634) `1908:76634` | [Order Confirmation - Success / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1958-33958) `1958:33958` | mobilni: da (Note 4, naslovi 1, ostalo 4); desktop: da (Note 0, naslovi 1, ostalo 0) | Narudžba je uspjela. | uspjeh, pouzeće, detalji, dostava, newsletter i pomoć |
| Potvrda — neuspjeh | [ Order Confirmation - Fail / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2064-59322) `2064:59322` | [Order Confirmation - Fail / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2064-59359) `2064:59359` | mobilni: da (Note 0, naslovi 1, ostalo 2); desktop: da (Note 0, naslovi 1, ostalo 0) | Plaćanje nije uspjelo. Mobilni naziv ima razmak na početku. | neuspjeh, razlog i povratak na blagajnu |
| Potvrda — bankovna uplata | [Order Confirmation - Bank Transfer / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2349-41533) `2349:41533` | [Order Confirmation - Bank Transfer / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2349-41568) `2349:41568` | mobilni: da (Note 2, naslovi 1, ostalo 4); desktop: da (Note 0, naslovi 1, ostalo 0) | Potvrda s podacima za uplatu. | podaci za uplatu, kopiranje i HUB-3 barkod |
| Prijava i registracija | [Login / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=797-9079) `797:9079` | [Login / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1399-18893) `1399:18893` | mobilni: da (Note 0, naslovi 3, ostalo 8); desktop: da (Note 0, naslovi 3, ostalo 0) | Prijava, registracija i društvene prijave. | prijava, registracija, uvjeti i newsletter; društvena prijava nije |
| Račun — pregled | [User Account / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=797-10140) `797:10140` | [User Account / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1399-19665) `1399:19665` | mobilni: da (Note 6, naslovi 2, ostalo 4); desktop: da (Note 2, naslovi 4, ostalo 0) | Početna stranica korisničkog računa. | izbornik, obavijesti i nedavne narudžbe; nagrade nisu |
| Račun — narudžbe | [User Account - Orders / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=797-10756) `797:10756` | [User Account - Orders / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1409-16558) `1409:16558` | mobilni: da (Note 0, naslovi 1, ostalo 12); desktop: da (Note 0, naslovi 1, ostalo 0) | Popis narudžbi. | kartice, statusi i iznosi; radnje narudžbe nisu |
| Račun — jedna narudžba | [User Account - Single Order / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=821-5650) `821:5650` | [User Account - Single Order / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1414-17261) `1414:17261` | mobilni: da (Note 2, naslovi 5, ostalo 4); desktop: ne | Detalj jedne narudžbe. | stavke, iznosi, dostava, plaćanje i adrese |
| Račun — promocije | [User Account - Promotions / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=828-6007) `828:6007` | [User Account - Promotions / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1414-18433) `1414:18433` | mobilni: da (Note 0, naslovi 3, ostalo 14); desktop: da (Note 2, naslovi 4, ostalo 0) | Promocije i nagrade u računu. | nije još implementirano |
| Račun — adrese | [User Account - Addresses / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=839-6102) `839:6102` | [User Account - Addresses / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1414-19355) `1414:19355` | mobilni: da (Note 0, naslovi 3, ostalo 8); desktop: da (Note 0, naslovi 3, ostalo 0) | Spremljene adrese. | dostava i naplata, uređivanje |
| Račun — uredi adresu | [User Account - Edit Address / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=965-10731) `965:10731` | [User Account - Edit Address / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1414-19631) `1414:19631` | mobilni: da (Note 0, naslovi 1, ostalo 4); desktop: da (Note 0, naslovi 1, ostalo 0) | Unos ili izmjena adrese. | obrazac, županija i spremanje |
| Račun — spremljene kartice | [User Account - Saved Payment Options / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=965-11050) `965:11050` | [User Account - Saved Payment Options / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1424-18342) `1424:18342` | mobilni: da (Note 0, naslovi 1, ostalo 12); desktop: da (Note 0, naslovi 1, ostalo 0) | Spremljeni načini plaćanja. | nije još implementirano |
| Račun — podaci | [User Account - Account Details / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=970-12202) `970:12202` | [User Account - Account Details / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1424-18717) `1424:18717` | mobilni: da (Note 0, naslovi 2, ostalo 6); desktop: da (Note 0, naslovi 2, ostalo 0) | Podaci o korisničkom računu. | podaci, lozinka i newsletter |
| Greška 404 | [Error 404 / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=839-7441) `839:7441` | [Error 404 / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1437-17658) `1437:17658` | mobilni: da (Note 0, naslovi 2, ostalo 2); desktop: da (Note 0, naslovi 2, ostalo 0) | Stranica nije pronađena. | 404 predložak, pretraga i povratak na početnu |
| Tekstualna stranica | [Text Content Page / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=839-7774) `839:7774` | [Text Content Page / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1526-25557) `1526:25557` | mobilni: da (Note 2, naslovi 0, ostalo 0); desktop: ne | Zadani predložak za pravne i info stranice. Desktop ima i drugi frame istog naziva. | page.php za tekstualne stranice |
| O nama | [About Us / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=843-8568) `843:8568` | [About Us / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1526-25902) `1526:25902` | mobilni: da (Note 0, naslovi 5, ostalo 3); desktop: da (Note 0, naslovi 5, ostalo 0) | Stranica O nama. | nije još implementirano |
| Kontakt | [Contact / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=843-9711) `843:9711` | [Contact / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1526-26532) `1526:26532` | mobilni: da (Note 0, naslovi 7, ostalo 10); desktop: da (Note 0, naslovi 7, ostalo 0) | Kontakt obrazac. | nije još implementirano |
| Prijedlozi | [Suggestions / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=843-10558) `843:10558` | [Suggestions / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1526-27187) `1526:27187` | mobilni: da (Note 0, naslovi 1, ostalo 2); desktop: da (Note 0, naslovi 1, ostalo 0) | Obrazac za prijedloge. | nije još implementirano |
| Centar za podršku | [Support Hub / Mobile](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=843-10974) `843:10974` | [Support Hub / Desktop](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1537-27694) `1537:27694` | mobilni: da (Note 2, naslovi 3, ostalo 2); desktop: da (Note 0, naslovi 3, ostalo 0) | Početna stranica podrške. | nije još implementirano |

### Dodatni frameovi uz ekrane

| Naziv | ID | Poveznica | Anotacije | Što je i gdje se koristi | U repou |
| --- | --- | --- | --- | --- | --- |
| Text Content Page / Desktop | `2485:44280` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2485-44280) | ne | Drugi desktop frame tekstualne stranice, isti naziv i veličina, sadržaj Lorem ipsum. | nije još implementirano |
| Sticky Footer / Single Product | `2188:48485` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2188-48485) | da (Note 1, naslovi 0, ostalo 4) | Ljepljivo dno stranice proizvoda na mobilnom. | ljepljivo dno na mobilnom |
| Sticky Footer / Single Product - Desktop | `2188:48773` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2188-48773) | da (Note 1, naslovi 0, ostalo 2) | Ljepljivo dno stranice proizvoda na desktopu. | ljepljiva traka nakon glavnog gumba |
| Sticky Footer / Cart | `2216:39846` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2216-39846) | da (Note 1, naslovi 0, ostalo 4) | Ljepljivo dno košarice. | ljepljivo dno košarice na mobilnom |
| Product Grid Element Annotation | `2244:56859` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2244-56859) | da (Note 7, naslovi 0, ostalo 2) | Anotacija kartice proizvoda u mreži. | kartica proizvoda na petlji trgovine |
| Na čekanju | `864:11805` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=864-11805) | nije provjereno | Natpis Na čekanju na stranici Design. | nije još implementirano |

## Popupovi i preklopi

| Naziv | ID | Poveznica | Što je i gdje se koristi | U repou |
| --- | --- | --- | --- | --- |
| Popup / Write Review | `545:2610` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=545-2610) | Obrazac za pisanje recenzije. | nije još implementirano |
| Popup / Single Product Reviews | `1545:29010` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1545-29010) | Popis recenzija proizvoda na mobilnom. | nije još implementirano |
| Popup / Single Product Reviews / Desktop | `1545:29616` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1545-29616) | Popis recenzija proizvoda na desktopu. | nije još implementirano |
| Popup / Breadcrumb | `2183:47182` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2183-47182) | Putanja mrvica kao popup. | nije još implementirano |
| Popup / Remove Wishlist Products | `2064:49118` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2064-49118) | Potvrda brisanja s liste želja. | potvrda pražnjenja liste želja |
| Popup / Wishlist Callout | `669:6735` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=669-6735) | Poziv na prijavu zbog liste želja. | poziv gostu da spremi listu prijavom |
| Popup / Cart Details | `2201:38761` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2201-38761) | Detalji košarice. | detalji narudžbe na mobilnom |
| Popup / Remove Cart Products | `1063:14971` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1063-14971) | Potvrda brisanja iz košarice. | potvrda pražnjenja košarice |
| Popup / Promo Code | `2064:49227` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2064-49227) | Unos promo koda. | unos koda za popust |
| Popup / Promo Code / Sucess | `2064:59109` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2064-59109) | Promo kod je prihvaćen. U nazivu je tipfeler Sucess. | potvrda primijenjenog koda |
| Popup / Cart Callout | `2201:38459` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2201-38459) | Poziv vezan uz košaricu. | poziv gostu da spremi košaricu |
| Popup / Checkout Products | `2129:34670` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2129-34670) | Proizvodi na blagajni, mobilni. | popis proizvoda na blagajni |
| Popup / Checkout Products / Desktop | `2201:39696` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2201-39696) | Proizvodi na blagajni, desktop. | popis proizvoda na blagajni |
| Popup / Checkout Cash Payment | `1100:12411` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1100-12411) | Objašnjenje plaćanja pouzećem. | objašnjenje kad je pouzeće nedostupno |
| Popup / Login Form | `2201:39379` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2201-39379) | Prijava s blagajne. | prijava s blagajne |
| Popup / Checkout Details | `715:6827` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=715-6827) | Detalji narudžbe na blagajni. | detalji narudžbe na blagajni |
| Popup / Promotion Information | `1971:38065` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1971-38065) | Informacije o promociji. | nije još implementirano |
| Popup / Addresses Callout | `1975:38427` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1975-38427) | Poziv vezan uz adrese. | nije još implementirano |
| Popup / Add New Card | `1975:38734` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1975-38734) | Dodavanje nove kartice. | nije još implementirano |
| Popup / Payments Callout | `1975:38609` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1975-38609) | Poziv vezan uz plaćanje. | nije još implementirano |
| Popup / Delete Saved Card | `970:12582` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=970-12582) | Potvrda brisanja spremljene kartice. | nije još implementirano |
| Popup / Account Details Callout | `1714:29396` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1714-29396) | Poziv vezan uz podatke računa. | nije još implementirano |
| Popup / Checkout Exit | `944:10118` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=944-10118) | Izlazak iz blagajne. Nalazi se u sekciji Sections. | potvrda izlaska s blagajne |
| Popup / Login | `1967:35708` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1967-35708) | Prijava. Nalazi se u sekciji Sections. | popup Zašto račun |
| Popup / Search Focus | `430:3128` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=430-3128) | Pretraga nakon fokusa, mobilni. | overlay pretrage, nedavne i popularne |
| Popup / Search Typing | `460:4054` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=460-4054) | Pretraga tijekom tipkanja, mobilni. | typeahead prijedlozi i kartice |
| Popup / Added to Cart | `545:2671` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=545-2671) | Potvrda da je proizvod dodan u košaricu, mobilni. | popup Dodano u košaricu |
| Popup / Added to Cart / Desktop | `2188:48941` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2188-48941) | Ista potvrda za desktop. Frame je 375 px širok, kao mobilni. | popup Dodano u košaricu |
| Popup / Sort Product | `236:6150` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=236-6150) | Sortiranje, mobilni. | nije još implementirano |
| Popup / Quantity Picker  | `465:4361` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=465-4361) | Odabir količine, mobilni. Naziv ima razmak na kraju. | mobilni odabir količine |
| Popup / Choose Product Options | `556:2823` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=556-2823) | Odabir varijante proizvoda. | popup izbora varijante |
| Popup / Filtering | `303:8821` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=303-8821) | Filteri, mobilni. | mobilni sheet filtera |
| Popup / Filtering Open | `397:3990` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=397-3990) | Otvorena grupa filtera, mobilni. | otvorene skupine, pretraga i histogram |
| Menu / Logged In / Mobile | `430:2626` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=430-2626) | Mobilni izbornik za prijavljenog korisnika. | nije još implementirano |
| Menu / Logged Off / Mobile | `999:11497` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=999-11497) | Mobilni izbornik za gosta. | nije još implementirano |
| Menu / Open Category / Mobile | `1240:13634` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1240-13634) | Mobilni izbornik s otvorenom kategorijom. | nije još implementirano |
| Dropdown / Sort Product / Desktop | `1545:29680` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1545-29680) | Sortiranje, desktop. | nije još implementirano |
| Dropdown / Quantity Picker / Desktop | `1557:31025` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1557-31025) | Odabir količine, desktop. | desktop odabir količine |
| Dropdown / Search Typing / Desktop | `1557:29795` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1557-29795) | Pretraga tijekom tipkanja, desktop. | typeahead padajući izbornik |
| Dropdown / Search Focus / Desktop | `1557:29751` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1557-29751) | Pretraga nakon fokusa, desktop. | padajući izbornik nedavnih i popularnih |
| Dropdown / Support  / Desktop | `1177:13573` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1177-13573) | Padajući izbornik podrške. U nazivu su dva razmaka. | nije još implementirano |
| Dropdown / Account /  Logged In  / Desktop | `1177:13655` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1177-13655) | Račun prijavljenog korisnika, desktop. U nazivu su višak razmaci. | nije još implementirano |
| Dropdown / Account / Logged Off  / Desktop | `1199:13035` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1199-13035) | Račun gosta, desktop. U nazivu su višak razmaci. | nije još implementirano |
| Mega Menu / Categories / Desktop | `1270:18689` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1270-18689) | Mega izbornik kategorija. | nije još implementirano |
| Mega Menu / Brands / Desktop | `1270:18789` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1270-18789) | Mega izbornik brendova. | nije još implementirano |
| Mega Menu / Goals  / Desktop | `1270:18889` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1270-18889) | Mega izbornik ciljeva. U nazivu su dva razmaka. | nije još implementirano |

## Komponente

Skupovi komponenti na stranici Design MCP prikazuje kao frameove s varijantama unutra. Samostalne komponente su simboli.

### Skupovi komponenti

| Naziv | ID | Poveznica | Što je i gdje se koristi | U repou |
| --- | --- | --- | --- | --- |
| Button | `28:589` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=28-589) | Gumb. Primary, Accent, Outline i Link; Default, Hover i Disabled. | `.gumb` u `assets/css/komponente.css` |
| Chip | `55:497` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=55-497) | Čip za filter i slične oznake. | nije još implementirano |
| Label | `55:502` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=55-502) | Oznaka statusa narudžbe, zalihe ili informacije o proizvodu. | nije još implementirano |
| Icon Button | `168:10909` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=168-10909) | Gumb samo s ikonom. | nije još implementirano |
| Radio Button | `297:2123` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=297-2123) | Radio gumb. | nije još implementirano |
| Switch | `305:2158` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=305-2158) | Prekidač. | nije još implementirano |
| Checkbox | `337:2401` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=337-2401) | Potvrdni okvir. | nije još implementirano |
| Author Avatar | `556:2972` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=556-2972) | Avatar autora. | nije još implementirano |
| Avatar | `610:2616` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=610-2616) | Avatar u boji. | nije još implementirano |
| Progress Bar | `637:2663` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=637-2663) | Traka napretka. | nije još implementirano |
| Divider | `646:3402` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=646-3402) | Razdjelnik. | nije još implementirano |
| _Divider Thin Shades | `651:2731` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=651-2731) | Tanki razdjelnik u nijansama. | nije još implementirano |
| _Divider Thick Shades | `651:2732` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=651-2732) | Debeli razdjelnik u nijansama. | nije još implementirano |
| Input Field | `746:4993` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=746-4993) | Polje za unos. | `.polje` u `assets/css/komponente.css` |
| _Label Types / Order Status | `832:11764` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=832-11764) | Vrste oznake statusa narudžbe. | nije još implementirano |
| _Label Types / Stock Status | `832:11768` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=832-11768) | Vrste oznake zalihe. | nije još implementirano |
| _Label Types / Product Info | `832:11772` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=832-11772) | Vrste oznake informacije o proizvodu. | nije još implementirano |
| _Label Types / Other | `832:11775` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=832-11775) | Ostale oznake, uključujući baznu i najnižu cijenu. | nije još implementirano |
| Breadcrumb | `918:8013` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=918-8013) | Jedna stavka putanje mrvica. | nije još implementirano |
| Badge | `944:10174` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=944-10174) | Značka broja, npr. na košarici. | nije još implementirano |
| Carousel Arrow | `1441:18506` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1441-18506) | Strelica karusela. | nije još implementirano |
| Logotype - Full - Horizontal | `1272:19108` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1272-19108) | Vodoravni logotip. | nije još implementirano |
| Variant Selector / Product Type | `174:1481` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=174-1481) | Odabir vrste proizvoda. | nije još implementirano |
| Variant Selector / Size | `181:1494` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=181-1494) | Odabir veličine. | nije još implementirano |
| Accordion | `209:1867` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=209-1867) | Harmonika, zatvorena i otvorena. | nije još implementirano |
| Product Card | `236:6552` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=236-6552) | Kartica proizvoda. | `template-parts/kartica-proizvoda.php` i `assets/css/kartica.css` |
| Filter Accordion Item | `308:2163` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=308-2163) | Stavka harmonike u filterima. | nije još implementirano |
| Search Input | `346:2307` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=346-2307) | Polje za pretragu. | nije još implementirano |
| Checkbox Row | `368:2300` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=368-2300) | Red s potvrdnim okvirom. | nije još implementirano |
| Quantity Selector | `465:4600` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=465-4600) | Odabir količine. | nije još implementirano |
| AI Summary Accordion | `480:2540` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=480-2540) | Harmonika AI sažetka. | nije još implementirano |
| Star Rating | `58:646` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=58-646) | Ocjena zvjezdicama. | nije još implementirano |
| Category Card | `637:2756` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=637-2756) | Kartica kategorije, mobilni. | nije još implementirano |
| Brand List Item | `671:3454` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=671-3454) | Stavka popisa brendova. | nije još implementirano |
| Callout | `669:6713` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=669-6713) | Pozivni blok. | nije još implementirano |
| Message Block | `769:5020` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=769-5020) | Poruka u boji. | nije još implementirano |
| Button / Social sign-in | `800:5391` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=800-5391) | Gumb za društvenu prijavu. | nije još implementirano |
| SupportAccordion | `847:7515` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=847-7515) | Harmonika podrške. | nije još implementirano |
| Shipping Progress Bar | `947:9782` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=947-9782) | Traka do besplatne dostave. | nije još implementirano |
| Mobile Menu Item | `944:10431` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=944-10431) | Stavka mobilnog izbornika. | nije još implementirano |
| Order Card | `954:11640` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=954-11640) | Kartica narudžbe, mobilni. | kartica narudžbe bez radnji |
| User Account Page Header | `968:10094` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=968-10094) | Zaglavlje stranice računa. | mobilno zaglavlje podstranice |
| Reward History | `954:12326` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=954-12326) | Povijest nagrada. | nije još implementirano |
| Overlay Header | `1240:14091` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1240-14091) | Zaglavlje preklopa. | ljuska preklopa |
| CategoryCard / Desktop | `1449:17973` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1449-17973) | Kartica kategorije, desktop. | nije još implementirano |
| User Account Menu | `1506:23039` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1506-23039) | Izbornik korisničkog računa. | izbornik, točke i odjava |
| Order Card / Desktop | `1512:22372` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1512-22372) | Kartica narudžbe, desktop. | redak narudžbe bez radnji |
| Search Result | `991:10697` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=991-10697) | Jedan rezultat pretrage. | nije još implementirano |
| Main Menu Item | `1177:13365` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1177-13365) | Stavka glavnog izbornika. | nije još implementirano |
| Main Menu Item / With Icon | `1177:13400` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1177-13400) | Stavka glavnog izbornika s ikonom. | nije još implementirano |
| Menu Item | `1240:13497` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1240-13497) | Stavka izbornika. | nije još implementirano |
| Mega Menu Special Item | `1266:13479` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1266-13479) | Posebna stavka mega izbornika. | nije još implementirano |
| Category Column Header | `1268:13437` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1268-13437) | Zaglavlje stupca kategorija. | nije još implementirano |
| Menu Special Item | `1276:13604` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1276-13604) | Posebna stavka izbornika. | nije još implementirano |
| Cart Item / Desktop | `1486:21600` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1486-21600) | Stavka košarice, desktop. | stavka košarice |
| Wishlist Item | `681:3816` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=681-3816) | Stavka liste želja. | stavka liste želja |
| Cart Item | `717:4476` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=717-4476) | Stavka košarice, mobilni. | stavka košarice |
| Carousel Controls | `1633:41243` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1633-41243) | Kontrole karusela. | nije još implementirano |
| Rating star buttons | `1682:64571` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1682-64571) | Gumbi za ocjenu zvjezdicama. | nije još implementirano |
| Breadcrumb Trail / Desktop | `1814:32022` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1814-32022) | Putanja mrvica, desktop. | nije još implementirano |
| Bank Transfer Option | `1849:73822` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1849-73822) | Opcija bankovne uplate. | nije još implementirano |
| Cash on Delivery Option | `1849:73842` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1849-73842) | Opcija pouzeća. | nije još implementirano |
| Card Payment Option | `1849:73922` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1849-73922) | Opcija kartičnog plaćanja. | nije još implementirano |
| Home Delivery Option | `1849:74645` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1849-74645) | Dostava na adresu. | nije još implementirano |
| Parcel Locker Delivery Option | `1849:74702` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1849-74702) | Dostava u paketomat. | nije još implementirano |
| Coupon Code Checkbox | `1881:75144` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1881-75144) | Potvrdni okvir za kupon. | nije još implementirano |
| Checkout Note | `1881:75550` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1881-75550) | Napomena na blagajni. | nije još implementirano |
| Create Account Checkbox | `1881:75748` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1881-75748) | Potvrdni okvir za otvaranje računa. | nije još implementirano |
| Shipping Info | `1966:35119` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1966-35119) | Podaci o dostavi. | nije još implementirano |
| Email Optin Form | `2064:49263` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2064-49263) | Obrazac za newsletter. | nije još implementirano |
| Billing Adress Checkbox | `1881:76090` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1881-76090) | Potvrdni okvir za adresu računa. U nazivu je tipfeler Adress. | nije još implementirano |
| Newsletter Block | `2207:38360` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2207-38360) | Blok newslettera. | nije još implementirano |
| Footer Newsletter Block | `2244:44552` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2244-44552) | Blok newslettera u podnožju. | nije još implementirano |
| Header / Mobile | `146:10354` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=146-10354) | Zaglavlje, mobilni. | `header.php`, mobilni izbornik |
| Header / Desktop | `1505:21833` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1505-21833) | Zaglavlje, desktop. | `header.php`, padajući račun i podrška |
| Section Header | `1218:12972` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1218-12972) | Zaglavlje sekcije. | nije još implementirano |
| Frame 4612 | `2502:45728` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2502-45728) | Frame bez sređenog naziva u sekciji Patterns. Nije komponenta za kopiranje. | nije još implementirano |

### Samostalne komponente

| Naziv | ID | Poveznica | Što je i gdje se koristi | U repou |
| --- | --- | --- | --- | --- |
| Rating Star | `59:769` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=59-769) | Jedna zvjezdica ocjene. | nije još implementirano |
| Scroll Bar | `303:9094` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=303-9094) | Klizač. | nije još implementirano |
| Simple Elipse | `944:10450` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=944-10450) | Jednostavna elipsa. | nije još implementirano |
| Blog Post Card | `78:2297` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=78-2297) | Kartica blog objave. | nije još implementirano |
| Feature Item | `70:562` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=70-562) | Stavka pogodnosti. | nije još implementirano |
| Forum Post Card | `78:2414` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=78-2414) | Kartica forumske objave. | nije još implementirano |
| Product Review Headline | `236:2417` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=236-2417) | Naslov recenzija proizvoda. | nije još implementirano |
| Single Product Review | `236:2416` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=236-2416) | Jedna recenzija proizvoda. | nije još implementirano |
| Payment Methods and Cards | `236:2852` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=236-2852) | Načini plaćanja i kartice. | nije još implementirano |
| Price Filter | `399:2240` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=399-2240) | Filter cijene. | nije još implementirano |
| Icon and Text | `441:2370` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=441-2370) | Ikona i tekst. | nije još implementirano |
| See All Card | `504:5285` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=504-5285) | Kartica Pogledaj sve. | nije još implementirano |
| Contact Information | `843:10232` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=843-10232) | Kontakt podaci. | nije još implementirano |
| Filter Button | `926:11085` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=926-11085) | Gumb filtera. | nije još implementirano |
| Sort Button | `926:11086` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=926-11086) | Gumb sortiranja. | nije još implementirano |
| Product Card/Filter Results - Divider | `928:12188` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=928-12188) | Razdjelnik rezultata filtera. | nije još implementirano |
| Cart Image Group | `944:10261` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=944-10261) | Grupa slika u košarici. | nije još implementirano |
| Address Form | `965:10641` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=965-10641) | Obrazac adrese. | nije još implementirano |
| Leave Review Card | `954:12038` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=954-12038) | Kartica za ostavljanje recenzije. | nije još implementirano |
| Leave Review Header | `954:12178` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=954-12178) | Zaglavlje ostavljanja recenzije. | nije još implementirano |
| Saved Payment Method | `965:11244` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=965-11244) | Spremljeni način plaćanja. | nije još implementirano |
| Credit Card Input | `970:11758` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=970-11758) | Unos kartice. | nije još implementirano |
| Payment Icons Block | `1050:14489` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1050-14489) | Blok ikona plaćanja. | nije još implementirano |
| Data List | `1075:12613` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1075-12613) | Popis podataka. | nije još implementirano |
| Cart Item/Recently Viewed | `2025:34831` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2025-34831) | Stavka nedavno pregledanog proizvoda. | nije još implementirano |
| Checkout Line Item | `999:11303` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=999-11303) | Stavka na blagajni, mobilni. | nije još implementirano |
| Checkout Line Item - Desktop | `2201:40090` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2201-40090) | Stavka na blagajni, desktop. | nije još implementirano |
| Product Grid / Bestsellers | `928:12423` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=928-12423) | Mreža najprodavanijih. | nije još implementirano |
| Section Header / Bestsellers | `928:12436` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=928-12436) | Zaglavlje sekcije najprodavanijih. | nije još implementirano |
| Purchase Benefits and Expert Block | `1648:42033` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1648-42033) | Pogodnosti kupnje i stručni blok. | nije još implementirano |
| Expert Review Block | `1648:42196` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1648-42196) | Stručni osvrt. | nije još implementirano |
| Brand Information Block | `1648:42197` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1648-42197) | Blok podataka o brendu. | nije još implementirano |
| Expert Profile | `1648:42150` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1648-42150) | Profil stručnjaka. | nije još implementirano |
| Reward Credit Balance | `1682:64494` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1682-64494) | Stanje nagradnog kredita. | nije još implementirano |
| Toast | `2183:47410` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2183-47410) | Kratka poruka, toast. | zajednički toast |
| Footer / Mobile | `121:1363` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=121-1363) | Podnožje, mobilni. Nije dijete sekcije Sections. | `footer.php` |
| Footer / Desktop | `1441:19177` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1441-19177) | Podnožje, desktop. Nije dijete sekcije Sections. | `footer.php` |
| Blog Post Carousel / Mobile | `901:8970` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=901-8970) | Karusel blog objava, mobilni. | nije još implementirano |
| Forum Post Carousel | `901:9112` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=901-9112) | Karusel forumskih objava, mobilni. | nije još implementirano |
| Product Carousel / Mobile | `901:7597` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=901-7597) | Karusel proizvoda, mobilni. | nije još implementirano |
| Blog Post Carousel / Desktop | `1470:23468` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1470-23468) | Karusel blog objava, desktop. | nije još implementirano |
| Forum Post Carousel / Desktop | `1470:23467` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1470-23467) | Karusel forumskih objava, desktop. | nije još implementirano |
| Product Carousel / Desktop | `1452:19956` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1452-19956) | Karusel proizvoda, desktop. | nije još implementirano |
| Category Card Grid / Mobile | `637:3177` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=637-3177) | Mreža kartica kategorija, mobilni. | nije još implementirano |

## Handoff bilješke

| Naziv | ID | Poveznica | Što je i gdje se koristi | U repou |
| --- | --- | --- | --- | --- |
| General Handoff Notes | `2254:41507` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2254-41507) | Opće handoff bilješke: izvor istine, anotacije, stanja, mediji i pitanja. | nije još implementirano |
| handoff_document | `2254:41509` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2254-41509) | Handoff dokument za agente i developere: breakpointi, tokeni, pristupačnost i hrvatski format. | nije još implementirano |
| Developoment - To Do | `1810:31785` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1810-31785) | Otvorena razvojna pitanja. U nazivu je tipfeler Developoment. | nije još implementirano |

Kratko iz handoffa:

- Izvor istine su dizajn i anotacije. Prototip se ignorira.
- Većina anotacija je na mobilnim ekranima. Desktop anotacije postoje samo gdje se desktop razlikuje.
- Mobilni izgled vrijedi ispod 768 px, desktop od 1024 px. Tablet nije nacrtan.
- Desktop sadržaj je najviše 1280 px, centriran. Mobilni bočni razmak je 16 px.
- Dodirna površina je najmanje 44×44 px.
- Cijene su u hrvatskom formatu, npr. `23,46 €`.
- Ikone su iz Untitled UI, kao SVG.

## Sažetak tokena

Vrijednosti su pročitane 28. 12. 2026. iz Figma varijabli na sekciji Colors, sekciji Typography i frameovima početne. U kodu još nema datoteke tokena.

### Boje

| Paleta | Zadana nijansa |
|---|---|
| Green Dark | 600 `#27847a` |
| Green Light | 600 `#b6efa0` |
| Yellow | 600 `#f5bf0f` |
| Orange | 600 `#f2720c` |
| Red | 600 `#fc0c04` |
| Blue | 600 `#1967d2` |
| Gray | 1000 `#1a1a1a`, white `#ffffff`, black `#000000` |

Semantičke boje teksta: Headings `#1a1a1a`, Paragraphs `#333333`, Input Placeholder `#808080`, Supporting `#666666`, Muted `#999999`.

### Razmaci i radijusi

Razmaci: 0, 2, 4, 8, 12, 16, 24, 32, 48, 64, 80 (desktop margina), 96, 999.

Radijusi potvrđeni na početnoj: sm 4, md 8, lg 12, xl 16, full 999. Radijus xxl 24 nije bio vezan na frameovima početne u ovom dohvatu.

### Tekst

Font je Google Sans Flex. Mobilni naslovi H1–H5: 24 / 22 / 20 / 18 / 16, SemiBold, visina retka 120 %. Mobilni odlomci: P 16, PS 14, PXS 12, Regular i Medium, visina retka 140 %. Desktop naslovi H1–H5: 34 / 28 / 26 / 22 / 18, SemiBold. Desktop stilovi odlomaka nisu definirani. Desktop H4 u Figmi piše `Desktop/h4`.

Samo datoteka tokena smije sadržavati sirove vrijednosti. Komponente koriste `var()`.

## Ostale stranice

| Naziv | ID | Poveznica | Što je i gdje se koristi | U repou |
| --- | --- | --- | --- | --- |
| Ideas for improvements | `1627:33837` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1627-33837) | Ideje za kasnija poboljšanja. | nije još implementirano |
| Workload Delegation | `1627:33839` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1627-33839) | Podjela posla. | nije još implementirano |
| Sitemap | `1:1036` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=1-1036) | Sitemap iz wireframeova. | nije još implementirano |

Za izgled trgovine vrijedi stranica Design. Wireframeovi su stariji i nisu izvor istine.

### E-mailovi

| Naziv | ID | Poveznica | U repou |
| --- | --- | --- | --- |
| Processing Order - Credit Card / Digital Wallets | `2322:41426` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2322-41426) | nije još implementirano |
| Processing Order - Credit Card / Digtal Wallets - Admin | `2458:1279` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2458-1279) | nije još implementirano |
| Product Reviews Approval | `2458:43908` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2458-43908) | nije još implementirano |
| Customer Note | `2446:43864` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2446-43864) | nije još implementirano |
| Order Competed | `2424:43299` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2424-43299) | nije još implementirano |
| Processing Order - Cash On Delivery | `2421:43111` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2421-43111) | nije još implementirano |
| Order On-Hold | `2417:42562` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2417-42562) | nije još implementirano |
| Processing Order - Bank Transfer | `2421:42927` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2421-42927) | nije još implementirano |
| Order Cancelled | `2426:43492` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2426-43492) | nije još implementirano |
| Refunded Order | `2429:43906` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2429-43906) | nije još implementirano |
| New Account | `2436:547` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2436-547) | nije još implementirano |
| Reset Password | `2436:43268` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2436-43268) | nije još implementirano |
| Email Address Confirmation - User Account | `2436:43365` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2436-43365) | nije još implementirano |
| Email Address Confirmation - Newsletter | `2436:43454` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2436-43454) | nije još implementirano |
| Call For Product Review | `2436:43540` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2436-43540) | nije još implementirano |
| Product Review Confirmation | `2436:43732` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2436-43732) | nije još implementirano |
| Order On-Hold - Reminder | `2426:43687` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2426-43687) | nije još implementirano |
| Email Footer | `2462:1389` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2462-1389) | nije još implementirano |
| Order Cancelled - Admin | `2458:1522` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2458-1522) | nije još implementirano |
| Support Files | `2494:44377` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2494-44377) | nije još implementirano |
| Email Header | `2477:1622` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2477-1622) | nije još implementirano |
| Addresses | `2465:44132` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2465-44132) | nije još implementirano |
| Bank Transfer Info | `2465:44226` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2465-44226) | nije još implementirano |
| Customer Support | `2467:1490` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2467-1490) | nije još implementirano |
| Order note | `2478:1658` | [otvori](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=2478-1658) | nije još implementirano |

## Ispravci u odnosu na stari pregled

- ID-evi ekrana, popupova i komponenti iz starog pregleda postoje u živoj datoteci.
- Footer / Mobile `121:1363` i Footer / Desktop `1441:19177` nisu djeca sekcije Sections. To su zasebne komponente.
- U sekciji Patterns postoji dodatni frame `Frame 4612` (`2502:45728`).
- Neki nazivi imaju višak razmaka: `Popup / Quantity Picker `, `Dropdown / Support  / Desktop`, `Dropdown / Account /  Logged In  / Desktop`, `Dropdown / Account / Logged Off  / Desktop`, `Mega Menu / Goals  / Desktop`.
- Mobilni naziv neuspjele potvrde počinje razmakom: ` Order Confirmation - Fail / Mobile`.

Stari pregled repozitorija i roadmapa više nije dio ovog dokumenta. Za pravila rada vrijedi `AGENTS.md`.
