# QA lista za launch

Ručna provjera cijelog kupovnog toka. Agent je ne pokreće na stagingu ni produkciji. Staging je iza SiteGround captche. Ovu listu na stagingu radi Josip, na mobilnom i na desktopu.

Lokalna razvojna stranica služi za automatske provjere. Lighthouse i axe u CI-ju gledaju `http://127.0.0.1:8080`. Pragovi su upozorenje.

## Prije početka

- [ ] Otvoriti početnu i potvrditi da se učitava bez PHP greške.
- [ ] Tipkovnicom doći do poveznice „Preskoči na sadržaj” i otvoriti glavni sadržaj.
- [ ] Fokus je vidljiv na poveznicama, gumbima i poljima.

## Početna

- [ ] Hero, redovi proizvoda i kartice su vidljivi.
- [ ] Kartica vodi na stranicu proizvoda.
- [ ] Dodavanje u košaricu s kartice osvježava badge.

## PLP

- [ ] Trgovina i kategorija prikazuju popis, sortiranje i filtre.
- [ ] Na desktopu su vidljive krušne mrvice.
- [ ] Filtar mijenja popis i ostaje u adresi.

## PDP

- [ ] Naslov, cijena, galerija i dostupnost su točni.
- [ ] Varijacija mijenja cijenu i gumb.
- [ ] Dodavanje u košaricu otvara potvrdu.
- [ ] Srce sprema proizvod na listu želja.

## Košarica

- [ ] Stavka, količina, dostava i sažetak su točni.
- [ ] Uklanjanje stavke traži potvrdu.
- [ ] Prelazak na blagajnu radi.

## Blagajna

- [ ] Podaci, dostava i plaćanje mogu se ispuniti.
- [ ] Narudžba se može poslati pouzećem ili uplatom, prema dostupnim načinima.

## Potvrda

- [ ] Uspješna narudžba pokazuje broj i sažetak.
- [ ] Uplata i neuspjeh imaju svoje poruke.

## Račun

- [ ] Prijava i registracija rade.
- [ ] Nadzorna ploča, narudžbe, adrese i podaci se otvaraju.
- [ ] Odjava vraća gosta.

## Lista želja

- [ ] Spremljeni proizvodi su na `/lista-zelja/`.
- [ ] Filtar „Samo na zalihi” radi.
- [ ] Dodavanje u košaricu i uklanjanje rade.
- [ ] Badge broji samo objavljene proizvode.

## 404 i pravne stranice

- [ ] Nepostojeća adresa vraća HTTP 404.
- [ ] 404 ima naslov, pretragu i poveznicu na početnu.
- [ ] Uvjeti, privatnost, kolačići, dostava i povrati otvaraju tekstualni predložak.

## SEO i pristupačnost

- [ ] Naslov dokumenta i meta opis postoje na početnoj, PLP-u, PDP-u i tekstualnoj stranici.
- [ ] Na PDP-u JSON-LD proizvoda ima cijenu i dostupnost.
- [ ] Na PLP-u, PDP-u i stranici postoji BreadcrumbList.
- [ ] Slike proizvoda imaju `srcset`.
