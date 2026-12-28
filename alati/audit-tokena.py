#!/usr/bin/env python3
"""Usporedi tokene teme s Figma varijablama i uhvati hardkodirane stilove.

CI ne zove Figmu. Izvor je alati/figma-varijable.json, izvezen preko Figma MCP-a.
Dok tokeni.css ne postoji, postojeći CSS ostaje privremeno izuzet, isto kao u Stylelintu.
Kad tokeni.css postoji, svaka vrijednost mora odgovarati Figmi, a iznimka prestaje.
"""

from __future__ import annotations

import json
import re
import sys
from pathlib import Path

KOREN = Path(__file__).resolve().parent.parent
FIGMA_JSON = KOREN / "alati" / "figma-varijable.json"
TOKENI = KOREN / "wp-content" / "themes" / "farmaceut" / "assets" / "css" / "tokeni.css"

# Privremeno, dok korak tokena ne prebaci postojeći CSS. Usklađeno sa stylelint.config.js.
PRIVREMENE_IZNIMKE = {
    KOREN / "wp-content" / "themes" / "farmaceut" / "assets" / "css" / "glavni.css",
    KOREN / "wp-content" / "themes" / "farmaceut" / "style.css",
    KOREN / "wp-content" / "plugins" / "farmaceut-cjenik" / "assets" / "css" / "cjenik-frontend.css",
}

CSS_DATOTEKE = [
    KOREN / "wp-content" / "themes" / "farmaceut",
    KOREN / "wp-content" / "plugins" / "farmaceut-cjenik",
]

# Samo prava hex boja, ne selektor poput #add-to-cart ni url(#clip).
HEX = re.compile(r"(?<![\w-])#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})(?![\w-])")
FONT = re.compile(
    r'Font\(family:\s*"(?P<family>[^"]+)",\s*style:\s*(?P<style>[^,]+),\s*'
    r"size:\s*(?P<size>[\d.]+),\s*weight:\s*(?P<weight>\d+),\s*"
    r"lineHeight:\s*(?P<line>[\d.]+),\s*letterSpacing:\s*(?P<spacing>[-\d.]+)\)"
)
FUNKCIJA_BOJE = re.compile(r"\b(?:rgb|rgba|hsl|hsla)\s*\(", re.I)
SVOJSTVO = re.compile(
    r"(?P<ime>color|background(?:-color)?|border(?:-(?:top|right|bottom|left))?(?:-color)?|"
    r"fill|stroke|font-size|border-radius|gap|row-gap|column-gap|"
    r"margin(?:-(?:top|right|bottom|left))?|padding(?:-(?:top|right|bottom|left))?)"
    r"\s*:\s*(?P<vrijednost>[^;}{]+)",
    re.I | re.S,
)
DEKLARACIJA = re.compile(r"(?P<ime>[a-z-]+)\s*:\s*(?P<vrijednost>[^;{}]+)", re.I | re.S)
DOZVOLJENO = re.compile(
    r"^(?:0|auto|inherit|initial|unset|currentColor|transparent|none|"
    r"var\([^)]+\)|-?\d+(?:\.\d+)?%)$",
    re.I,
)


def ucitaj_figmu() -> dict[str, str]:
    podaci = json.loads(FIGMA_JSON.read_text(encoding="utf-8"))
    varijable = podaci.get("varijable")
    if not isinstance(varijable, dict) or not varijable:
        raise SystemExit("alati/figma-varijable.json nema varijable.")
    return {str(k): str(v) for k, v in varijable.items()}


def css_ime(figma_naziv: str) -> str:
    """Pretvori naziv Figma varijable u CSS custom property."""
    naziv = figma_naziv.replace("  - default", "").strip()
    naziv = naziv.replace("/", "-").replace(" ", "-")
    naziv = re.sub(r"-+", "-", naziv).strip("-").lower()
    if figma_naziv.startswith("Scale/"):
        return "--razmak-" + naziv.removeprefix("scale-")
    if figma_naziv.startswith("Border Radius/"):
        return "--radius-" + naziv.removeprefix("border-radius-")
    if figma_naziv.startswith("Font Colors/"):
        return "--boja-tekst-" + naziv.removeprefix("font-colors-")
    if figma_naziv.startswith(("Mobile/", "Desktop/")):
        return "--tekst-" + naziv
    return "--boja-" + naziv


