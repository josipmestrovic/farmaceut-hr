#!/usr/bin/env python3
"""Slaže i provjerava navigacijski Figma pregled.

Figma MCP nije dostupan iz ove skripte i u repo se ne stavlja token.
Ulaz je XML koji vrati Figma MCP `get_metadata` (datoteke .xml ili .txt).

  python3 alati/figma-pregled.py izvezi /tmp/figma-mcp
  python3 alati/figma-pregled.py napravi
  python3 alati/figma-pregled.py provjeri

`izvezi` čita MCP ispis i piše `alati/figma-cvorovi.json`.
`napravi` iz tog popisa i bilješki u ovoj skripti piše `docs/figma-pregled.md`.
`provjeri` uspoređuje ID-eve i nazive u dokumentu s popisom čvorova.
"""

from __future__ import annotations

import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
INVENTORY = ROOT / "alati" / "figma-cvorovi.json"
DOC = ROOT / "docs" / "figma-pregled.md"
FILE_KEY = "ltZ6rvmG0z2bUh4gHAb6QG"
BASE = f"https://www.figma.com/design/{FILE_KEY}/Farmaceut---Shop"
NIJE = "nije još implementirano"

NODE_RE = re.compile(
    r"<(?P<tag>[a-z0-9-]+)\s+id=\"(?P<id>[^\"]+)\"\s+name=\"(?P<name>[^\"]*)\"",
    re.IGNORECASE,
)

# Bilješke su ručne. ID i naziv dolaze iz živog MCP popisa.
PAGES = [
    ("0:1", "Glavni dizajn trgovine: ekrani, popupovi, komponente, temelji i anotacije."),
    ("1810:31771", "Otvorena pitanja i handoff bilješke za razvoj."),
    ("1:19848", "Kopija temelja: tipografija, boje i logotip."),
    ("1:54", "Stariji wireframeovi, sitemap i oznake MVP / Faza 2. Nisu izvor istine za izgled."),
    ("1155:13456", "Ideje za kasnije i podjela posla. Nije specifikacija za trenutni kod."),
    ("1149:13449", "Dizajn automatskih e-mailova. Dizajner radi sadržaj; razvoj treba reći koji su obavezni."),
]

FOUNDATIONS = [
    ("571:3017", "Design", "Uzorci mobilne i desktop ljestvice. Koristi se pri izradi tokena teksta."),
    ("571:3416", "Design", "Uzorci paleta vezani na varijable. Koristi se pri izradi tokena boja."),
    ("571:3459", "Design", "Logotip, logotip sa segmentom, favicon i ikona."),
    ("571:3013", "Design", "Osnovni elementi: gumbi, inputi, oznake, razdjelnici."),
    ("571:3014", "Design", "Složenije komponente: kartica proizvoda, košarica, checkout, izbornik."),
    ("571:3015", "Design", "Header, zaglavlje sekcije i dva popupa. Footer nije dijete ove sekcije."),
    ("571:3016", "Design", "Popupovi pretrage, filtera i sortiranja, mobilni izbornici i desktop mega menu."),
    ("1627:33658", "Branding / Design System", "Kopija tipografije sa stranice Design."),
    ("1627:33691", "Branding / Design System", "Kopija boja sa stranice Design."),
    ("1627:33778", "Branding / Design System", "Kopija logotipa sa stranice Design."),
    ("570:2987", "Design", "Natpis Foundations iznad temelja na stranici Design."),
    ("570:2989", "Design", "Natpis Components iznad biblioteke komponenti."),
]

