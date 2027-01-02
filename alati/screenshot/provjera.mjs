/**
 * Zaštitni pregled razvojne stranice.
 * Pokreće se s: bash alati/pokreni-pregled-stranica.sh
 */
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import { spawnSync } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { sirine, snimkaFigma, stranice } from './konfiguracija.mjs';

const baza = (process.env.FARMACEUT_DEV_URL || 'http://127.0.0.1:8080').replace(/\/$/, '');
const izlaz = process.env.FARMACEUT_PREGLED_DIR || '/opt/cursor/artifacts/pregled-stranica';
const osigurajSkripta = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', 'osiguraj-dev-posluzitelj.sh');
const phpGreska = /(Fatal error|Parse error|Warning:|Notice:|Deprecated:)/;
const cijenaHr = /\d+,\d{2}\s*€/;
const potvrde = {};

function pripremiPotvrde() {
  if (potvrde.uspjeh) {
    return;
  }
  const korijen = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
  const wpPut = process.env.FARMACEUT_DEV_DIR || `${process.env.HOME}/farmaceut-dev`;
  const rezultat = spawnSync('wp', ['--path=' + wpPut, 'eval-file', path.join(korijen, 'alati/pripremi-potvrde.php')], {
    encoding: 'utf8',
    env: process.env,
  });
  if (rezultat.status !== 0) {
    throw new Error(`Potvrde narudžbe nisu pripremljene: ${rezultat.stderr || rezultat.stdout}`);
  }
  Object.assign(potvrde, JSON.parse(rezultat.stdout));
}

function urlStranice(stranica) {
  if (stranica.potvrda) {
    pripremiPotvrde();
    return potvrde[stranica.potvrda];
  }
  return `${baza}${stranica.putanja}`;
}

const greske = [];
const izvjestaj = {
  axe: [],
  dodir: [],
};

function zapis(poruka) {
  greske.push(poruka);
  console.error(`GREŠKA: ${poruka}`);
}

async function otvori(page, url) {
  let zadnja;
  for (let pokusaj = 1; pokusaj <= 5; pokusaj += 1) {
    try {
      return await page.goto(url, { waitUntil: 'networkidle', timeout: 30000 });
    } catch (err) {
      zadnja = err;
      const tekst = String(err);
      if (!/ERR_CONNECTION_REFUSED|ERR_EMPTY_RESPONSE|ERR_CONNECTION_RESET/.test(tekst) || pokusaj === 5) {
        throw err;
      }
      osigurajPosluzitelj();
      await new Promise((resolve) => {
        setTimeout(resolve, 500);
      });
    }
  }
  throw zadnja;
}

async function dodajUZelje(page) {
  await otvori(page, `${baza}/product/vitamin-c-1000-mg/`);
  const srce = page.locator('[data-pdp-zelja]');
  if ((await srce.count()) < 1) {
    throw new Error('Na stranici proizvoda nema gumba liste želja.');
  }
  if ((await srce.getAttribute('aria-pressed')) !== 'true') {
    await srce.click();
    await page.waitForFunction(() => document.querySelector('[data-pdp-zelja]')?.getAttribute('aria-pressed') === 'true');
  }
  await otvori(page, `${baza}/product/magnezij-citrat/`);
  const drugo = page.locator('[data-pdp-zelja]');
  if ((await drugo.getAttribute('aria-pressed')) !== 'true') {
    await drugo.click();
    await page.waitForFunction(() => document.querySelector('[data-pdp-zelja]')?.getAttribute('aria-pressed') === 'true');
  }
}

async function dodajUKosaricu(page) {
  await otvori(page, `${baza}/product/vitamin-c-1000-mg/`);
  const glavni = page.locator('button.single_add_to_cart_button');
  if (await glavni.isVisible()) {
    await glavni.click();
  } else {
    await page.locator('[data-pdp-sticky-dodaj]').click();
  }
  await page.locator('[data-dodano]').waitFor({ state: 'visible', timeout: 15000 });
}

function samoPrekidVeze(konzola) {
  return konzola.length > 0 && konzola.every((tekst) => /ERR_CONNECTION_REFUSED|ERR_EMPTY_RESPONSE|ERR_CONNECTION_RESET/.test(tekst));
}

function osigurajKuponZaPregled() {
  const wpPut = process.env.FARMACEUT_DEV_DIR || `${process.env.HOME}/farmaceut-dev`;
  const rezultat = spawnSync(
    'wp',
    [
      '--path=' + wpPut,
      'eval',
      "if (!wc_get_coupon_id_by_code('zima20')) { $kupon = new WC_Coupon(); $kupon->set_code('zima20'); $kupon->set_discount_type('fixed_cart'); $kupon->set_amount(1); $kupon->save(); }",
    ],
    { encoding: 'utf8', env: process.env },
  );
  if (rezultat.status !== 0) {
    throw new Error(`Kupon za pregled nije pripremljen: ${rezultat.stderr || rezultat.stdout}`);
  }
}