def ocekivana_vrijednost(figma_vrijednost: str) -> str | None:
    if figma_vrijednost.startswith("#"):
        return figma_vrijednost.lower()
    if re.fullmatch(r"-?\d+(?:\.\d+)?", figma_vrijednost):
        broj = figma_vrijednost
        if broj.endswith(".0"):
            broj = broj[:-2]
        return "0" if broj == "0" else f"{broj}px"
    return None


def font_dijelovi(figma_vrijednost: str) -> dict[str, str] | None:
    pogodak = FONT.fullmatch(figma_vrijednost.strip())
    if not pogodak:
        return None
    return {
        "family": pogodak.group("family"),
        "weight": pogodak.group("weight"),
        "size": ocekivana_vrijednost(pogodak.group("size")) or pogodak.group("size"),
        "line-height": normaliziraj_broj(pogodak.group("line")),
        "letter-spacing": normaliziraj_broj(pogodak.group("spacing")),
    }


def normaliziraj_broj(vrijednost: str) -> str | None:
    try:
        broj = float(vrijednost)
    except ValueError:
        return None
    if broj == 0:
        return "0"
    return f"{broj:.4f}".rstrip("0").rstrip(".")


def font_vrijednost_odgovara(nastavak: str, dobiveno: str, ocekivano: str) -> bool:
    """Usporedi font token s Figmom. Kriva jedinica ili nebrojčana vrijednost nije jednaka."""
    dobiveno = dobiveno.strip().strip("\"'")
    if nastavak == "family":
        return dobiveno.lower() == ocekivano.lower()
    if nastavak == "size":
        return bool(re.fullmatch(r"-?\d+(?:\.\d+)?px", dobiveno, re.I)) and normaliziraj(dobiveno) == normaliziraj(ocekivano)
    if nastavak == "weight":
        tezina = {"normal": "400", "bold": "700"}.get(dobiveno.lower(), dobiveno)
        return tezina == ocekivano and re.fullmatch(r"\d+", tezina) is not None
    if nastavak == "line-height":
        if re.fullmatch(r"\d+(?:\.\d+)?", dobiveno):
            return normaliziraj_broj(dobiveno) == ocekivano
        postotak = re.fullmatch(r"(\d+(?:\.\d+)?)%", dobiveno)
        if postotak and ocekivano.replace(".", "", 1).isdigit():
            return normaliziraj_broj(str(float(postotak.group(1)) / 100)) == ocekivano
        return False
    if nastavak == "letter-spacing":
        if ocekivano == "0" and dobiveno.lower() in {"0", "0px", "0em", "0rem", "normal"}:
            return True
        if re.fullmatch(r"-?\d+(?:\.\d+)?(?:px)?", dobiveno, re.I):
            return normaliziraj_broj(re.sub(r"px$", "", dobiveno, flags=re.I)) == ocekivano
        return False
    return False


def procitaj_tokene(putanja: Path) -> dict[str, str]:
    tekst = putanja.read_text(encoding="utf-8")
    tokeni: dict[str, str] = {}
    for ime, vrijednost in re.findall(r"(--[a-z0-9-]+)\s*:\s*([^;]+);", tekst, re.I):
        tokeni[ime.lower()] = vrijednost.strip()
    return tokeni


def normaliziraj(vrijednost: str) -> str:
    vrijednost = vrijednost.strip().lower()
    if vrijednost.endswith("px"):
        broj = vrijednost[:-2]
        if broj.endswith(".0"):
            broj = broj[:-2]
        return "0" if broj == "0" else f"{broj}px"
    return vrijednost


def css_datoteke() -> list[Path]:
    datoteke: list[Path] = []
    for mapa in CSS_DATOTEKE:
        if mapa.is_dir():
            datoteke.extend(sorted(mapa.rglob("*.css")))
    return datoteke


def bez_ugnijezdenih_blokova(tijelo: str) -> str:
    """Makni ugniježđena pravila i njihove selektore, a zadrži deklaracije roditelja."""
    znakovi = list(tijelo)
    indeks = 0
    while indeks < len(znakovi):
        if znakovi[indeks] != "{":
            indeks += 1
            continue
        # Selektor ugniježđenog pravila nije deklaracija, iako sadrži dvotočku.
        natrag = indeks - 1
        while natrag >= 0 and znakovi[natrag] not in ";{}":
            if znakovi[natrag] != "\n":
                znakovi[natrag] = " "
            natrag -= 1
        dubina = 1
        znakovi[indeks] = " "
        indeks += 1
        while indeks < len(znakovi) and dubina:
            if znakovi[indeks] == "{":
                dubina += 1
            elif znakovi[indeks] == "}":
                dubina -= 1
            if znakovi[indeks] != "\n":
                znakovi[indeks] = " "
            indeks += 1
    return "".join(znakovi)