SCREENS = [
    ("Početna", "10:487", "1028:14246", "Naslovnica trgovine: hero, redovi proizvoda, kategorije, brendovi, blog i forum."),
    ("Kategorija", "236:4053", "1332:14904", "Popis proizvoda u kategoriji, s filterima i sortiranjem."),
    ("Rezultati pretrage", "928:11507", "1352:24955", "Rezultati pretrage proizvoda."),
    ("Pojedini brend", "1678:61839", "1678:61879", "Stranica jednog brenda."),
    ("Brendovi", "659:5380", "1364:30068", "Abecedni popis brendova."),
    ("Najprodavanije", "646:4001", "1352:27638", "Popis najprodavanijih proizvoda."),
    ("Proizvodi na akciji", "2188:48992", "2188:49037", "Popis proizvoda na popustu."),
    ("Proizvod", "146:8809", "1289:14461", "Stranica pojedinog proizvoda."),
    ("Lista želja", "669:6265", "1380:15516", "Spremljeni proizvodi. Lista želja je MVP."),
    ("Košarica", "691:8492", "1380:15908", "Košarica prije blagajne."),
    ("Blagajna", "715:6416", "1392:17122", "Naplata. Nema standardnog footera."),
    ("Potvrda — uspjeh", "1908:76634", "1958:33958", "Narudžba je uspjela."),
    ("Potvrda — neuspjeh", "2064:59322", "2064:59359", "Plaćanje nije uspjelo. Mobilni naziv ima razmak na početku."),
    ("Potvrda — bankovna uplata", "2349:41533", "2349:41568", "Potvrda s podacima za uplatu."),
    ("Prijava i registracija", "797:9079", "1399:18893", "Prijava, registracija i društvene prijave."),
    ("Račun — pregled", "797:10140", "1399:19665", "Početna stranica korisničkog računa."),
    ("Račun — narudžbe", "797:10756", "1409:16558", "Popis narudžbi."),
    ("Račun — jedna narudžba", "821:5650", "1414:17261", "Detalj jedne narudžbe."),
    ("Račun — promocije", "828:6007", "1414:18433", "Promocije i nagrade u računu."),
    ("Račun — adrese", "839:6102", "1414:19355", "Spremljene adrese."),
    ("Račun — uredi adresu", "965:10731", "1414:19631", "Unos ili izmjena adrese."),
    ("Račun — spremljene kartice", "965:11050", "1424:18342", "Spremljeni načini plaćanja."),
    ("Račun — podaci", "970:12202", "1424:18717", "Podaci o korisničkom računu."),
    ("Greška 404", "839:7441", "1437:17658", "Stranica nije pronađena."),
    ("Tekstualna stranica", "839:7774", "1526:25557", "Zadani predložak za pravne i info stranice. Desktop ima i drugi frame istog naziva."),
    ("O nama", "843:8568", "1526:25902", "Stranica O nama."),
    ("Kontakt", "843:9711", "1526:26532", "Kontakt obrazac."),
    ("Prijedlozi", "843:10558", "1526:27187", "Obrazac za prijedloge."),
    ("Centar za podršku", "843:10974", "1537:27694", "Početna stranica podrške."),
]

EXTRA_SCREENS = [
    ("2485:44280", "Drugi desktop frame tekstualne stranice, isti naziv i veličina, sadržaj Lorem ipsum."),
    ("2188:48485", "Ljepljivo dno stranice proizvoda na mobilnom."),
    ("2188:48773", "Ljepljivo dno stranice proizvoda na desktopu."),
    ("2216:39846", "Ljepljivo dno košarice."),
    ("2244:56859", "Anotacija kartice proizvoda u mreži."),
    ("864:11805", "Natpis Na čekanju na stranici Design."),
]

POPUPS = [
    ("545:2610", "Obrazac za pisanje recenzije."),
    ("1545:29010", "Popis recenzija proizvoda na mobilnom."),
    ("1545:29616", "Popis recenzija proizvoda na desktopu."),
    ("2183:47182", "Putanja mrvica kao popup."),
    ("2064:49118", "Potvrda brisanja s liste želja."),
    ("669:6735", "Poziv na prijavu zbog liste želja."),
    ("2201:38761", "Detalji košarice."),
    ("1063:14971", "Potvrda brisanja iz košarice."),
    ("2064:49227", "Unos promo koda."),
    ("2064:59109", "Promo kod je prihvaćen. U nazivu je tipfeler Sucess."),
    ("2201:38459", "Poziv vezan uz košaricu."),
    ("2129:34670", "Proizvodi na blagajni, mobilni."),
    ("2201:39696", "Proizvodi na blagajni, desktop."),
    ("1100:12411", "Objašnjenje plaćanja pouzećem."),
    ("2201:39379", "Prijava s blagajne."),
    ("715:6827", "Detalji narudžbe na blagajni."),
    ("1971:38065", "Informacije o promociji."),
    ("1975:38427", "Poziv vezan uz adrese."),
    ("1975:38734", "Dodavanje nove kartice."),
    ("1975:38609", "Poziv vezan uz plaćanje."),
    ("970:12582", "Potvrda brisanja spremljene kartice."),
    ("1714:29396", "Poziv vezan uz podatke računa."),
    ("944:10118", "Izlazak iz blagajne. Nalazi se u sekciji Sections."),
    ("1967:35708", "Prijava. Nalazi se u sekciji Sections."),
    ("430:3128", "Pretraga nakon fokusa, mobilni."),
    ("460:4054", "Pretraga tijekom tipkanja, mobilni."),
    ("545:2671", "Potvrda da je proizvod dodan u košaricu, mobilni."),
    ("2188:48941", "Ista potvrda za desktop. Frame je 375 px širok, kao mobilni."),
    ("236:6150", "Sortiranje, mobilni."),
    ("465:4361", "Odabir količine, mobilni. Naziv ima razmak na kraju."),
    ("556:2823", "Odabir varijante proizvoda."),
    ("303:8821", "Filteri, mobilni."),
    ("397:3990", "Otvorena grupa filtera, mobilni."),
    ("430:2626", "Mobilni izbornik za prijavljenog korisnika."),
    ("999:11497", "Mobilni izbornik za gosta."),
    ("1240:13634", "Mobilni izbornik s otvorenom kategorijom."),
    ("1545:29680", "Sortiranje, desktop."),
    ("1557:31025", "Odabir količine, desktop."),
    ("1557:29795", "Pretraga tijekom tipkanja, desktop."),
    ("1557:29751", "Pretraga nakon fokusa, desktop."),
    ("1177:13573", "Padajući izbornik podrške. U nazivu su dva razmaka."),
    ("1177:13655", "Račun prijavljenog korisnika, desktop. U nazivu su višak razmaci."),
    ("1199:13035", "Račun gosta, desktop. U nazivu su višak razmaci."),
    ("1270:18689", "Mega izbornik kategorija."),
    ("1270:18789", "Mega izbornik brendova."),
    ("1270:18889", "Mega izbornik ciljeva. U nazivu su dva razmaka."),
]