async function stanjeToasta(page) {
  return page.evaluate(() => {
    const toast = document.querySelector('[data-preklop-toast]');
    const tekst = document.querySelector('[data-preklop-toast-tekst]');
    const uspjeh = document.querySelector('[data-promo-uspjeh]');
    const greska = document.querySelector('[data-promo-greska]');
    return {
      toastVidljiv: Boolean(toast && !toast.hidden),
      toastTekst: tekst ? tekst.textContent : '',
      uspjehVidljiv: Boolean(uspjeh && !uspjeh.hidden),
      greskaVidljiva: Boolean(greska && !greska.hidden),
      greskaTekst: greska ? greska.textContent : '',
    };
  });
}

async function provjeriPromoToast(page, stranica, sirina) {
  osigurajKuponZaPregled();
  const oznaka = `${stranica.id} @ ${sirina.naziv}`;

  await page.locator('[data-kosarica-kupon-otvori]').click();
  await page.locator('[data-promo-kod]').waitFor({ state: 'visible' });
  await page.locator('#promo-kod-polje').fill('zima20');
  await page.locator('[data-promo-forma] button[type="submit"]').click();
  await page.locator('[data-promo-uspjeh]').waitFor({ state: 'visible', timeout: 10000 });

  let stanje = await stanjeToasta(page);
  if (stanje.toastVidljiv) {
    zapis(`${oznaka}: nakon uspješnog koda ostao je toast "${stanje.toastTekst}"`);
  }

  await page.locator('[data-promo-ukloni]').click();
  await page.locator('[data-promo-unos]').waitFor({ state: 'visible', timeout: 10000 });
  stanje = await stanjeToasta(page);
  if (!stanje.toastVidljiv || stanje.toastTekst !== 'Kod za popust je uklonjen.') {
    zapis(`${oznaka}: uklanjanje koda nije prikazalo potvrdu`);
  }

  await page.locator('#promo-kod-polje').fill('zima20');
  await page.locator('[data-promo-forma] button[type="submit"]').click();
  await page.locator('[data-promo-uspjeh]').waitFor({ state: 'visible', timeout: 10000 });
  stanje = await stanjeToasta(page);
  if (stanje.toastVidljiv) {
    zapis(`${oznaka}: nakon ponovnog koda ostao je toast "${stanje.toastTekst}"`);
  }

  await page.evaluate(() => {
    const toast = document.querySelector('[data-preklop-toast]');
    if (toast) {
      toast.removeAttribute('data-toast-kupon');
    }
    if (window.farmaceutPreklop) {
      window.farmaceutPreklop.toast('Proizvod je uklonjen iz košarice.', false);
    }
  });
  await page.locator('[data-promo-ukloni]').click();
  await page.locator('[data-promo-unos]').waitFor({ state: 'visible', timeout: 10000 });
  const pocetakToasta = Date.now();
  await page.evaluate(() => {
    const toast = document.querySelector('[data-preklop-toast]');
    if (toast) {
      toast.removeAttribute('data-toast-kupon');
    }
    if (window.farmaceutPreklop) {
      window.farmaceutPreklop.toast('Proizvod je uklonjen iz košarice.', false);
    }
  });
  await page.locator('#promo-kod-polje').fill('zima20');
  await page.locator('[data-promo-forma] button[type="submit"]').click();
  await page.locator('[data-promo-uspjeh]').waitFor({ state: 'visible', timeout: 10000 });
  stanje = await stanjeToasta(page);
  if (Date.now() - pocetakToasta < 3500 && (!stanje.toastVidljiv || stanje.toastTekst !== 'Proizvod je uklonjen iz košarice.')) {
    zapis(`${oznaka}: uspješan kod sakrio je nepovezanu poruku košarice`);
  }

  await page.locator('[data-promo-kod] .preklop__zatvori').click();
  await page.locator('[data-promo-kod]').waitFor({ state: 'hidden' });
  await page.evaluate(() => {
    if (window.farmaceutPreklop && typeof window.farmaceutPreklop.zatvoriToast === 'function') {
      window.farmaceutPreklop.zatvoriToast();
    }
  });
  await page.locator('[data-kosarica-kupon-otvori]').click();
  await page.locator('[data-promo-uspjeh]').waitFor({ state: 'visible', timeout: 10000 });
  await page.locator('[data-promo-ukloni]').click();
  await page.locator('[data-promo-unos]').waitFor({ state: 'visible', timeout: 10000 });
  await page.locator('[data-promo-kod] .preklop__zatvori').click();
  await page.locator('[data-promo-kod]').waitFor({ state: 'hidden' });
  await page.evaluate(() => {
    if (window.farmaceutPreklop && typeof window.farmaceutPreklop.zatvoriToast === 'function') {
      window.farmaceutPreklop.zatvoriToast();
    }
  });
  await otvori(page, `${baza}/cart/`);
  const kupon = page.locator('[data-kosarica-kupon-otvori]');
  if ((await kupon.count()) < 1 || (await kupon.first().innerText()).trim() !== 'Dodaj kod za popust') {
    zapis(`${oznaka}: nakon provjere koda košarica nije vraćena u početno stanje`);
  }
}

