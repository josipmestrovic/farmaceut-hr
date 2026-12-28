/**
 * Snima početnu stranicu razvojnog weba na 375 px i 1440 px.
 * Upotreba: bash alati/snimi-pocetnu.sh
 */
import { chromium } from 'playwright';
import { mkdir } from 'node:fs/promises';
import path from 'node:path';

const url = process.env.FARMACEUT_DEV_URL || 'http://127.0.0.1:8080/';
const outDir = process.env.FARMACEUT_SHOT_DIR || '/opt/cursor/artifacts';
const sirine = [
  { sirina: 375, visina: 812, ime: 'pocetna-375.png' },
  { sirina: 1440, visina: 900, ime: 'pocetna-1440.png' },
];

await mkdir(outDir, { recursive: true });

const preglednik = await chromium.launch({ headless: true });
try {
  for (const kadar of sirine) {
    const stranica = await preglednik.newPage({
      viewport: { width: kadar.sirina, height: kadar.visina },
      deviceScaleFactor: 1,
    });
    const odgovor = await stranica.goto(url, { waitUntil: 'networkidle', timeout: 30000 });
    if (!odgovor || !odgovor.ok()) {
      throw new Error(`Početna nije dostupna: ${url} (${odgovor ? odgovor.status() : 'nema odgovora'})`);
    }
    const cilj = path.join(outDir, kadar.ime);
    await stranica.screenshot({ path: cilj, fullPage: true });
    console.log(`Spremljeno: ${cilj}`);
    await stranica.close();
  }
} finally {
  await preglednik.close();
}