COMPONENT_SETS = [
    ("28:589", "Gumb. Primary, Accent, Outline i Link; Default, Hover i Disabled."),
    ("55:497", "Čip za filter i slične oznake."),
    ("55:502", "Oznaka statusa narudžbe, zalihe ili informacije o proizvodu."),
    ("168:10909", "Gumb samo s ikonom."),
    ("297:2123", "Radio gumb."),
    ("305:2158", "Prekidač."),
    ("337:2401", "Potvrdni okvir."),
    ("556:2972", "Avatar autora."),
    ("610:2616", "Avatar u boji."),
    ("637:2663", "Traka napretka."),
    ("646:3402", "Razdjelnik."),
    ("651:2731", "Tanki razdjelnik u nijansama."),
    ("651:2732", "Debeli razdjelnik u nijansama."),
    ("746:4993", "Polje za unos."),
    ("832:11764", "Vrste oznake statusa narudžbe."),
    ("832:11768", "Vrste oznake zalihe."),
    ("832:11772", "Vrste oznake informacije o proizvodu."),
    ("832:11775", "Ostale oznake, uključujući baznu i najnižu cijenu."),
    ("918:8013", "Jedna stavka putanje mrvica."),
    ("944:10174", "Značka broja, npr. na košarici."),
    ("1441:18506", "Strelica karusela."),
    ("1272:19108", "Vodoravni logotip."),
    ("174:1481", "Odabir vrste proizvoda."),
    ("181:1494", "Odabir veličine."),
    ("209:1867", "Harmonika, zatvorena i otvorena."),
    ("236:6552", "Kartica proizvoda."),
    ("308:2163", "Stavka harmonike u filterima."),
    ("346:2307", "Polje za pretragu."),
    ("368:2300", "Red s potvrdnim okvirom."),
    ("465:4600", "Odabir količine."),
    ("480:2540", "Harmonika AI sažetka."),
    ("58:646", "Ocjena zvjezdicama."),
    ("637:2756", "Kartica kategorije, mobilni."),
    ("671:3454", "Stavka popisa brendova."),
    ("669:6713", "Pozivni blok."),
    ("769:5020", "Poruka u boji."),
    ("800:5391", "Gumb za društvenu prijavu."),
    ("847:7515", "Harmonika podrške."),
    ("947:9782", "Traka do besplatne dostave."),
    ("944:10431", "Stavka mobilnog izbornika."),
    ("954:11640", "Kartica narudžbe, mobilni."),
    ("968:10094", "Zaglavlje stranice računa."),
    ("954:12326", "Povijest nagrada."),
    ("1240:14091", "Zaglavlje preklopa."),
    ("1449:17973", "Kartica kategorije, desktop."),
    ("1506:23039", "Izbornik korisničkog računa."),
    ("1512:22372", "Kartica narudžbe, desktop."),
    ("991:10697", "Jedan rezultat pretrage."),
    ("1177:13365", "Stavka glavnog izbornika."),
    ("1177:13400", "Stavka glavnog izbornika s ikonom."),
    ("1240:13497", "Stavka izbornika."),
    ("1266:13479", "Posebna stavka mega izbornika."),
    ("1268:13437", "Zaglavlje stupca kategorija."),
    ("1276:13604", "Posebna stavka izbornika."),
    ("1486:21600", "Stavka košarice, desktop."),
    ("681:3816", "Stavka liste želja."),
    ("717:4476", "Stavka košarice, mobilni."),
    ("1633:41243", "Kontrole karusela."),
    ("1682:64571", "Gumbi za ocjenu zvjezdicama."),
    ("1814:32022", "Putanja mrvica, desktop."),
    ("1849:73822", "Opcija bankovne uplate."),
    ("1849:73842", "Opcija pouzeća."),
    ("1849:73922", "Opcija kartičnog plaćanja."),
    ("1849:74645", "Dostava na adresu."),
    ("1849:74702", "Dostava u paketomat."),
    ("1881:75144", "Potvrdni okvir za kupon."),
    ("1881:75550", "Napomena na blagajni."),
    ("1881:75748", "Potvrdni okvir za otvaranje računa."),
    ("1966:35119", "Podaci o dostavi."),
    ("2064:49263", "Obrazac za newsletter."),
    ("1881:76090", "Potvrdni okvir za adresu računa. U nazivu je tipfeler Adress."),
    ("2207:38360", "Blok newslettera."),
    ("2244:44552", "Blok newslettera u podnožju."),
    ("146:10354", "Zaglavlje, mobilni."),
    ("1505:21833", "Zaglavlje, desktop."),
    ("1218:12972", "Zaglavlje sekcije."),
    ("2502:45728", "Frame bez sređenog naziva u sekciji Patterns. Nije komponenta za kopiranje."),
]