async function provjeriPaketomat(page, stranica, sirina) {
  const oznaka = `${stranica.id} @ ${sirina.naziv}`;
  const paket = page.locator('input.shipping_method[data-paketomat="1"]');
  if ((await paket.count()) < 1) {
    zapis(`${oznaka}: nema načina dostave GLS paketomat`);
    return;
  }

  await paket.first().check();
  await page.locator('[data-blagajna-paketomat]').first().waitFor({ state: 'visible', timeout: 10000 });
  await page.locator('[data-blagajna-paketomat]').first().click();
  await page.locator('[data-blagajna-paketomat-pretraga]').waitFor({ state: 'visible', timeout: 10000 });
  await page.locator('[data-blagajna-paketomat-pretraga]').fill('Vukovarska');
  const stavka = page.locator('[data-blagajna-paketomat-odaberi="HR10000-PLOCKER168"]');
  await stavka.waitFor({ state: 'visible', timeout: 10000 });
  await stavka.click();
  await page.locator('[data-blagajna-paketomat-odabir]').waitFor({ state: 'visible', timeout: 10000 });
  const prikaz = (await page.locator('[data-blagajna-paketomat-prikaz]').innerText()).trim();
  if (!prikaz.includes('HR10000-PLOCKER168')) {
    zapis(`${oznaka}: odabrani paketomat nije prikazan`);
  }

  await page.locator('input[name="payment_method"][value="cod"][data-blagajna-cod-blok="1"]').waitFor({ state: 'attached', timeout: 10000 });
  const cod = page.locator('input[name="payment_method"][value="cod"]');
  if ((await cod.count()) < 1 || (await cod.getAttribute('data-blagajna-cod-blok')) !== '1') {
    zapis(`${oznaka}: pouzeće nije onemogućeno uz paketomat`);
  }

  const adresa = page.locator('input.shipping_method[data-paketomat="0"]');
  if ((await adresa.count()) > 0) {
    await adresa.first().check();
    await page.waitForTimeout(500);
  }
  await otvori(page, `${baza}/checkout/`);
}

function osigurajPosluzitelj() {
  const rezultat = spawnSync('bash', [osigurajSkripta], {
    stdio: 'inherit',
    env: process.env,
  });
  if (rezultat.status !== 0) {
    throw new Error(`Razvojni poslužitelj ne odgovara na ${baza}/`);
  }
}

async function cekajPosluzitelj() {
  osigurajPosluzitelj();
}

async function prijaviSe(page) {
  await otvori(page, `${baza}/my-account/`);
  if (await page.locator('#username').count()) {
    await page.fill('#username', process.env.FARMACEUT_PREGLED_KORISNIK || 'pregled');
    await page.fill('#password', process.env.FARMACEUT_PREGLED_LOZINKA || 'PregledRacun1!');
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle' }),
      page.click('button[name="login"]'),
    ]);
  }
  if ((await page.locator('.racun-izbornik').count()) < 1) {
    throw new Error('Prijava za pregled računa nije uspjela.');
  }
}

async function urlNarudzbe(page) {
  await otvori(page, `${baza}/my-account/orders/`);
  const href = await page.locator('.racun-kartica__broj').first().getAttribute('href');
  if (!href) {
    throw new Error('Nema narudžbe za pregled računa.');
  }
  return href;
}

