/**
 * Usporedi snimke razvojne stranice s Figma referencama.
 * Zapisuje computed stilove i pixelmatch razliku.
 */
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import pixelmatch from 'pixelmatch';
import { PNG } from 'pngjs';
import { chromium } from 'playwright';
import {
  blokira,
  ekrani,
  najveciUdioRazlike,
  pragPiksela,
  sirine,
  stilovi,
} from './konfiguracija.mjs';

const mapa = path.dirname(fileURLToPath(import.meta.url));
const izlaz = process.env.FARMACEUT_VIZUAL_DIR || path.join(mapa, 'izlaz');
const baza = process.env.FARMACEUT_DEV_URL || 'http://127.0.0.1:8080';
const strogo = process.argv.includes('--strogo') || blokira;

fs.mkdirSync(izlaz, { recursive: true });

function uPng(webp) {
  const cilj = path.join(os.tmpdir(), `farmaceut-${path.basename(webp)}.png`);
  const rez = spawnSync('ffmpeg', ['-y', '-i', webp, cilj], { encoding: 'utf8' });
  if (rez.status !== 0) {
    throw new Error(`ffmpeg nije pretvorio ${webp}: ${rez.stderr}`);
  }
  return PNG.sync.read(fs.readFileSync(cilj));
}

function izrezi(png, x, sirina) {
  if (x === 0 && png.width === sirina) {
    return png;
  }
  const cilj = new PNG({ width: sirina, height: png.height });
  PNG.bitblt(png, cilj, x, 0, sirina, png.height, 0, 0);
  return cilj;
}

function izreziPodrucje(png, sirina, visina) {
  if (png.width === sirina && png.height === visina) {
    return png;
  }
  const cilj = new PNG({ width: sirina, height: visina });
  PNG.bitblt(png, cilj, 0, 0, sirina, visina, 0, 0);
  return cilj;
}

function usporediSlike(snimka, referenca) {
  const sirina = Math.max(snimka.width, referenca.width);
  const visina = Math.max(snimka.height, referenca.height);
  const preklopSirina = Math.min(snimka.width, referenca.width);
  const preklopVisina = Math.min(snimka.height, referenca.height);
  const a = izreziPodrucje(snimka, preklopSirina, preklopVisina);
  const b = izreziPodrucje(referenca, preklopSirina, preklopVisina);
  const razlikaPreklopa = new PNG({ width: preklopSirina, height: preklopVisina });
  const razlicitiPreklop = pixelmatch(a.data, b.data, razlikaPreklopa.data, preklopSirina, preklopVisina, {
    threshold: pragPiksela,
  });
  const ukupno = sirina * visina;
  // Pikseli koji postoje samo na jednoj slici uvijek su razlika, bez obzira na boju.
  const neupareno = ukupno - preklopSirina * preklopVisina;
  const razlika = new PNG({ width: sirina, height: visina });
  PNG.bitblt(razlikaPreklopa, razlika, 0, 0, preklopSirina, preklopVisina, 0, 0);
  for (let y = 0; y < visina; y += 1) {
    for (let x = 0; x < sirina; x += 1) {
      if (x < preklopSirina && y < preklopVisina) {
        continue;
      }
      const i = (y * sirina + x) * 4;
      razlika.data[i] = 255;
      razlika.data[i + 1] = 0;
      razlika.data[i + 2] = 0;
      razlika.data[i + 3] = 255;
    }
  }
  return { razliciti: razlicitiPreklop + neupareno, ukupno, razlika };
}

async function otvori(stranica, url) {
  let zadnja;
  for (let pokusaj = 1; pokusaj <= 5; pokusaj += 1) {
    try {
      return await stranica.goto(url, { waitUntil: 'networkidle' });
    } catch (err) {
      zadnja = err;
      const tekst = String(err);
      if (!/ERR_CONNECTION_REFUSED|ERR_EMPTY_RESPONSE|ERR_CONNECTION_RESET/.test(tekst) || pokusaj === 5) {
        throw err;
      }
      await new Promise((resolve) => {
        setTimeout(resolve, 500);
      });
    }
  }
  throw zadnja;
}

const preglednik = await chromium.launch();
const izvjestaj = { blokira: strogo, ekrani: [] };
let palo = false;

for (const ekran of ekrani) {
  for (const sirina of sirine) {
    const stranica = await preglednik.newPage({
      viewport: { width: sirina.sirina, height: sirina.visina },
    });
    const odgovor = await otvori(stranica, baza + ekran.putanja);
    const snimkaPut = path.join(izlaz, `${ekran.id}-${sirina.sirina}.png`);
    await stranica.screenshot({ path: snimkaPut, fullPage: true });

    const izracunato = await stranica.evaluate((popis) => {
      return popis.map((stavka) => {
        const el = document.querySelector(stavka.selektor);
        if (!el) {
          return { selektor: stavka.selektor, nedostaje: true };
        }
        const stil = getComputedStyle(el);
        const vrijednosti = {};
        for (const svojstvo of stavka.svojstva) {
          vrijednosti[svojstvo] = stil.getPropertyValue(svojstvo);
        }
        return { selektor: stavka.selektor, vrijednosti };
      });
    }, stilovi);

    const referencaPut = path.join(mapa, 'reference', ekran.reference[sirina.referenca]);
    const referenca = izrezi(uPng(referencaPut), sirina.rezOd, sirina.rezSirina);
    const snimka = PNG.sync.read(fs.readFileSync(snimkaPut));
    const { razliciti, ukupno, razlika } = usporediSlike(snimka, referenca);
    const udio = razliciti / ukupno;
    const razlikaPut = path.join(izlaz, `${ekran.id}-${sirina.sirina}-razlika.png`);
    fs.writeFileSync(razlikaPut, PNG.sync.write(razlika));

    const stavka = {
      ekran: ekran.id,
      sirina: sirina.sirina,
      status: odgovor ? odgovor.status() : 0,
      udioRazlike: Number(udio.toFixed(4)),
      prag: najveciUdioRazlike,
      prolazi: udio <= najveciUdioRazlike,
      stilovi: izracunato,
      snimka: snimkaPut,
      razlika: razlikaPut,
    };
    if (!stavka.prolazi) {
      palo = true;
    }
    izvjestaj.ekrani.push(stavka);
    await stranica.close();
  }
}

await preglednik.close();
fs.writeFileSync(path.join(izlaz, 'izvjestaj.json'), JSON.stringify(izvjestaj, null, 2));

for (const stavka of izvjestaj.ekrani) {
  const oznaka = stavka.prolazi ? 'OK' : 'RAZLIKA';
  console.log(`${oznaka} ${stavka.ekran} ${stavka.sirina}px udio=${stavka.udioRazlike}`);
}

if (palo && strogo) {
  console.error('Vizualna usporedba nije prošla.');
  process.exit(1);
}

if (palo) {
  console.log('Vizualna usporedba ima razlike, ali zasad ne blokira. Vidi docs/razvojno-okruzenje.md.');
}