STANDALONE = [
    ("59:769", "Jedna zvjezdica ocjene."),
    ("303:9094", "Klizač."),
    ("944:10450", "Jednostavna elipsa."),
    ("78:2297", "Kartica blog objave."),
    ("70:562", "Stavka pogodnosti."),
    ("78:2414", "Kartica forumske objave."),
    ("236:2417", "Naslov recenzija proizvoda."),
    ("236:2416", "Jedna recenzija proizvoda."),
    ("236:2852", "Načini plaćanja i kartice."),
    ("399:2240", "Filter cijene."),
    ("441:2370", "Ikona i tekst."),
    ("504:5285", "Kartica Pogledaj sve."),
    ("843:10232", "Kontakt podaci."),
    ("926:11085", "Gumb filtera."),
    ("926:11086", "Gumb sortiranja."),
    ("928:12188", "Razdjelnik rezultata filtera."),
    ("944:10261", "Grupa slika u košarici."),
    ("965:10641", "Obrazac adrese."),
    ("954:12038", "Kartica za ostavljanje recenzije."),
    ("954:12178", "Zaglavlje ostavljanja recenzije."),
    ("965:11244", "Spremljeni način plaćanja."),
    ("970:11758", "Unos kartice."),
    ("1050:14489", "Blok ikona plaćanja."),
    ("1075:12613", "Popis podataka."),
    ("2025:34831", "Stavka nedavno pregledanog proizvoda."),
    ("999:11303", "Stavka na blagajni, mobilni."),
    ("2201:40090", "Stavka na blagajni, desktop."),
    ("928:12423", "Mreža najprodavanijih."),
    ("928:12436", "Zaglavlje sekcije najprodavanijih."),
    ("1648:42033", "Pogodnosti kupnje i stručni blok."),
    ("1648:42196", "Stručni osvrt."),
    ("1648:42197", "Blok podataka o brendu."),
    ("1648:42150", "Profil stručnjaka."),
    ("1682:64494", "Stanje nagradnog kredita."),
    ("2183:47410", "Kratka poruka, toast."),
    ("121:1363", "Podnožje, mobilni. Nije dijete sekcije Sections."),
    ("1441:19177", "Podnožje, desktop. Nije dijete sekcije Sections."),
    ("901:8970", "Karusel blog objava, mobilni."),
    ("901:9112", "Karusel forumskih objava, mobilni."),
    ("901:7597", "Karusel proizvoda, mobilni."),
    ("1470:23468", "Karusel blog objava, desktop."),
    ("1470:23467", "Karusel forumskih objava, desktop."),
    ("1452:19956", "Karusel proizvoda, desktop."),
    ("637:3177", "Mreža kartica kategorija, mobilni."),
]

HANDOFF = [
    ("2254:41507", "Opće handoff bilješke: izvor istine, anotacije, stanja, mediji i pitanja."),
    ("2254:41509", "Handoff dokument za agente i developere: breakpointi, tokeni, pristupačnost i hrvatski format."),
    ("1810:31785", "Otvorena razvojna pitanja. U nazivu je tipfeler Developoment."),
]

OTHER = [
    ("1627:33837", "Ideje za kasnija poboljšanja."),
    ("1627:33839", "Podjela posla."),
    ("1:1036", "Sitemap iz wireframeova."),
]


def link(node_id: str) -> str:
    return f"{BASE}?node-id={node_id.replace(':', '-')}"


def md_link(name: str, node_id: str) -> str:
    safe = name.replace("|", "\\|")
    return f"[{safe}]({link(node_id)})"