async function provjeriStranicu(page, stranica, sirina, konzola) {
  if (stranica.kosarica) {
    await dodajUKosaricu(page);
  }
  if (stranica.zelja) {
    await dodajUZelje(page);
  }
  if (stranica.prijava) {
    await prijaviSe(page);
  }

  const odgovor = await otvori(page, stranica.narudzba ? await urlNarudzbe(page) : urlStranice(stranica));
  if (stranica.kosarica) {
    await page.waitForFunction(
      () => /\d+,\d{2}/.test(document.body.innerText.replace(/\u00a0/g, ' ')),
      null,
      { timeout: 15000 },
    ).catch(() => {});
  }

  if (stranica.id === 'kosarica') {
    const kupon = page.locator('[data-kosarica-kupon-otvori]');
    if ((await kupon.count()) < 1 || (await kupon.first().innerText()).trim() !== 'Dodaj kod za popust') {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema gumba za kod za popust`);
    } else if (sirina.naziv === '1280') {
      await provjeriPromoToast(page, stranica, sirina);
    }
  }

  if (stranica.id === 'naplata') {
    const kupon = page.locator('[data-blagajna-kupon-kvacica]');
    if ((await kupon.count()) < 1) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema kvačice za kod za popust`);
    } else if (sirina.naziv === '1280') {
      await provjeriPaketomat(page, stranica, sirina);
    }
  }
  const status = odgovor ? odgovor.status() : 0;
  const ocekivaniStatus = stranica.status || 200;
  if (status !== ocekivaniStatus) {
    zapis(`${stranica.id} @ ${sirina.naziv}: HTTP ${status}, očekivano ${ocekivaniStatus}`);
  }

  const html = await page.content();
  if (phpGreska.test(html)) {
    zapis(`${stranica.id} @ ${sirina.naziv}: u HTML-u piše PHP greška`);
  }

  const jsGreske = konzola.filter((tekst) => !(stranica.status === 404 && /status of 404/.test(tekst)));
  if (jsGreske.length) {
    zapis(`${stranica.id} @ ${sirina.naziv}: JS greške: ${jsGreske.join(' | ')}`);
  }

  const sirinaDokumenta = await page.evaluate(() => document.documentElement.scrollWidth);
  if (sirinaDokumenta > sirina.width) {
    zapis(`${stranica.id} @ ${sirina.naziv}: vodoravni scroll (${sirinaDokumenta} > ${sirina.width})`);
  }

  const tekst = await page.locator('body').innerText();
  if (stranica.cijena && !cijenaHr.test(tekst.replace(/\u00a0/g, ' '))) {
    zapis(`${stranica.id} @ ${sirina.naziv}: nema cijene u hrvatskom formatu, npr. 23,46 €`);
  }

  if (stranica.jedinicna) {
    const jedinicna = page.locator('[data-farmaceut-cjenik-jedinicna]:not([hidden])');
    if ((await jedinicna.count()) < 1) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema vidljive jedinične cijene`);
    }
  }

  if (stranica.baznaNaKartici) {
    const bazna = page.locator('[data-farmaceut-cjenik-bazna]');
    if ((await bazna.count()) < 1) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema bazne cijene na kartici`);
    }
    const kartice = page.locator('.kartica-proizvoda');
    if ((await kartice.count()) < 1) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema kartice proizvoda`);
    }
    const prekrizenaBazna = page.locator('.kartica-proizvoda__bazna del, .kartica-proizvoda__bazna s');
    if ((await prekrizenaBazna.count()) > 0) {
      zapis(`${stranica.id} @ ${sirina.naziv}: bazna cijena na kartici je prekrižena`);
    }
  }

  if (stranica.omnibusNaKartici) {
    const omnibus = page.locator('[data-kartica-omnibus]');
    if ((await omnibus.count()) < 1) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema retka najniže cijene u 30 dana`);
    }
  }

  if (stranica.omnibus) {
    const pdpOmnibus = page.locator('[data-farmaceut-cjenik-omnibus]');
    const prekrizena = page.locator('p.price del .woocommerce-Price-amount, .price del .woocommerce-Price-amount');
    const akcija = page.locator('p.price ins .woocommerce-Price-amount, .price ins .woocommerce-Price-amount');
    const imaPdp = (await pdpOmnibus.count()) > 0;
    const imaKosaricu = (await prekrizena.count()) > 0 && (await akcija.count()) > 0;
    if (!imaPdp && !imaKosaricu) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema Omnibus prikaza najniže cijene`);
    }
  }

  if (stranica.id === 'kategorija' || stranica.id === 'trgovina') {
    const htmlFiltera = await page.content();
    if (!htmlFiltera.includes('filter-cijena__histogram')) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema histograma cijene`);
    }
    if (sirina.width < 1024) {
      const gumbFiltera = page.locator('[data-filter-gumb]');
      if ((await gumbFiltera.count()) < 1) {
        zapis(`${stranica.id} @ ${sirina.naziv}: nema gumba Filteri`);
      } else {
        await gumbFiltera.click();
        const sheet = page.locator('[data-filter-sloj]');
        await sheet.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
        if (await sheet.isHidden()) {
          zapis(`${stranica.id} @ ${sirina.naziv}: mobilni sheet filtera se nije otvorio`);
        }
        const cilj = page.locator('[data-filter-obrazac="mobilni"] .filter-skupina__naslov', { hasText: 'Zdravstveni cilj' });
        if ((await cilj.count()) < 1) {
          zapis(`${stranica.id} @ ${sirina.naziv}: nema skupine Zdravstveni cilj`);
        }
        await page.keyboard.press('Escape');
      }
    } else {
      const cilj = page.locator('[data-filter-obrazac="desktop"] .filter-skupina__naslov', { hasText: 'Zdravstveni cilj' });
      if ((await cilj.count()) < 1) {
        zapis(`${stranica.id} @ ${sirina.naziv}: nema skupine Zdravstveni cilj`);
      }
      if (stranica.id === 'trgovina') {
        const trazi = page.locator('[data-filter-obrazac="desktop"] [data-filter-trazi]');
        if ((await trazi.count()) < 1) {
          zapis(`${stranica.id} @ ${sirina.naziv}: nema pretrage unutar filtera s 20+ opcija`);
        }
      }
    }
  }

  if (sirina.width >= 1024 && stranica.id === 'pocetna') {
    const okidac = page.locator('[data-mega-okidac="kategorije"]');
    await okidac.hover();
    const ploca = page.locator('[data-mega-ploca="kategorije"]');
    await ploca.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    if (!(await ploca.isVisible())) {
      zapis(`${stranica.id} @ ${sirina.naziv}: mega izbornik kategorija se nije otvorio`);
    }
    await okidac.focus();
    await page.keyboard.press('ArrowDown');
    const fokusUPloci = await page.evaluate(() => {
      const aktivni = document.activeElement;
      return Boolean(aktivni && aktivni.closest('[data-mega-ploca="kategorije"]'));
    });
    if (!fokusUPloci) {
      zapis(`${stranica.id} @ ${sirina.naziv}: strelica nije premjestila fokus u mega izbornik`);
    }
    await page.keyboard.press('Escape');
    const fokusNaOkidacu = await page.evaluate(() => document.activeElement?.getAttribute('data-mega-okidac') === 'kategorije');
    if (!fokusNaOkidacu) {
      zapis(`${stranica.id} @ ${sirina.naziv}: Escape nije vratio fokus na stavku kategorija`);
    }
    if (await ploca.isVisible()) {
      zapis(`${stranica.id} @ ${sirina.naziv}: Escape nije zatvorio mega izbornik`);
    }
    await page.locator('[data-padajuci-gumb]').first().click();
    await okidac.focus();
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Escape');
    const fokusNakonPadajuceg = await page.evaluate(() => document.activeElement?.getAttribute('data-mega-okidac') === 'kategorije');
    if (!fokusNakonPadajuceg) {
      zapis(`${stranica.id} @ ${sirina.naziv}: Escape uz otvoreni padajući izbornik nije vratio fokus na kategorije`);
    }

    await okidac.hover();
    await ploca.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    await page.locator('.zaglavlje-desktop [data-pretraga-polje]').focus();
    await page.locator('[data-pretraga-sloj]').waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    await page.keyboard.press('Escape');
    const pretragaZatvorena = await page.evaluate(() => document.querySelector('[data-pretraga-sloj]')?.hidden === true);
    if (!pretragaZatvorena) {
      zapis(`${stranica.id} @ ${sirina.naziv}: Escape nije zatvorio overlay pretrage dok je mega izbornik bio otvoren`);
    }

    await page.keyboard.press('Escape');
    await page.locator('[aria-controls="zaglavlje-racun-izbornik"]').click();
    await okidac.hover();
    await ploca.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    await page.locator('#zaglavlje-racun-izbornik a').first().focus();
    await page.keyboard.press('Escape');
    const fokusNaRacunu = await page.evaluate(() => document.activeElement?.getAttribute('aria-controls') === 'zaglavlje-racun-izbornik');
    if (!fokusNaRacunu) {
      zapis(`${stranica.id} @ ${sirina.naziv}: Escape nije vratio fokus na gumb računa`);
    }
    const racunZatvoren = await page.evaluate(() => document.querySelector('#zaglavlje-racun-izbornik')?.hidden === true);
    if (!racunZatvoren) {
      zapis(`${stranica.id} @ ${sirina.naziv}: Escape nije zatvorio padajući izbornik računa`);
    }
    await page.keyboard.press('Escape');
    if (await ploca.isVisible()) {
      zapis(`${stranica.id} @ ${sirina.naziv}: drugi Escape nije zatvorio mega izbornik nakon zatvaranja računa`);
    }

    await page.locator('[aria-controls="zaglavlje-racun-izbornik"]').focus();
    await okidac.hover();
    await ploca.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    await page.keyboard.press('Escape');
    if (await ploca.isVisible()) {
      zapis(`${stranica.id} @ ${sirina.naziv}: Escape nije zatvorio mega izbornik dok je fokus bio na zatvorenom gumbu računa`);
    }
  }

  if (sirina.width < 1024 && stranica.id === 'pocetna') {
    await page.locator('[data-otvori-izbornik]').click();
    const izbornik = page.locator('#zaglavlje-izbornik');
    await izbornik.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    const kategorija = page.locator('[data-izbornik-drill-otvori="kategorije"]');
    const stil = await kategorija.evaluate((el) => {
      const izracun = getComputedStyle(el);
      return {
        borderTop: izracun.borderTopWidth,
        background: izracun.backgroundColor,
        paddingTop: izracun.paddingTop,
      };
    });
    if (stil.borderTop !== '0px' || stil.paddingTop !== '0px') {
      zapis(`${stranica.id} @ ${sirina.naziv}: mobilni gumb kategorije zadržava zadani stil gumba`);
    }
    await kategorija.click();
    const drill = page.locator('[data-izbornik-drill]');
    if (!(await drill.isVisible())) {
      zapis(`${stranica.id} @ ${sirina.naziv}: mobilni drill kategorija se nije otvorio`);
    }
    const fokusNatrag = await page.evaluate(() => document.activeElement?.hasAttribute('data-izbornik-natrag'));
    if (!fokusNatrag) {
      zapis(`${stranica.id} @ ${sirina.naziv}: drill nije premjestio fokus na gumb Natrag`);
    }
    const dijete = page.locator('[data-izbornik-drill] button.zaglavlje-izbornik__drill-stavka').first();
    if ((await dijete.count()) > 0) {
      const id = await dijete.getAttribute('data-izbornik-drill-id');
      await dijete.click();
      await page.locator('[data-izbornik-natrag]').click();
      const vraceni = await page.evaluate((ocekivani) => document.activeElement?.getAttribute('data-izbornik-drill-id') === ocekivani, id);
      if (!vraceni) {
        zapis(`${stranica.id} @ ${sirina.naziv}: korak natrag nije vratio fokus na stavku kategorije`);
      }
    }
    await page.locator('[data-izbornik-natrag]').click();
    const fokusKorijen = await page.evaluate(() => document.activeElement?.getAttribute('data-izbornik-drill-otvori') === 'kategorije');
    if (!fokusKorijen) {
      zapis(`${stranica.id} @ ${sirina.naziv}: povratak na korijen nije vratio fokus na Dodaci prehrani`);
    }
    await page.locator('[data-zatvori-izbornik]').click();
  }

  if (stranica.id === 'pocetna') {
    const polje = page.locator('[data-pretraga-polje]:visible').first();
    await polje.click();
    const sloj = page.locator('[data-pretraga-sloj]');
    await sloj.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    if (!(await sloj.isVisible())) {
      zapis(`${stranica.id} @ ${sirina.naziv}: fokus na pretragu nije otvorio overlay`);
    }
    const unos = sirina.width >= 1024 ? polje : page.locator('[data-pretraga-overlay-polje]');
    await unos.fill('mag');
    await page.locator('[data-pretraga-tipkanje]').waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    await page.waitForTimeout(500);
    const prijedlog = page.locator('[data-pretraga-pojmovi] [role="option"]').first();
    if ((await prijedlog.count()) < 1) {
      zapis(`${stranica.id} @ ${sirina.naziv}: tipkanje nije prikazalo prijedloge`);
    }
    await unos.press('ArrowDown');
    const oznacen = await page.evaluate(() => document.querySelector('[data-pretraga-pojmovi] [aria-selected="true"]') !== null);
    if (!oznacen) {
      zapis(`${stranica.id} @ ${sirina.naziv}: strelica nije označila prijedlog`);
    }
    const najava = await page.locator('[data-pretraga-najava]').textContent();
    if (!najava || !najava.includes('rezultat')) {
      zapis(`${stranica.id} @ ${sirina.naziv}: aria-live nije najavio broj rezultata`);
    }
    await page.keyboard.press('Escape');
    if (await sloj.isVisible()) {
      zapis(`${stranica.id} @ ${sirina.naziv}: Escape nije zatvorio overlay pretrage`);
    }

    await polje.click();
    await sloj.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    await unos.evaluate((el) => {
      el.value = 'mag';
      el.dispatchEvent(new Event('input', { bubbles: true }));
    });
    if (sirina.width < 1024) {
      await page.locator('[data-pretraga-ocisti]').click();
      await page.waitForTimeout(450);
      const tipkanjeNakonPrekida = await page.locator('[data-pretraga-tipkanje]').evaluate((el) => !el.hidden);
      if (tipkanjeNakonPrekida) {
        zapis(`${stranica.id} @ ${sirina.naziv}: prekid unosa nije zaustavio zakašnjele prijedloge`);
      }
    } else {
      await page.keyboard.press('Escape');
      await page.waitForTimeout(450);
      if (await sloj.isVisible()) {
        zapis(`${stranica.id} @ ${sirina.naziv}: zakašnjeli prijedlozi ponovno su otvorili pretragu`);
      }
    }
    if (await sloj.isVisible()) {
      await page.keyboard.press('Escape');
    }

    await page.goto(baza + '/', { waitUntil: 'domcontentloaded' });
    await page.evaluate(() => {
      window.localStorage.setItem('farmaceut_nedavne_pretrage', JSON.stringify(['magnezij', 'cink']));
    });
    await polje.click();
    await sloj.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    const nedavna = page.locator('[data-pretraga-nedavne]:not([hidden]) [data-pretraga-nedavne-popis] li');
    if ((await nedavna.count()) < 1) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nedavne pretrage nisu prikazane`);
    }
    const izbrisiSve = page.locator('[data-pretraga-izbrisi-sve]');
    if (await izbrisiSve.isVisible()) {
      await izbrisiSve.click();
      const skrivene = await page.locator('[data-pretraga-nedavne]').evaluate((el) => el.hidden);
      if (!skrivene) {
        zapis(`${stranica.id} @ ${sirina.naziv}: Izbriši sve nije sakrio nedavne pretrage`);
      }
    } else {
      zapis(`${stranica.id} @ ${sirina.naziv}: gumb Izbriši sve nije vidljiv`);
    }
    await page.keyboard.press('Escape');

    if (sirina.width >= 1024) {
      await polje.click();
      await unos.fill('mag');
      await page.locator('[data-pretraga-proizvodi] .kartica-proizvoda').first().waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
      const sirineKartica = await page.evaluate(() => {
        const popis = document.querySelector('[data-pretraga-proizvodi]');
        const stavka = popis && popis.querySelector('.pretraga-prijedlozi__stavka');
        if (!popis || !stavka) {
          return null;
        }
        return {
          popis: popis.getBoundingClientRect().width,
          stavka: stavka.getBoundingClientRect().width,
        };
      });
      if (!sirineKartica || Math.abs(sirineKartica.stavka - (sirineKartica.popis - 32) / 3) > 2) {
        zapis(`${stranica.id} @ ${sirina.naziv}: desktop kartica prijedloga ne zauzima trećinu reda`);
      }

      const dodaj = page.locator('[data-pretraga-proizvodi] [data-kartica-dodaj]').first();
      if ((await dodaj.count()) > 0) {
        await dodaj.click();
        const dodano = page.locator('[data-dodano]');
        await dodano.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
        if (await dodano.isVisible()) {
          await dodano.locator('[data-dodano-zatvori]').first().click();
          await dodano.waitFor({ state: 'hidden', timeout: 5000 }).catch(() => {});
          if (!(await sloj.isVisible())) {
            zapis(`${stranica.id} @ ${sirina.naziv}: zatvaranje potvrde košarice zatvorilo je pretragu`);
          }
          await dodaj.click();
          await dodano.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
          if (!(await sloj.isVisible())) {
            zapis(`${stranica.id} @ ${sirina.naziv}: klik na potvrdu košarice zatvorio je pretragu`);
          }
          await page.keyboard.press('Escape');
          const dodanoZatvoreno = await dodano.evaluate((el) => el.hidden);
          if (!dodanoZatvoreno) {
            zapis(`${stranica.id} @ ${sirina.naziv}: Escape nije zatvorio potvrdu košarice`);
          }
          if (!(await sloj.isVisible())) {
            zapis(`${stranica.id} @ ${sirina.naziv}: Escape je zatvorio pretragu dok je potvrda košarice bila otvorena`);
          }
        }
      }
      await page.keyboard.press('Escape');
    }
  }

  if (stranica.id && stranica.id.startsWith('proizvod-')) {
    const galerija = page.locator('[data-pdp-galerija]');
    if ((await galerija.count()) < 1) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema galerije proizvoda`);
    }
    const naslov = page.locator('h1.pdp-pregled__naslov');
    if ((await naslov.count()) < 1) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema h1 naslova proizvoda`);
    }
  }

  if (stranica.zaliha) {
    const obrazac = page.locator('[data-zaliha-obrazac]');
    if ((await obrazac.count()) < 1 || !(await obrazac.first().isVisible())) {
      zapis(`${stranica.id} @ ${sirina.naziv}: nema obrasca za obavijest o zalihi`);
    }
    const gumb = page.locator('[data-zaliha-obrazac] button[type="submit"]');
    if ((await gumb.count()) < 1 || (await gumb.first().innerText()).trim() !== 'Obavijesti me') {
      zapis(`${stranica.id} @ ${sirina.naziv}: gumb obavijesti nije Obavijesti me`);
    }
    const privola = page.locator('[data-zaliha-obrazac] input[name="privola"]');
    if ((await privola.count()) < 1 || (await privola.first().isChecked())) {
      zapis(`${stranica.id} @ ${sirina.naziv}: privola mora početno biti neoznačena`);
    }
  }

  const mapa = path.join(izlaz, stranica.id);
  await mkdir(mapa, { recursive: true });
  const snimka = path.join(mapa, `${sirina.naziv}.png`);
  await page.screenshot({ path: snimka, fullPage: true });

  try {
    const axe = await new AxeBuilder({ page }).analyze();
    const vazne = axe.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
    if (vazne.length) {
      izvjestaj.axe.push({
        stranica: stranica.id,
        sirina: sirina.naziv,
        stavke: vazne.map((v) => ({ id: v.id, impact: v.impact, opis: v.help, broj: v.nodes.length })),
      });
    }
  } catch (err) {
    izvjestaj.axe.push({
      stranica: stranica.id,
      sirina: sirina.naziv,
      stavke: [{ id: 'axe-nije-uspio', impact: 'report', opis: String(err), broj: 1 }],
    });
  }

  const mali = await page.evaluate(() => {
    const kandidati = [...document.querySelectorAll('a, button, input, select, textarea, [role="button"]')];
    return kandidati.flatMap((el) => {
      const stil = getComputedStyle(el);
      if (stil.display === 'none' || stil.visibility === 'hidden' || el.closest('[hidden]')) {
        return [];
      }
      const r = el.getBoundingClientRect();
      if (r.width === 0 || r.height === 0) {
        return [];
      }
      if (r.width >= 44 && r.height >= 44) {
        return [];
      }
      const oznaka = (el.innerText || el.getAttribute('aria-label') || el.getAttribute('name') || el.tagName).trim().slice(0, 80);
      return [{ oznaka, width: Math.round(r.width), height: Math.round(r.height) }];
    });
  });
  if (mali.length) {
    izvjestaj.dodir.push({ stranica: stranica.id, sirina: sirina.naziv, elementi: mali });
  }
}

await mkdir(izlaz, { recursive: true });

const preglednik = await chromium.launch({ headless: true });
try {
  for (const sirina of sirine) {
    for (const stranica of stranice) {
      let kontekst = await preglednik.newContext({
        viewport: { width: sirina.width, height: sirina.height },
        deviceScaleFactor: 1,
      });
      let page = await kontekst.newPage();
      let konzola = [];
      const slusaj = (cilj, popis) => {
        cilj.on('pageerror', (err) => popis.push(String(err)));
        cilj.on('console', (msg) => {
          if (msg.type() === 'error') {
            popis.push(msg.text());
          }
        });
      };
      slusaj(page, konzola);
      const prije = greske.length;
      try {
        for (let pokusaj = 1; pokusaj <= 3; pokusaj += 1) {
          osigurajPosluzitelj();
          if (pokusaj > 1) {
            await kontekst.close();
            kontekst = await preglednik.newContext({
              viewport: { width: sirina.width, height: sirina.height },
              deviceScaleFactor: 1,
            });
            page = await kontekst.newPage();
            konzola = [];
            slusaj(page, konzola);
            await cekajPosluzitelj();
          }
          greske.length = prije;
          try {
            await provjeriStranicu(page, stranica, sirina, konzola);
          } catch (err) {
            const tekst = String(err);
            if (pokusaj < 3 && /ERR_CONNECTION_REFUSED|ERR_EMPTY_RESPONSE|ERR_CONNECTION_RESET/.test(tekst)) {
              continue;
            }
            zapis(`${stranica.id} @ ${sirina.naziv}: ${err}`);
            break;
          }
          if (greske.length === prije) {
            console.log(`OK ${stranica.id} @ ${sirina.naziv}`);
            break;
          }
          if (pokusaj < 3 && samoPrekidVeze(konzola)) {
            continue;
          }
          break;
        }
      } catch (err) {
        zapis(`${stranica.id} @ ${sirina.naziv}: ${err}`);
      }
      await kontekst.close();
    }
  }

  for (const stranica of stranice) {
    const kontekst = await preglednik.newContext({
      viewport: { width: snimkaFigma.width, height: snimkaFigma.height },
      deviceScaleFactor: 1,
    });
    const page = await kontekst.newPage();
    try {
      osigurajPosluzitelj();
      if (stranica.kosarica) {
        await dodajUKosaricu(page);
      }
      if (stranica.zelja) {
        await dodajUZelje(page);
      }
      if (stranica.prijava) {
        await prijaviSe(page);
      }
      await otvori(page, stranica.narudzba ? await urlNarudzbe(page) : urlStranice(stranica));
      const mapa = path.join(izlaz, stranica.id);
      await mkdir(mapa, { recursive: true });
      await page.screenshot({ path: path.join(mapa, `${snimkaFigma.naziv}.png`), fullPage: true });
      console.log(`SNIMKA ${stranica.id} @ ${snimkaFigma.naziv}`);
    } catch (err) {
      zapis(`${stranica.id} @ ${snimkaFigma.naziv}: snimka nije uspjela: ${err}`);
    }
    await kontekst.close();
  }
} finally {
  await preglednik.close();
}

await writeFile(path.join(izlaz, 'izvjestaj.json'), JSON.stringify({ greske, ...izvjestaj }, null, 2));

const axeBroj = izvjestaj.axe.reduce((n, s) => n + s.stavke.length, 0);
const dodirBroj = izvjestaj.dodir.reduce((n, s) => n + s.elementi.length, 0);
console.log(`Izvještaj samo za čitanje: axe ozbiljno/kritično ${axeBroj}, mali dodirni ciljevi ${dodirBroj}.`);
console.log(`Snimke i izvještaj: ${izlaz}`);

if (greske.length) {
  console.error(`Pregled nije prošao: ${greske.length} grešaka.`);
  process.exit(1);
}

console.log('Pregled stranica je prošao.');
