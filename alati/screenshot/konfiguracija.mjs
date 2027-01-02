/**
 * Popis stranica i širina za Playwright pregled.
 * Novi ekran dodaj u `stranice`. Nova širina ide u `sirine`.
 */
export const sirine = [
  { naziv: '360', width: 360, height: 800 },
  { naziv: '768', width: 768, height: 1024 },
  { naziv: '1280', width: 1280, height: 800 },
];

/** Samo snimka za usporedbu s Figmom. Bez provjera. */
export const snimkaFigma = { naziv: '1440', width: 1440, height: 900 };

export const stranice = [
  { id: 'pocetna', putanja: '/', cijena: false },
  { id: 'trgovina', putanja: '/shop/', cijena: true, baznaNaKartici: true, omnibusNaKartici: true },
  { id: 'proizvod-jednostavni', putanja: '/product/vitamin-c-1000-mg/', cijena: true, jedinicna: true },
  { id: 'proizvod-akcija', putanja: '/product/magnezij-citrat/', cijena: true, omnibus: true, jedinicna: true },
  { id: 'proizvod-varijabilni', putanja: '/product/omega-3/', cijena: true },
  { id: 'proizvod-rasprodano', putanja: '/product/cink-15-mg/', cijena: true, zaliha: true },
  { id: 'kategorija', putanja: '/product-category/vitamini/', cijena: true, baznaNaKartici: true, omnibusNaKartici: true },
  { id: 'pretraga', putanja: '/?s=magnezij&post_type=product', cijena: true, baznaNaKartici: true, omnibusNaKartici: true },
  { id: 'kosarica', putanja: '/cart/', kosarica: true, cijena: true },
  { id: 'naplata', putanja: '/checkout/', kosarica: true, cijena: true },
  { id: 'potvrda-uspjeh', putanja: '', potvrda: 'uspjeh', cijena: true },
  { id: 'potvrda-uplata', putanja: '', potvrda: 'uplata', cijena: true },
  { id: 'potvrda-neuspjeh', putanja: '', potvrda: 'neuspjeh', cijena: false },
  { id: 'racun', putanja: '/my-account/', cijena: false },
  { id: 'racun-nadzorna', putanja: '/my-account/', cijena: false, prijava: true },
  { id: 'racun-narudzbe', putanja: '/my-account/orders/', cijena: true, prijava: true },
  { id: 'racun-narudzba', putanja: '/my-account/orders/', cijena: true, prijava: true, narudzba: true },
  { id: 'racun-adrese', putanja: '/my-account/edit-address/', cijena: false, prijava: true },
  { id: 'racun-adresa', putanja: '/my-account/edit-address/billing/', cijena: false, prijava: true },
  { id: 'racun-podaci', putanja: '/my-account/edit-account/', cijena: false, prijava: true },
  { id: 'lista-zelja', putanja: '/lista-zelja/', cijena: true, zelja: true },
  { id: 'cjenici', putanja: '/cjenici/', cijena: false },
  { id: 'greska-404', putanja: '/ova-stranica-ne-postoji-farmaceut/', cijena: false, status: 404 },
  { id: 'pravila-privatnosti', putanja: '/pravila-privatnosti/', cijena: false },
  { id: 'dizajn-sustav', putanja: '/dizajn-sustav/', cijena: false },
];