EMAIL_IDS = [
    "2322:41426", "2458:1279", "2458:43908", "2446:43864", "2424:43299",
    "2421:43111", "2417:42562", "2421:42927", "2426:43492", "2429:43906",
    "2436:547", "2436:43268", "2436:43365", "2436:43454", "2436:43540",
    "2436:43732", "2426:43687", "2462:1389", "2458:1522", "2494:44377",
    "2477:1622", "2465:44132", "2465:44226", "2467:1490", "2478:1658",
]


def referenced_ids() -> list[str]:
    ids: list[str] = []
    ids.extend(node_id for node_id, _ in PAGES)
    ids.extend(node_id for node_id, _, _ in FOUNDATIONS)
    for _, mobile, desktop, _ in SCREENS:
        ids.extend([mobile, desktop])
    ids.extend(node_id for node_id, _ in EXTRA_SCREENS)
    ids.extend(node_id for node_id, _ in POPUPS)
    ids.extend(node_id for node_id, _ in COMPONENT_SETS)
    ids.extend(node_id for node_id, _ in STANDALONE)
    ids.extend(node_id for node_id, _ in HANDOFF)
    ids.extend(node_id for node_id, _ in OTHER)
    ids.extend(EMAIL_IDS)
    return ids


def load_inventory() -> dict:
    return json.loads(INVENTORY.read_text(encoding="utf-8"))


def node_name(inventory: dict, node_id: str) -> str:
    node = inventory["nodes"].get(node_id)
    if not node:
        raise SystemExit(f"Nema čvora {node_id} u {INVENTORY}")
    return node["name"]


FRAME_RE = re.compile(
    r'<(?:frame|instance) id="(?P<id>[^"]+)" name="(?P<name>[^"]*)" x="(?P<x>[^"]+)" y="(?P<y>[^"]+)" width="(?P<w>[^"]+)" height="(?P<h>[^"]+)"'
)
ANNOTATION_RE = re.compile(r"(Note|Heading|Button|Link|Landmark)")


def screen_ids() -> list[str]:
    ids: list[str] = []
    for _, mobile, desktop, _ in SCREENS:
        ids.extend([mobile, desktop])
    ids.extend(node_id for node_id, _ in EXTRA_SCREENS)
    return ids


def annotation_flags(source: Path) -> dict[str, dict]:
    design = source / "design.xml" if source.is_dir() else source
    if not design.exists():
        return {}
    text = design.read_text(encoding="utf-8")
    frames: dict[str, dict] = {}
    annotations: list[dict] = []
    for line in text.splitlines():
        if not line.startswith("  <"):
            continue
        match = FRAME_RE.search(line)
        if not match:
            continue
        item = {
            "id": match.group("id"),
            "name": match.group("name"),
            "x": float(match.group("x")),
            "y": float(match.group("y")),
            "w": float(match.group("w")),
            "h": float(match.group("h")),
        }
        if line.startswith("  <frame "):
            frames[item["id"]] = item
        elif line.startswith("  <instance ") and ANNOTATION_RE.search(item["name"]):
            item["cx"] = item["x"] + item["w"] / 2
            item["cy"] = item["y"] + item["h"] / 2
            annotations.append(item)

    def distance(frame: dict, point: dict) -> float:
        dx = 0.0
        if point["cx"] < frame["x"]:
            dx = frame["x"] - point["cx"]
        elif point["cx"] > frame["x"] + frame["w"]:
            dx = point["cx"] - (frame["x"] + frame["w"])
        dy = 0.0
        if point["cy"] < frame["y"]:
            dy = frame["y"] - point["cy"]
        elif point["cy"] > frame["y"] + frame["h"]:
            dy = point["cy"] - (frame["y"] + frame["h"])
        return (dx * dx + dy * dy) ** 0.5

    targets = [node_id for node_id in screen_ids() if node_id in frames]
    counts = {node_id: {"note": 0, "naslov": 0, "ostalo": 0} for node_id in targets}
    for annotation in annotations:
        best = None
        best_distance = 1e9
        for node_id in targets:
            current = distance(frames[node_id], annotation)
            if current < best_distance:
                best_distance = current
                best = node_id
        if best is None or best_distance > 480:
            continue
        if annotation["name"].startswith("Note"):
            counts[best]["note"] += 1
        elif annotation["name"].startswith("Heading"):
            counts[best]["naslov"] += 1
        else:
            counts[best]["ostalo"] += 1

    flags = {}
    for node_id, count in counts.items():
        total = count["note"] + count["naslov"] + count["ostalo"]
        flags[node_id] = {
            "ima": total > 0,
            "note": count["note"],
            "naslov": count["naslov"],
            "ostalo": count["ostalo"],
        }
    return flags


