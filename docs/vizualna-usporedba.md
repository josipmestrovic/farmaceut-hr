# Vizualna usporedba

Uspoređuje razvojnu stranicu s referentnim snimkama iz Figme. Za svaki od tri ekrana radi snimku na 375 px i 1280 px, zapisuje computed stilove i računa pixelmatch razliku.

Ekrani: početna, kategorija, proizvod.

Desktop Figma frame je 1440 px. Usporedba na 1280 px reže referencu na sredinu, bez margina od 80 px.

## Pokretanje

Razvojna stranica mora raditi.

```bash
bash alati/pokreni-vizualnu-usporedbu.sh
```

Izvještaj i snimke idu u `/opt/cursor/artifacts/vizualna-usporedba/`, ili u `FARMACEUT_VIZUAL_DIR`.

## Zašto zasad ne blokira

Dizajn iz Figme još nije u temi. Trenutna stranica se zato razlikuje od reference. CI ipak pokreće usporedbu i sprema izvještaj.

U `alati/vizualna-usporedba/konfiguracija.mjs` stoji `blokira = false`. U `.github/workflows/pregled-stranica.yml` korak ima `continue-on-error: true`.

## Kako uključiti blokiranje

Kad Josip krene s dizajnom i stranica treba odgovarati Figmi:

1. U `konfiguracija.mjs` postavi `blokira = true`.
2. U workflowu makni `continue-on-error: true` s koraka vizualne usporedbe.
3. Pokreni `bash alati/pokreni-vizualnu-usporedbu.sh --strogo` i popravi razlike iznad praga.

Prag je u istoj konfiguraciji: `najveciUdioRazlike`.