def tijela_pravila(tekst: str) -> list[tuple[int, str]]:
    """Vrati tijela pravila bez selektora. Ugniježđeni blok se čita zasebno."""
    tijela: list[tuple[int, str]] = []
    stack: list[int] = []
    for indeks, znak in enumerate(tekst):
        if znak == "{":
            stack.append(indeks + 1)
        elif znak == "}" and stack:
            pocetak = stack.pop()
            tijela.append((pocetak, bez_ugnijezdenih_blokova(tekst[pocetak:indeks])))
    return tijela


def hardkodirano(putanja: Path) -> list[str]:
    greske: list[str] = []
    tekst = putanja.read_text(encoding="utf-8")
    # Makni komentare da primjer u komentaru ne ruši audit.
    tekst = re.sub(r"/\*.*?\*/", "", tekst, flags=re.S)
    for pocetak, tijelo in tijela_pravila(tekst):
        for pogodak in DEKLARACIJA.finditer(tijelo):
            vrijednost = pogodak.group("vrijednost")
            bez_url = re.sub(r"url\([^)]*\)", "", vrijednost)
            if HEX.search(bez_url) or FUNKCIJA_BOJE.search(bez_url):
                broj = tekst.count("\n", 0, pocetak + pogodak.start()) + 1
                greske.append(
                    f"{putanja.relative_to(KOREN)}:{broj}: hardkodirana boja: {pogodak.group(0).strip()}"
                )
        for pogodak in SVOJSTVO.finditer(tijelo):
            vrijednost = " ".join(pogodak.group("vrijednost").split())
            dijelovi = [dio for dio in re.split(r"\s+", vrijednost) if dio]
            if dijelovi and all(DOZVOLJENO.match(dio) for dio in dijelovi):
                continue
            if "var(" in vrijednost and not HEX.search(vrijednost) and not re.search(r"\d+px", vrijednost):
                continue
            if re.search(r"\d+px|\d+rem|\d+em", vrijednost) or HEX.search(vrijednost):
                broj = tekst.count("\n", 0, pocetak + pogodak.start()) + 1
                greske.append(
                    f"{putanja.relative_to(KOREN)}:{broj}: {pogodak.group('ime')} nije token: {vrijednost}"
                )
    return greske


def main() -> int:
    figma = ucitaj_figmu()
    greske: list[str] = []
    tokeni_postoje = TOKENI.is_file()

    if tokeni_postoje:
        tokeni = procitaj_tokene(TOKENI)
        for naziv, vrijednost in figma.items():
            dijelovi = font_dijelovi(vrijednost)
            if dijelovi:
                osnova = css_ime(naziv)
                for nastavak, ocekivano in dijelovi.items():
                    ime = f"{osnova}-{nastavak}"
                    if ime not in tokeni:
                        greske.append(f"Nedostaje token {ime} za Figma varijablu {naziv}.")
                        continue
                    if not font_vrijednost_odgovara(nastavak, tokeni[ime], ocekivano):
                        greske.append(f"{ime} je {tokeni[ime]}, a Figma {naziv} je {ocekivano}.")
                continue
            ocekivano = ocekivana_vrijednost(vrijednost)
            if ocekivano is None:
                continue
            ime = css_ime(naziv)
            if ime not in tokeni:
                greske.append(f"Nedostaje token {ime} za Figma varijablu {naziv}.")
                continue
            if normaliziraj(tokeni[ime]) != normaliziraj(ocekivano):
                greske.append(
                    f"{ime} je {tokeni[ime]}, a Figma {naziv} je {ocekivano}."
                )
    else:
        print("tokeni.css još ne postoji. Usporedba vrijednosti čeka korak tokena.")

    for putanja in css_datoteke():
        if putanja == TOKENI:
            continue
        if not tokeni_postoje and putanja in PRIVREMENE_IZNIMKE:
            continue
        greske.extend(hardkodirano(putanja))

    if greske:
        print("Audit tokena nije prošao:")
        for greska in greske:
            print(f"- {greska}")
        return 1

    print(f"Audit tokena je prošao. Figma varijabli: {len(figma)}.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
