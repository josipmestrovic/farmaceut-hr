/**
 * Lighthouse i axe na lokalnoj razvojnoj stranici.
 * Pragovi su upozorenje. Staging i produkcija se ne diraju.
 */
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import { spawnSync } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

const baza = (process.env.FARMACEUT_DEV_URL || 'http://127.0.0.1:8080').replace(/\/$/, '');
const izlaz = process.env.FARMACEUT_LAUNCH_DIR || '/tmp/farmaceut-launch';
const stranice = [
  { id: 'pocetna', putanja: '/' },
  { id: 'trgovina', putanja: '/shop/' },
  { id: 'proizvod', putanja: '/product/vitamin-c-1000-mg/' },
  { id: 'greska-404', putanja: '/ova-stranica-ne-postoji-farmaceut/' },
];

function lokalnaAdresa(url) {
  try {
    const adresa = new URL(url);
    return adresa.hostname === '127.0.0.1' || adresa.hostname === 'localhost';
  } catch {
    return false;
  }
}

if (!lokalnaAdresa(baza)) {
  console.error(`Odbijeno: Lighthouse i axe rade samo na lokalnoj adresi, ne na ${baza}.`);
  process.exit(1);
}

await mkdir(izlaz, { recursive: true });

const izvjestaj = { axe: [], lighthouse: [], upozorenja: [] };
const preglednik = await chromium.launch({ headless: true });

try {
  for (const stranica of stranice) {
    const kontekst = await preglednik.newContext({ viewport: { width: 1280, height: 800 } });
    const page = await kontekst.newPage();
    const url = `${baza}${stranica.putanja}`;
    await page.goto(url, { waitUntil: 'networkidle', timeout: 30000 });
    const axe = await new AxeBuilder({ page }).analyze();
    const vazne = axe.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
    izvjestaj.axe.push({
      stranica: stranica.id,
      ozbiljne: vazne.map((v) => ({ id: v.id, impact: v.impact, broj: v.nodes.length })),
    });
    if (vazne.length) {
      izvjestaj.upozorenja.push(`${stranica.id}: axe ${vazne.map((v) => v.id).join(', ')}`);
    }
    await kontekst.close();

    if (stranica.id === 'greska-404') {
      continue;
    }

    const lighthouse = spawnSync(
      'npx',
      ['--yes', 'lighthouse', url, '--quiet', '--chrome-flags=--headless --no-sandbox', '--only-categories=performance,accessibility,seo', '--output=json', '--output-path=stdout'],
      { encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 },
    );
    if (lighthouse.status !== 0) {
      izvjestaj.upozorenja.push(`${stranica.id}: Lighthouse nije uspio`);
      izvjestaj.lighthouse.push({ stranica: stranica.id, greska: lighthouse.stderr || lighthouse.stdout });
      continue;
    }
    const podaci = JSON.parse(lighthouse.stdout);
    const ocjene = {
      performance: Math.round((podaci.categories.performance?.score || 0) * 100),
      accessibility: Math.round((podaci.categories.accessibility?.score || 0) * 100),
      seo: Math.round((podaci.categories.seo?.score || 0) * 100),
    };
    izvjestaj.lighthouse.push({ stranica: stranica.id, ocjene });
    if (ocjene.performance < 50 || ocjene.accessibility < 90 || ocjene.seo < 90) {
      izvjestaj.upozorenja.push(`${stranica.id}: Lighthouse ${JSON.stringify(ocjene)}`);
    }
  }
} finally {
  await preglednik.close();
}

await writeFile(path.join(izlaz, 'izvjestaj.json'), JSON.stringify(izvjestaj, null, 2));

if (izvjestaj.upozorenja.length) {
  console.warn('Upozorenja launch provjere:');
  for (const poruka of izvjestaj.upozorenja) {
    console.warn(`- ${poruka}`);
  }
} else {
  console.log('Launch provjera nema upozorenja.');
}

console.log(`Izvještaj: ${path.join(izlaz, 'izvjestaj.json')}`);
