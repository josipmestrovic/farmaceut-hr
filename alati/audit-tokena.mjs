/**
 * Usporedi tokene teme s Figma varijablama i uhvati hardkodirane stilove.
 * CSS čita PostCSS, a vrijednosti postcss-value-parser. CI ne zove Figmu.
 * Izvor je alati/figma-varijable.json, izvezen preko Figma MCP-a.
 * Dok tokeni.css ne postoji, postojeći CSS ostaje privremeno izuzet, isto kao u Stylelintu.
 * Kad tokeni.css postoji, svaka vrijednost mora odgovarati Figmi, a iznimka prestaje.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import postcss from 'postcss';
import valueParser from 'postcss-value-parser';

const korijen = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const figmaJson = path.join(korijen, 'alati', 'figma-varijable.json');
const tokeniPut = path.join(korijen, 'wp-content', 'themes', 'farmaceut', 'assets', 'css', 'tokeni.css');

const privremeneIznimke = new Set([
  path.join(korijen, 'wp-content', 'themes', 'farmaceut', 'assets', 'css', 'glavni.css'),
  path.join(korijen, 'wp-content', 'themes', 'farmaceut', 'style.css'),
  path.join(korijen, 'wp-content', 'plugins', 'farmaceut-cjenik', 'assets', 'css', 'cjenik-frontend.css'),
]);

const cssMape = [
  path.join(korijen, 'wp-content', 'themes', 'farmaceut'),
  path.join(korijen, 'wp-content', 'plugins', 'farmaceut-cjenik'),
];

const svojstvoMjere = /^(color|background(-color)?|border(-(top|right|bottom|left))?(-color)?|fill|stroke|font-size|border-radius|gap|row-gap|column-gap|margin(-(top|right|bottom|left))?|padding(-(top|right|bottom|left))?)$/i;
const hexBoja = /^#(?:[0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i;
const funkcijaBoje = /^(rgb|rgba|hsl|hsla)$/i;
const sirovaMjera = /^-?(?:\d+|\d*\.\d+)(?:px|rem|em)$/i;
const fontUzorak = /^Font\(family:\s*"([^"]+)",\s*style:\s*([^,]+),\s*size:\s*([\d.]+),\s*weight:\s*(\d+),\s*lineHeight:\s*([\d.]+),\s*letterSpacing:\s*([-\d.]+)\)$/;

function ucitajFigmu() {
  const podaci = JSON.parse(fs.readFileSync(figmaJson, 'utf8'));
  if (!podaci.varijable || typeof podaci.varijable !== 'object' || !Object.keys(podaci.varijable).length) {
    throw new Error('alati/figma-varijable.json nema varijable.');
  }
  return podaci.varijable;
}

function cssIme(figmaNaziv) {
  let naziv = figmaNaziv.replace('  - default', '').trim();
  naziv = naziv.replaceAll('/', '-').replaceAll(' ', '-').replace(/-+/g, '-').replace(/^-|-$/g, '').toLowerCase();
  if (figmaNaziv.startsWith('Scale/')) {
    return `--razmak-${naziv.replace(/^scale-/, '')}`;
  }
  if (figmaNaziv.startsWith('Border Radius/')) {
    return `--radius-${naziv.replace(/^border-radius-/, '')}`;
  }
  if (figmaNaziv.startsWith('Font Colors/')) {
    return `--boja-tekst-${naziv.replace(/^font-colors-/, '')}`;
  }
  if (figmaNaziv.startsWith('Mobile/') || figmaNaziv.startsWith('Desktop/')) {
    return `--tekst-${naziv}`;
  }
  return `--boja-${naziv}`;
}

function normalizirajBroj(vrijednost) {
  const broj = Number(vrijednost);
  if (!Number.isFinite(broj)) {
    return null;
  }
  if (broj === 0) {
    return '0';
  }
  return String(Number(broj.toFixed(4)));
}

function ocekivanaVrijednost(figmaVrijednost) {
  if (figmaVrijednost.startsWith('#')) {
    return figmaVrijednost.toLowerCase();
  }
  if (/^-?\d+(?:\.\d+)?$/.test(figmaVrijednost)) {
    const broj = figmaVrijednost.endsWith('.0') ? figmaVrijednost.slice(0, -2) : figmaVrijednost;
    return broj === '0' ? '0' : `${broj}px`;
  }
  return null;
}

function fontDijelovi(figmaVrijednost) {
  const pogodak = fontUzorak.exec(figmaVrijednost.trim());
  if (!pogodak) {
    return null;
  }
  return {
    family: pogodak[1],
    weight: pogodak[4],
    size: ocekivanaVrijednost(pogodak[3]) || pogodak[3],
    'line-height': normalizirajBroj(pogodak[5]),
    'letter-spacing': normalizirajBroj(pogodak[6]),
  };
}

function normaliziraj(vrijednost) {
  const tekst = vrijednost.trim().toLowerCase();
  if (tekst.endsWith('px')) {
    const broj = tekst.slice(0, -2).replace(/\.0$/, '');
    return broj === '0' ? '0' : `${broj}px`;
  }
  return tekst;
}

function fontVrijednostOdgovara(nastavak, dobiveno, ocekivano) {
  const vrijednost = dobiveno.trim().replace(/^["']|["']$/g, '');
  if (nastavak === 'family') {
    return vrijednost.toLowerCase() === ocekivano.toLowerCase();
  }
  if (nastavak === 'size') {
    return /^-?\d+(?:\.\d+)?px$/i.test(vrijednost) && normaliziraj(vrijednost) === normaliziraj(ocekivano);
  }
  if (nastavak === 'weight') {
    const tezina = { normal: '400', bold: '700' }[vrijednost.toLowerCase()] || vrijednost;
    return tezina === ocekivano && /^\d+$/.test(tezina);
  }
  if (nastavak === 'line-height') {
    if (/^\d+(?:\.\d+)?$/.test(vrijednost)) {
      return normalizirajBroj(vrijednost) === ocekivano;
    }
    const postotak = /^(\d+(?:\.\d+)?)%$/.exec(vrijednost);
    if (postotak) {
      return normalizirajBroj(String(Number(postotak[1]) / 100)) === ocekivano;
    }
    return false;
  }
  if (nastavak === 'letter-spacing') {
    if (ocekivano === '0' && ['0', '0px', '0em', '0rem', 'normal'].includes(vrijednost.toLowerCase())) {
      return true;
    }
    if (/^-?\d+(?:\.\d+)?(?:px)?$/i.test(vrijednost)) {
      return normalizirajBroj(vrijednost.replace(/px$/i, '')) === ocekivano;
    }
    return false;
  }
  return false;
}

function cssDatoteke(mapa) {
  if (!fs.existsSync(mapa)) {
    return [];
  }
  const datoteke = [];
  for (const stavka of fs.readdirSync(mapa, { withFileTypes: true })) {
    const putanja = path.join(mapa, stavka.name);
    if (stavka.isDirectory()) {
      datoteke.push(...cssDatoteke(putanja));
    } else if (stavka.name.endsWith('.css')) {
      datoteke.push(putanja);
    }
  }
  return datoteke.sort();
}

function parsiraj(putanja) {
  const tekst = fs.readFileSync(putanja, 'utf8');
  return postcss.parse(tekst, { from: putanja });
}

function hodajVrijednost(vrijednost, posjeti) {
  valueParser(vrijednost).walk((cvor) => {
    if (cvor.type === 'function' && cvor.value.toLowerCase() === 'url') {
      return false;
    }
    posjeti(cvor);
    return undefined;
  });
}

export function hardkodirano(putanja) {
  const greske = [];
  const relativna = path.relative(korijen, putanja);
  let korijenCss;
  try {
    korijenCss = parsiraj(putanja);
  } catch (greska) {
    return [`${relativna}: CSS se ne može parsirati: ${greska.message}`];
  }

  korijenCss.walkDecls((deklaracija) => {
    const red = deklaracija.source?.start?.line || 1;
    let boja = false;
    let mjera = false;
    hodajVrijednost(deklaracija.value, (cvor) => {
      if (cvor.type === 'function' && funkcijaBoje.test(cvor.value)) {
        boja = true;
      }
      if (cvor.type === 'word' && hexBoja.test(cvor.value)) {
        boja = true;
      }
      if (cvor.type === 'word' && sirovaMjera.test(cvor.value)) {
        mjera = true;
      }
    });
    if (boja) {
      greske.push(`${relativna}:${red}: hardkodirana boja: ${deklaracija.prop}: ${deklaracija.value}`);
    }
    if (svojstvoMjere.test(deklaracija.prop) && (mjera || boja)) {
      greske.push(`${relativna}:${red}: ${deklaracija.prop} nije token: ${deklaracija.value}`);
    }
  });
  return greske;
}

function procitajTokene(putanja) {
  const tokeni = {};
  parsiraj(putanja).walkDecls((deklaracija) => {
    if (deklaracija.prop.startsWith('--')) {
      tokeni[deklaracija.prop.toLowerCase()] = deklaracija.value.trim();
    }
  });
  return tokeni;
}

export function audit() {
  const figma = ucitajFigmu();
  const greske = [];
  const tokeniPostoje = fs.existsSync(tokeniPut);

  if (tokeniPostoje) {
    const tokeni = procitajTokene(tokeniPut);
    for (const [naziv, vrijednost] of Object.entries(figma)) {
      const dijelovi = fontDijelovi(String(vrijednost));
      if (dijelovi) {
        const osnova = cssIme(naziv);
        for (const [nastavak, ocekivano] of Object.entries(dijelovi)) {
          const ime = `${osnova}-${nastavak}`;
          if (!(ime in tokeni)) {
            greske.push(`Nedostaje token ${ime} za Figma varijablu ${naziv}.`);
            continue;
          }
          if (!fontVrijednostOdgovara(nastavak, tokeni[ime], ocekivano)) {
            greske.push(`${ime} je ${tokeni[ime]}, a Figma ${naziv} je ${ocekivano}.`);
          }
        }
        continue;
      }
      const ocekivano = ocekivanaVrijednost(String(vrijednost));
      if (ocekivano === null) {
        continue;
      }
      const ime = cssIme(naziv);
      if (!(ime in tokeni)) {
        greske.push(`Nedostaje token ${ime} za Figma varijablu ${naziv}.`);
        continue;
      }
      if (normaliziraj(tokeni[ime]) !== normaliziraj(ocekivano)) {
        greske.push(`${ime} je ${tokeni[ime]}, a Figma ${naziv} je ${ocekivano}.`);
      }
    }
  } else {
    console.log('tokeni.css još ne postoji. Usporedba vrijednosti čeka korak tokena.');
  }

  for (const mapa of cssMape) {
    for (const putanja of cssDatoteke(mapa)) {
      if (putanja === tokeniPut) {
        continue;
      }
      if (!tokeniPostoje && privremeneIznimke.has(putanja)) {
        continue;
      }
      greske.push(...hardkodirano(putanja));
    }
  }

  if (greske.length) {
    console.log('Audit tokena nije prošao:');
    for (const greska of greske) {
      console.log(`- ${greska}`);
    }
    return 1;
  }

  console.log(`Audit tokena je prošao. Figma varijabli: ${Object.keys(figma).length}.`);
  return 0;
}

const pokrenutoIzravno = process.argv[1] && import.meta.url === pathToFileURL(path.resolve(process.argv[1])).href;
if (pokrenutoIzravno) {
  process.exit(audit());
}
