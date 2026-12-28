/**
 * Vizualna usporedba s Figmom.
 * Mobilna širina je 375 px, desktop usporedba je 1280 px.
 * Desktop Figma frame je 1440 px s marginom 80 px, pa se referenca reže na srednjih 1280 px.
 *
 * Dok je blokira=false, CI pokreće usporedbu i sprema izvještaj, ali ne ruši PR.
 * Uključi blokiranje kad krene dizajn: postavi blokira na true i u workflowu
 * makni continue-on-error.
 */
export const blokira = false;

export const pragPiksela = 0.1;
export const najveciUdioRazlike = 0.02;

export const ekrani = [
  {
    id: 'pocetna',
    putanja: '/',
    reference: {
      375: 'pocetna-375.webp',
      1440: 'pocetna-1440.webp',
    },
  },
  {
    id: 'kategorija',
    putanja: '/product-category/vitamini/',
    reference: {
      375: 'kategorija-375.webp',
      1440: 'kategorija-1440.webp',
    },
  },
  {
    id: 'proizvod',
    putanja: '/product/vitamin-c-1000-mg/',
    reference: {
      375: 'proizvod-375.webp',
      1440: 'proizvod-1440.webp',
    },
  },
];

export const sirine = [
  { sirina: 375, visina: 800, referenca: 375, rezOd: 0, rezSirina: 375 },
  { sirina: 1280, visina: 800, referenca: 1440, rezOd: 80, rezSirina: 1280 },
];

/** Computed stilovi koje usporedba zapisuje. Očekivane vrijednosti dolaze kasnije, s tokenima. */
export const stilovi = [
  { selektor: 'body', svojstva: ['color', 'background-color', 'font-family', 'font-size'] },
  { selektor: 'a', svojstva: ['color'] },
];
