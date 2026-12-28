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

function naPlatno(png, sirina, visina) {
  const cilj = new PNG({ width: sirina, height: visina });
  // Područje koje postoji samo na jednoj slici mora ući u razliku.
  for (let i = 0; i < cilj.data.length; i += 4) {
    cilj.data[i] = 255;
    cilj.data[i + 1] = 0;
    cilj.data[i + 2] = 255;
    cilj.data[i + 3] = 255;
  }
  const sirinaKopije = Math.min(png.width, sirina);
  const visinaKopije = Math.min(png.height, visina);
  PNG.bitblt(png, cilj, 0, 0, sirinaKopije, visinaKopije, 0, 0);
  return cilj;
}

function uskladi(a, b) {
  const sirina = Math.max(a.width, b.width);
  const visina = Math.max(a.height, b.height);
  return [naPlatno(a, sirina, visina), naPlatno(b, sirina, visina)];
}

const preglednik = await chromium.launch();
const izvjestaj = { blokira: strogo, ekrani: [] };
let palo = false;

for (const ekran of ekrani) {
  for (const sirina of sirine) {
    const stranica = await preglednik.newPage({
      viewport: { width: sirina.sirina, height: sirina.visina },
    });
    const odgovor = await stranica.goto(baza + ekran.putanja, { waitUntil: 'networkidle' });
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
    const [a, b] = uskladi(snimka, referenca);
    const razlika = new PNG({ width: a.width, height: a.height });
    const razliciti = pixelmatch(a.data, b.data, razlika.data, a.width, a.height, {
      threshold: pragPiksela,
    });
    const udio = razliciti / (a.width * a.height);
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