def annotation_label(inventory: dict, node_id: str) -> str:
    flag = inventory.get("anotacije", {}).get(node_id)
    if not flag:
        return "nije provjereno"
    if not flag.get("ima"):
        return "ne"
    return f"da (Note {flag.get('note', 0)}, naslovi {flag.get('naslov', 0)}, ostalo {flag.get('ostalo', 0)})"


def export_inventory(source: Path) -> None:
    files = sorted(source.glob("*")) if source.is_dir() else [source]
    nodes: dict[str, dict] = {}
    for path in files:
        if path.suffix.lower() not in {".xml", ".txt"}:
            continue
        text = path.read_text(encoding="utf-8")
        for match in NODE_RE.finditer(text):
            node_id = match.group("id")
            if node_id not in nodes:
                nodes[node_id] = {
                    "name": match.group("name"),
                    "tag": match.group("tag"),
                    "source": path.name,
                }
    # Simboli podnožja MCP vraća kao <symbol>, a get_metadata na samom čvoru.
    nodes.setdefault("121:1363", {"name": "Footer / Mobile", "tag": "symbol", "source": "get_metadata"})
    nodes.setdefault("1441:19177", {"name": "Footer / Desktop", "tag": "symbol", "source": "get_metadata"})
    wanted = referenced_ids()
    missing = [node_id for node_id in wanted if node_id not in nodes]
    if missing:
        raise SystemExit("U MCP ispisu nema čvorova: " + ", ".join(missing))
    slim = {node_id: nodes[node_id] for node_id in wanted}
    payload = {
        "fileKey": FILE_KEY,
        "checked": "2026-12-28",
        "tool": "Figma MCP get_metadata",
        "nodes": slim,
        "anotacije": annotation_flags(source),
    }
    INVENTORY.write_text(json.dumps(payload, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"Zapisano {len(slim)} čvorova u {INVENTORY}")


def row(cells: list[str]) -> str:
    return "| " + " | ".join(cells) + " |"


def write_doc() -> None:
    inv = load_inventory()
    lines: list[str] = []
    add = lines.append

    add("# Figma pregled — Farmaceut Shop")
    add("")
    add("Kanonski pregled Figma datoteke za razvoj. ID-evi su provjereni 28. 12. 2026. uživo preko Figma MCP `get_metadata`. Figma datoteka nije mijenjana.")
    add("")
    add(f"Datoteka: [Farmaceut - Shop]({BASE}), ključ `{FILE_KEY}`.")
    add("")
    add("Duboka poveznica ima oblik `https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Shop?node-id=10-487`. Dvotočka u ID-u postaje crtica.")
    add("")
    add("Stupac **U repou** prati implementaciju. Dok ekran ili komponenta nisu složeni iz Figme, piše `nije još implementirano`.")
    add("")
    add("Popis čvorova regenerira `python3 alati/figma-pregled.py`. Bilješke u skripti su ručne; ID i naziv dolaze iz MCP ispisa. Token za Figmu ne ide u repo.")
    add("")
    add("## Sadržaj")
    add("")
    for anchor, title in [
        ("stranice", "Stranice"),
        ("temelji", "Temelji i sekcije"),
        ("ekrani", "Ekrani"),
        ("popupovi", "Popupovi i preklopi"),
        ("komponente", "Komponente"),
        ("handoff", "Handoff bilješke"),
        ("tokeni", "Sažetak tokena"),
        ("ostalo", "Ostale stranice"),
        ("ispravci", "Ispravci u odnosu na stari pregled"),
    ]:
        add(f"- [{title}](#{anchor})")
    add("")

    add("## Stranice")
    add("")
    add(row(["Stranica", "ID", "Poveznica", "Što je i gdje se koristi", "U repou"]))
    add(row(["---", "---", "---", "---", "---"]))
    for node_id, note in PAGES:
        name = node_name(inv, node_id)
        add(row([name, f"`{node_id}`", md_link("otvori", node_id), note, NIJE]))
    add("")

    add("## Temelji i sekcije")
    add("")
    add(row(["Naziv", "ID", "Stranica", "Poveznica", "Što je i gdje se koristi", "U repou"]))
    add(row(["---", "---", "---", "---", "---", "---"]))
    for node_id, page, note in FOUNDATIONS:
        name = node_name(inv, node_id)
        add(row([name, f"`{node_id}`", page, md_link("otvori", node_id), note, NIJE]))
    add("")

    add("## Ekrani")
    add("")
    add("Svaki ekran ima mobilni frame (375 px) i desktop frame (1440 px). Oba se implementiraju u detalj. Mobilni i desktop stoje u istom retku.")
    add("")
    add("Stupac **Anotacije** kaže ima li uz frame Note kartice, oznake naslova ili druge oznake na platnu. Anotacije stoje izvan framea. Prije rada na ekranu treba ih sve pročitati.")
    add("")
    add(row(["Ekran", "Mobilni", "Desktop", "Anotacije", "Što je i gdje se koristi", "U repou"]))
    add(row(["---", "---", "---", "---", "---", "---"]))
    for title, mobile, desktop, note in SCREENS:
        mobile_name = node_name(inv, mobile)
        desktop_name = node_name(inv, desktop)
        mobile_cell = f"{md_link(mobile_name, mobile)} `{mobile}`"
        desktop_cell = f"{md_link(desktop_name, desktop)} `{desktop}`"
        annotations = f"mobilni: {annotation_label(inv, mobile)}; desktop: {annotation_label(inv, desktop)}"
        add(row([title, mobile_cell, desktop_cell, annotations, note, NIJE]))
    add("")
    add("### Dodatni frameovi uz ekrane")
    add("")
    add(row(["Naziv", "ID", "Poveznica", "Anotacije", "Što je i gdje se koristi", "U repou"]))
    add(row(["---", "---", "---", "---", "---", "---"]))
    for node_id, note in EXTRA_SCREENS:
        name = node_name(inv, node_id)
        add(row([name, f"`{node_id}`", md_link("otvori", node_id), annotation_label(inv, node_id), note, NIJE]))
    add("")

    add("## Popupovi i preklopi")
    add("")
    add(row(["Naziv", "ID", "Poveznica", "Što je i gdje se koristi", "U repou"]))
    add(row(["---", "---", "---", "---", "---"]))
    for node_id, note in POPUPS:
        name = node_name(inv, node_id)
        add(row([name, f"`{node_id}`", md_link("otvori", node_id), note, NIJE]))
    add("")

    add("## Komponente")
    add("")
    add("Skupovi komponenti na stranici Design MCP prikazuje kao frameove s varijantama unutra. Samostalne komponente su simboli.")
    add("")
    add("### Skupovi komponenti")
    add("")
    add(row(["Naziv", "ID", "Poveznica", "Što je i gdje se koristi", "U repou"]))
    add(row(["---", "---", "---", "---", "---"]))
    for node_id, note in COMPONENT_SETS:
        name = node_name(inv, node_id)
        add(row([name, f"`{node_id}`", md_link("otvori", node_id), note, NIJE]))
    add("")
    add("### Samostalne komponente")
    add("")
    add(row(["Naziv", "ID", "Poveznica", "Što je i gdje se koristi", "U repou"]))
    add(row(["---", "---", "---", "---", "---"]))
    for node_id, note in STANDALONE:
        name = node_name(inv, node_id)
        add(row([name, f"`{node_id}`", md_link("otvori", node_id), note, NIJE]))
    add("")

    add("## Handoff bilješke")
    add("")
    add(row(["Naziv", "ID", "Poveznica", "Što je i gdje se koristi", "U repou"]))
    add(row(["---", "---", "---", "---", "---"]))
    for node_id, note in HANDOFF:
        name = node_name(inv, node_id)
        add(row([name, f"`{node_id}`", md_link("otvori", node_id), note, NIJE]))
    add("")
    add("Kratko iz handoffa:")
    add("")
    add("- Izvor istine su dizajn i anotacije. Prototip se ignorira.")
    add("- Većina anotacija je na mobilnim ekranima. Desktop anotacije postoje samo gdje se desktop razlikuje.")
    add("- Mobilni izgled vrijedi ispod 768 px, desktop od 1024 px. Tablet nije nacrtan.")
    add("- Desktop sadržaj je najviše 1280 px, centriran. Mobilni bočni razmak je 16 px.")
    add("- Dodirna površina je najmanje 44×44 px.")
    add("- Cijene su u hrvatskom formatu, npr. `23,46 €`.")
    add("- Ikone su iz Untitled UI, kao SVG.")
    add("")

    add("## Sažetak tokena")
    add("")
    add("Vrijednosti su pročitane 28. 12. 2026. iz Figma varijabli na sekciji Colors, sekciji Typography i frameovima početne. U kodu još nema datoteke tokena.")
    add("")
    add("### Boje")
    add("")
    add("| Paleta | Zadana nijansa |")
    add("|---|---|")
    add("| Green Dark | 600 `#27847a` |")
    add("| Green Light | 600 `#b6efa0` |")
    add("| Yellow | 600 `#f5bf0f` |")
    add("| Orange | 600 `#f2720c` |")
    add("| Red | 600 `#fc0c04` |")
    add("| Blue | 600 `#1967d2` |")
    add("| Gray | 1000 `#1a1a1a`, white `#ffffff`, black `#000000` |")
    add("")
    add("Semantičke boje teksta: Headings `#1a1a1a`, Paragraphs `#333333`, Input Placeholder `#808080`, Supporting `#666666`, Muted `#999999`.")
    add("")
    add("### Razmaci i radijusi")
    add("")
    add("Razmaci: 0, 2, 4, 8, 12, 16, 24, 32, 48, 64, 80 (desktop margina), 96, 999.")
    add("")
    add("Radijusi potvrđeni na početnoj: sm 4, md 8, lg 12, xl 16, full 999. Radijus xxl 24 nije bio vezan na frameovima početne u ovom dohvatu.")
    add("")
    add("### Tekst")
    add("")
    add("Font je Google Sans Flex. Mobilni naslovi H1–H5: 24 / 22 / 20 / 18 / 16, SemiBold, visina retka 120 %. Mobilni odlomci: P 16, PS 14, PXS 12, Regular i Medium, visina retka 140 %. Desktop naslovi H1–H5: 34 / 28 / 26 / 22 / 18, SemiBold. Desktop stilovi odlomaka nisu definirani. Desktop H4 u Figmi piše `Desktop/h4`.")
    add("")
    add("Samo datoteka tokena smije sadržavati sirove vrijednosti. Komponente koriste `var()`.")
    add("")

    add("## Ostale stranice")
    add("")
    add(row(["Naziv", "ID", "Poveznica", "Što je i gdje se koristi", "U repou"]))
    add(row(["---", "---", "---", "---", "---"]))
    for node_id, note in OTHER:
        name = node_name(inv, node_id)
        add(row([name, f"`{node_id}`", md_link("otvori", node_id), note, NIJE]))
    add("")
    add("Za izgled trgovine vrijedi stranica Design. Wireframeovi su stariji i nisu izvor istine.")
    add("")
    add("### E-mailovi")
    add("")
    add(row(["Naziv", "ID", "Poveznica", "U repou"]))
    add(row(["---", "---", "---", "---"]))
    for node_id in EMAIL_IDS:
        name = node_name(inv, node_id)
        add(row([name, f"`{node_id}`", md_link("otvori", node_id), NIJE]))
    add("")

    add("## Ispravci u odnosu na stari pregled")
    add("")
    add("- ID-evi ekrana, popupova i komponenti iz starog pregleda postoje u živoj datoteci.")
    add("- Footer / Mobile `121:1363` i Footer / Desktop `1441:19177` nisu djeca sekcije Sections. To su zasebne komponente.")
    add("- U sekciji Patterns postoji dodatni frame `Frame 4612` (`2502:45728`).")
    add("- Neki nazivi imaju višak razmaka: `Popup / Quantity Picker `, `Dropdown / Support  / Desktop`, `Dropdown / Account /  Logged In  / Desktop`, `Dropdown / Account / Logged Off  / Desktop`, `Mega Menu / Goals  / Desktop`.")
    add("- Mobilni naziv neuspjele potvrde počinje razmakom: ` Order Confirmation - Fail / Mobile`.")
    add("")
    add("Stari pregled repozitorija i roadmapa više nije dio ovog dokumenta. Za pravila rada vrijedi `AGENTS.md`.")
    add("")

    DOC.write_text("\n".join(lines), encoding="utf-8")
    print(f"Zapisano {DOC}")


def verify() -> None:
    inv = load_inventory()
    text = DOC.read_text(encoding="utf-8")
    ids = referenced_ids()

    missing = [node_id for node_id in ids if node_id not in inv["nodes"]]
    if missing:
        raise SystemExit("Nedostaju čvorovi: " + ", ".join(missing))

    bad_links = []
    for node_id in ids:
        needle = f"node-id={node_id.replace(':', '-')}"
        if needle not in text:
            bad_links.append(node_id)
        if f"`{node_id}`" not in text:
            bad_links.append(node_id)
    if bad_links:
        raise SystemExit("Dokument nema poveznicu ili ID: " + ", ".join(sorted(set(bad_links))))

    missing_names = []
    for node_id in ids:
        name = inv["nodes"][node_id]["name"]
        shown = name.replace("|", "\\|")
        if shown not in text and name not in text:
            missing_names.append(f"{node_id} ({name})")
    if missing_names:
        raise SystemExit("Dokument nema naziv čvora: " + ", ".join(missing_names))

    print(f"Provjera prošla: {len(ids)} čvorova, {len(set(ids))} jedinstvenih.")


def main(argv: list[str]) -> None:
    if len(argv) < 2 or argv[1] not in {"izvezi", "napravi", "provjeri"}:
        raise SystemExit("Upotreba: figma-pregled.py izvezi <mapa-ili-datoteka> | napravi | provjeri")
    if argv[1] == "izvezi":
        if len(argv) < 3:
            raise SystemExit("Nedostaje mapa s MCP XML ispisom.")
        export_inventory(Path(argv[2]))
        return
    if argv[1] == "napravi":
        write_doc()
        return
    verify()


if __name__ == "__main__":
    main(sys.argv)
