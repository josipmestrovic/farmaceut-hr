# Analiza kompleksnosti webstorea — Farmaceut.hr

**Izvor dizajna:** [Figma — Design / Webstore](https://www.figma.com/design/ltZ6rvmG0z2bUh4gHAb6QG/Farmaceut---Design?node-id=0-1)  
**Datum analize:** 1. 12. 2026.  
**Kontekst koda:** tema `farmaceut` (minimalni WC support) + plugin `farmaceut-cjenik` (Omnibus, bazna/jedinična cijena, CSV cjenik). Shop UI, filteri, wishlist, checkout UX i account UI u custom kodu još ne postoje.

---

## 1. Sažetak

Dizajn pokriva **cijelu e-commerce površinu** (homepage → katalog → PDP → košarica → blagajna → račun → support), s detaljnim anotacijama ponašanja (popupovi, sticky barovi, filter semantika, toastovi, edge caseovi).

| Dimenzija | Ocjena |
|-----------|--------|
| Ukupna kompleksnost | **Vrlo visoka** |
| Regulatorni sloj cijena | Djelomično već riješen (`farmaceut-cjenik`) |
| Shop UI / katalog / filteri | Zeleni teren |
| Checkout / plaćanje | Kritičan rizik ako se previše customizira |
| Preporučeni MVP cut | Shell + kartica + PLP (smanjeni filteri) + PDP + stylirani WC cart/checkout + osnovni račun |

**Ključni uvid:** najveći rizik nije vizualni UI, nego **facet filteri + search typeahead + varijacije + checkout pravila** (GLS paketomat, COD, promo krediti, spremljene kartice). Omnibus prikaz cijena već postoji i mora ostati usklađen s karticom/PDP-om.

---

## 2. Karta feature domena

```mermaid
flowchart TB
  subgraph shell [Shell]
    Header[Header / Mega menu]
    Search[Global Search]
    MobileNav[Mobile drawer]
  end

  subgraph catalog [Katalog]
    Home[Homepage]
    PLP[Category / Brand / Search PLP]
    Filters[Facet filteri i sort]
    Card[Product Card]
  end

  subgraph pdp [Proizvod]
    PDP[Single Product]
    Variants[Varijacije i ATC]
    Reviews[Recenzije]
  end

  subgraph commerce [Kupovina]
    Wishlist[Lista želja]
    Cart[Košarica]
    Checkout[Blagajna]
    Confirm[Potvrda narudžbe]
  end

  subgraph account [Račun]
    Auth[Prijava / Registracija]
    Orders[Narudžbe]
    Addresses[Adrese]
    Payments[Spremljene kartice]
    Rewards[Nagrade]
  end

  subgraph content [Sadržaj]
    CMS[Tekstualne stranice]
    Support[Support Hub]
    Contact[Kontakt / Prijedlozi]
  end

  Header --> Home
  Search --> PLP
  Home --> Card
  PLP --> Filters
  Filters --> Card
  Card --> PDP
  PDP --> Variants
  Variants --> Cart
  Wishlist --> Cart
  Cart --> Checkout
  Checkout --> Confirm
  Auth --> Orders
  Confirm --> Orders
```

---

## 3. Kupovni tok (happy path)

```mermaid
sequenceDiagram
  participant U as Kupac
  participant FE as Frontend tema
  participant WC as WooCommerce
  participant GW as Payment gateway

  U->>FE: Pregled / pretraga / filter
  FE->>WC: Product query / facet
  WC-->>FE: Lista proizvoda
  U->>FE: Otvori PDP / odaberi varijaciju
  U->>FE: Dodaj u košaricu
  FE->>WC: add_to_cart
  WC-->>FE: Badge + popup Dodano
  U->>FE: Košarica → Blagajna
  U->>FE: Adresa / dostava / plaćanje
  U->>FE: Potvrdi narudžbu
  FE->>WC: place_order
  alt Kartica online
    WC->>GW: Redirect / 3DS
    GW-->>WC: Uspjeh / neuspjeh
  else COD / bankovna uplata
    WC-->>FE: Confirmation odmah
  end
  WC-->>FE: Order Confirmation
  WC-->>FE: Clear cart
```

---

## 4. FE / BE arhitektura (cilj vs. danas)

```mermaid
flowchart LR
  subgraph danas [Trenutno stanje]
    TemaMin[Tema farmaceut - shell]
    Cjenik[farmaceut-cjenik]
    WCdefault[WC default predlošci]
    TemaMin --> WCdefault
    Cjenik --> WCdefault
  end

  subgraph cilj [Ciljna podjela]
    TemaUI[Tema - predlošci i CSS/JS]
    PluginShop[Novi farmaceut shop plugin ili moduli]
    PluginCjenik[farmaceut-cjenik]
    WCCore[WooCommerce core]
    Gateway[Stripe / Corvus / GLS]
    TemaUI --> PluginShop
    TemaUI --> PluginCjenik
    PluginShop --> WCCore
    PluginCjenik --> WCCore
    WCCore --> Gateway
  end
```

| Sloj | Odgovornost |
|------|-------------|
| Tema `farmaceut` | Markup, stilovi, popupovi, sticky barovi, mega menu, kartica, PLP/PDP layout |
| `farmaceut-cjenik` | Omnibus, bazna/jedinična cijena, CSV cjenik (već postoji) |
| Novi shop moduli / plugin | Facet query, wishlist sync, ETA dostave, merchandising labele, search API |
| WooCommerce | Košarica, checkout, narudžbe, kupci, stock, kuponi |
| Vanjski servisi | Payment gateway, GLS tracking / paketomat |

---

## 5. Skala ocjena

| Dimenzija | Vrijednosti |
|-----------|-------------|
| Kompleksnost | Niska / Srednja / Visoka / Vrlo visoka |
| Rizik | Nizak / Srednji / Visok / Kritičan |
| MVP | **Must** / **Should** / **Later** |
| Gap u kodu | Postoji / Djelomično / Nema |

---

## 6. Detaljna analiza po featureima

### A. Navigacija i shell

![Homepage mobile](assets/webstore-analiza/homepage-mobile.png)

#### A1. Header, badgeovi, account menu

| | |
|--|--|
| **Kako radi** | Badge košarice/wishlist prikazuje broj (max `99+`, skriva se na 0). Account dropdown: logged-in linkovi (Moj račun, Lista želja, Nagrade) ili logged-off CTA za prijavu. |
| **Frontend** | Sticky header, hover-intent mega menu (~150–200 ms), mobile drawer 85vw / max 360px, toastovi. |
| **Backend** | Fragmenti cart/wishlist count (WC session + user meta); auth state. |
| **Kompleksnost** | Srednja |
| **Rizik** | Srednji — loš sync badgea lomi trust u košaricu. |
| **MVP** | Must (osnovni header + cart badge) |
| **Gap** | Nema (tema ima samo logo + nav) |

#### A2. Mega menu i mobile category drill-down

| | |
|--|--|
| **Kako radi** | Desktop: Kategorije / Brendovi / Ciljevi s featured sidebarom. Mobile: drill-down sa back/X; „Uskoro“ kategorije disabled. |
| **Frontend** | Mega menu paneli, slide transitions, CMS-driven linkovi. |
| **Backend** | `product_cat` hijerarhija, featured brands, health goals taxonomija/atributi. |
| **Kompleksnost** | Visoka |
| **Rizik** | Srednji — podatkovni model mora pratiti dizajn. |
| **MVP** | Should (jednostavniji nav OK za MVP) |
| **Gap** | Nema |

#### A3. Global Search (iHerb-like)

| | |
|--|--|
| **Kako radi** | Focus otvara overlay/dropdown. ≥2 znaka → debounce API. Recent queries (max 6, local), popular pills, scoped suggestions („U kategoriji …“), product preview (mobile lista / desktop carousel). Enter / „Prikaži sve“ → Search Results (default sort Relevantnost). |
| **Frontend** | Popup Search Focus/Typing, tipkovnica, empty states. |
| **Backend** | Product search endpoint (relevancy, category-scoped), autocomplete index. |
| **Kompleksnost** | Vrlo visoka |
| **Rizik** | Visok — latencija i loši rezultati direktno ubijaju konverziju. |
| **MVP** | Must (osnovna pretraga + results page); typeahead/scoped Should |
| **Gap** | Nema |

---

### B. Homepage i merchandising sekcije

| Feature | Ponašanje (anotacije) | FE | BE | Kompl. | Rizik | MVP | Gap |
|---------|----------------------|----|----|--------|-------|-----|-----|
| Hero carousel | Auto 5s, pause/play, swipe, counter; link na landing/filter/info | Carousel JS | CMS slide meta | Srednja | Srednji | Must | Nema |
| Bestsellers / Discounted rows | 10 proizvoda + See All; bez auto-scrolla | Horizontal scroll | Query / flag | Srednja | Nizak | Must | Nema |
| Brands logos | Auto-scroll 5s + swipe → brand page | Marquee | Brand CPT/term | Srednja | Nizak | Should | Nema |
| Recently viewed | Hide dok user ne vidi ≥3; max 10, newest first | localStorage + UI | Opcionalno user meta | Srednja | Nizak | Later | Nema |
| Storewide reviews | Auto-scroll, expand, link na proizvod | Carousel | Review aggregate | Visoka | Srednji | Later | Nema |
| Kupuj po kategoriji | Eksplicitno **Phase 2** dok nema asortimana | Grid linkova | Kategorije | Niska | Nizak | Later | Nema |
| Blog / Forum linkovi | See All → Portal/Forum u novom tabu | Kartice | Vanjski URL | Niska | Nizak | Later | Nema |

---

### C. Product Card + Omnibus cijene

![Category desktop s karticama](assets/webstore-analiza/category-desktop.png)

| | |
|--|--|
| **Kako radi** | Labele: `-X %` samo na popustu; Najprodavanije / Novo po CMS pravilima; „Zalihe pri kraju“ ako stock &lt; 5. Ocjena rezervira prostor. Quick-add: bez varijacija direktno u cart; s varijacijama → Popup Choose Product Options. Omnibus: uvijek sidrena „Cijena [datum]“; „Najniža u 30 dana“ samo na popustu. |
| **Frontend** | Kartica komponente, label stacking, toast/popup ATC. |
| **Backend** | Stock, sale flags, merchandising meta; cijene iz `farmaceut-cjenik` (`woocommerce_get_price_html`). |
| **Kompleksnost** | Visoka |
| **Rizik** | Visok — **regulatorni Omnibus**; netočan prikaz = pravni rizik. |
| **MVP** | Must |
| **Gap** | Djelomično (cijene da, UI kartice ne) |

---

### D. PLP — Category / Search / Brand / Bestsellers / Discounted

![Filteri mobile](assets/webstore-analiza/filteri-mobile.png)

#### D1. Filteri i sort

| | |
|--|--|
| **Kako radi** | Faceti: Na zalihi, Na akciji, Kategorija, Zdravstveni cilj, Aktivni sastojak, Brend, Tipovi prehrane/certifikati, Oblik, Spol i dob, Cijena (slider + Od/Do + histogram), Ocjena, Okus. Default open: Kategorija + Zdravstveni cilj. Filter search (iHerb) ako ≥20 opcija. Top 5 opcija + „Prikaži sve“ ako ≥8. Mobile sheet: sticky header/footer, scroll lista, `Prikaži rezultate (N)`, reset ne zatvara dok Confirm. Sort: listing default Najprodavanije (Relevantnost skrivena); search default Relevantnost. Aktivni chipovi; uklanjanje odmah refresh. |
| **Frontend** | Sidebar desktop / bottom sheet mobile, URL sync, loading states. |
| **Backend** | Faceted product query (tax/meta/stock/price), count aggregation, cache. |
| **Kompleksnost** | Vrlo visoka |
| **Rizik** | Kritičan/Visok — N+1 query, spor PLP, netočni countovi. |
| **MVP** | Must uz **smanjeni set**: stock, sale, kategorija, brend, cijena, sort |
| **Gap** | Nema |

#### D2. Statične „top 5“ sekcije ispod PLP-a

| | |
|--|--|
| **Kako radi** | Category/search brand „related top 5“ — **ne** reagiraju na filter/sort iznad. |
| **MVP** | Later |
| **Gap** | Nema |

---

### E. Single Product (PDP)

![Single product mobile](assets/webstore-analiza/single-product-mobile.png)

| Feature | Ponašanje | FE | BE | Kompl. | Rizik | MVP | Gap |
|---------|-----------|----|----|--------|-------|-----|-----|
| Galerija | Thumbnails, swipe, zoom/fullscreen (deklaracije) | Gallery JS | Attachment gallery | Srednja | Nizak | Must | Nema |
| Varijacije | Out-of-stock dijagonala; update cijene/stock/qty cap | Attribute UI | WC variations | Visoka | Visok | Must | Nema |
| Cijene / Omnibus / jedinična | Sve tri linije sync s varijacijom | Price block | `farmaceut-cjenik` | Visoka | Visok | Must | Djelomično |
| Stock / low stock | Status + low-stock &lt;10 (HR plural) | Labels | Stock qty | Srednja | Srednji | Must | Nema |
| Qty picker | Max 10 ili stock; popup/dropdown | Stepper | — | Niska | Nizak | Must | Nema |
| Sticky ATC | Mobile uvijek; desktop nakon scroll past ATC; sync qty | Sticky bar | add_to_cart | Visoka | Visok | Must | Nema |
| Wishlist / Share | Heart fill + toast; copy link toast | Buttons | User meta / URL | Srednja | Nizak | Should | Nema |
| ETA dostave | Raspon bez vikenda/praznika + cutoff; hide OOS | Copy | Kalendar/pravila | Visoka | Srednji | Should | Nema |
| Accordion info | Placeholderi ako prazna polja | Accordion | Product meta | Srednja | Nizak | Must | Nema |
| Brand block | Iz WP brand profila; hide bez opisa | Section | Brand meta | Srednja | Nizak | Should | Nema |
| AI review summary | Collapse; hide ako premalo recenzija | Panel | AI/summary meta | Visoka | Srednji | Later | Nema |
| Reviews + Write Review | Popup; obavezna ocjena; toast | Modal form | WC reviews / moderation | Visoka | Srednji | Should | Nema |
| Sold count milestone | Hide &lt;500; rounded (+500, +1000…) | Badge | Aggregated sales | Srednja | Nizak | Later | Nema |
| Live viewers | Zamjena free-shipping bara na PDP | Counter UI | Sim/analytics | Srednja | Nizak | Later | Nema |

---

### F. Wishlist

![Wishlist mobile](assets/webstore-analiza/wishlist-mobile.png)

| | |
|--|--|
| **Kako radi** | Guest: callout → Login. Add/remove toast. „Dodaj sve dostupne u košaricu“ (merge, ne overwrite). Clear-all confirm. OOS disabled + back-in-stock (dashboard + email ako newsletter). Cart qty indicator na itemu. |
| **Frontend** | Lista, popupovi, toastovi. |
| **Backend** | Wishlist storage (user meta/tablica), stock watch, email. |
| **Kompleksnost** | Visoka |
| **Rizik** | Srednji — sync guest↔login, stock race. |
| **MVP** | Should |
| **Gap** | Nema |

---

### G. Košarica, blagajna, potvrda

![Cart mobile](assets/webstore-analiza/cart-mobile.png)

![Checkout desktop](assets/webstore-analiza/checkout-desktop.png)

#### G1. Košarica

| Feature | Bilješka | Rizik | MVP |
|---------|----------|-------|-----|
| Shipping progress bar | Master component; free shipping prag | Srednji | Must |
| Promo code popup | Success state swap | Srednji | Should |
| Edit variations | Choose Options; hide ako nema varijacija | Visok | Must |
| Clear cart confirm | Popup | Nizak | Must |
| Sticky footer mobile | Uvijek; CTA na checkout | Srednji | Must |
| Courier countdown | Samo radni dan + window 2h + sve na zalihi | Srednji | Later |
| Guest cart callout | Login CTA | Nizak | Should |

#### G2. Checkout

| | |
|--|--|
| **Kako radi** | Login popup na blagajni; create-account checkbox; billing checkbox states; coupon/note components; GLS paketomat field samo kad je odabran; COD disabled za paketomat (+ explain popup); free shipping copy bez precrtanog „Besplatno“ kad nije free; promo credits hide ako nema; Place order: validacija → scroll first error → loading/disable (anti-duplicate) → gateway ili confirmation; exit warning čuva cart ali ne sprema checkout polja (anotacija: return button može sačuvati polja). |
| **Frontend** | Duga forma, popupovi, conditional sections. |
| **Backend** | WC checkout, shipping methods, payment gateways, stock check, account creation, newsletter opt-in. |
| **Kompleksnost** | Vrlo visoka |
| **Rizik** | **Kritičan** — novac, duplicate orders, stock, GDPR, partial payment recovery. |
| **MVP** | Must (WC flow + stil + osnovna dostava/plaćanje); paketomat / saved cards / promo credits **Later** |
| **Gap** | Nema custom UI (WC default) |

#### G3. Order confirmation

| Stanje | Ponašanje | MVP |
|--------|-----------|-----|
| Success | Poruka ovisno o metodi; newsletter ako nije pretplaćen | Must |
| Fail | Retry vraća na checkout s očuvanim podacima | Must |

---

### H. Auth i korisnički račun

![Account desktop](assets/webstore-analiza/account-desktop.png)

| Feature | Ponašanje | Kompl. | Rizik | MVP | Gap |
|---------|-----------|--------|-------|-----|-----|
| Login / Register | Validacija, merge cart/wishlist, redirect previous, toast; obavezni uvjeti | Visoka | Visok | Must | Nema |
| OAuth (Google itd.) | Create-or-login, merge guest | Visoka | Visok | Later | Nema |
| Dashboard | Notifikacije, counters, orange dots za incomplete | Srednja | Nizak | Should | Nema |
| Orders list / single | Reorder merge; Pay (order-pay) za Neuspjelo; Track GLS; IBAN/2D barcode modal za bank transfer | Vrlo visoka | Visok | Must (osnovni pregled); reorder/pay Should | Nema |
| Addresses | Edit + toast; callout | Srednja | Srednji | Must | Nema |
| Saved cards | Tokenizacija gatewayom; default; delete confirm | Vrlo visoka | Kritičan (PCI via gateway) | Later | Nema |
| Promotions / rewards | Krediti za recenzije; copy sync s pravilima | Visoka | Srednji | Later | Nema |
| Account details | Profile + password + newsletter | Srednja | Srednji | Must | Nema |

---

### I. Sadržaj i support

| Feature | Bilješka | MVP | Gap |
|---------|----------|-----|-----|
| Text Content Page | Template za legal/info; „could be done last“ | Later | Nema |
| About / Contact | Forme s validacijom + toast; prefill ako logged-in | Should (Contact) | Nema |
| Suggestions | Dizajnerski comment: možda nepotrebna stranica | Later | Nema |
| Support Hub | iHerb-like help search | Later | Nema |
| 404 | Povratak na homepage | Must (minimal) | Nema |

---

## 7. Matrica rizika × MVP

```mermaid
quadrantChart
  title Rizik vs nuznost za MVP
  x-axis Nize_MVP --> Vise_MVP
  y-axis Nizi_rizik --> Visi_rizik
  quadrant-1 Prioritet_stabilizacije
  quadrant-2 Kasnije_pazljivo
  quadrant-3 Brzi_dobici
  quadrant-4 Odgoditi
  Checkout: [0.88, 0.95]
  Facet_filteri: [0.78, 0.88]
  Omnibus_cijene: [0.85, 0.80]
  PDP_varijacije: [0.82, 0.75]
  Global_search: [0.70, 0.72]
  Product_card: [0.80, 0.55]
  Header_shell: [0.75, 0.40]
  Wishlist: [0.45, 0.45]
  OAuth_saved_cards: [0.25, 0.85]
  AI_summary_FBT: [0.20, 0.35]
  Support_CMS: [0.25, 0.20]
  Kupuj_po_kategoriji: [0.15, 0.15]
```

### Sažeta tablica prioriteta

| Prioritet | Featurei |
|-----------|----------|
| P0 Must + kritičan/visok rizik | Checkout (stylirani WC), Omnibus na kartici/PDP, PDP varijacije+ATC, PLP smanjeni filteri, place order anti-duplicate |
| P1 Must / Should | Header+badge, product card UI, homepage hero+rows, search results, login/register, orders/addresses, cart sticky+shipping bar |
| P2 Should | Wishlist, ETA, reviews, promo code UX, mega menu full |
| P3 Later | OAuth, saved cards, rewards, AI summary, FBT, live viewers, paketomat, Support Hub search, Kupuj po kategoriji |

---

## 8. MVP vs Phase 2

```mermaid
flowchart TB
  subgraph mvp [MVP]
    M1[Header + cart badge + osnovni nav]
    M2[Homepage hero + 1-2 product rowa]
    M3[Product card + Omnibus]
    M4[PLP: stock sale cat brand cijena sort]
    M5[PDP: galerija varijacije ATC sticky cijene]
    M6[Cart + Checkout WC stil + confirmation]
    M7[Login register orders addresses]
  end

  subgraph phase2 [Phase 2+]
    P1[Full facet set + histogram + filter search]
    P2[Typeahead scoped search]
    P3[Wishlist sync + back-in-stock]
    P4[GLS paketomat + COD rules]
    P5[Saved cards OAuth rewards]
    P6[AI summary FBT viewers]
    P7[Support Hub + CMS polish]
  end

  mvp --> phase2
```

---

## 9. Gap prema trenutnom kodu

| Područje | Stanje |
|----------|--------|
| Tema shop predlošci (`woocommerce/`) | Nema |
| AJAX / facet katalog | Nema |
| Wishlist / mini-cart UI | Nema |
| Custom checkout UX | Nema |
| Account redesign | Nema |
| Omnibus / bazna / jedinična cijena | **Postoji** — `farmaceut-cjenik` |
| Javni CSV cjenik | **Postoji** — rute `/cjenici` |
| Varijacije price HTML hook | **Postoji** — djelomično na single |

**Napomena (cijene vs. Figma):** plugin danas Omnibus prikazuje kao **prekriženu referencu u `price_html`**, a baznu/jediničnu ispod na PDP-u; grid nema jediničnu. Figma kartica koristi **odvojene tekstualne retke** („Najniža…“, „Cijena [datum]…“) ispod aktivne cijene. Za MVP treba uskladiti **vizual s dizajnom**, ali zadržati postojeću poslovnu/regulatornu logiku plugina (ne reinventi izračun).

**Implikacija:** MVP je uglavnom **nova prezentacijska/tema + mogući `farmaceut-*` moduli za search/filter/wishlist**, uz strogo očuvanje cjenik plugina i WC checkout jezgre.

---

## 10. Preporučeni redoslijed implementacije

1. **Design system u temi** — tokeni, gumbi, popup/toast, header shell.  
2. **Product card + Omnibus usklađenje** s `farmaceut-cjenik`.  
3. **PDP** (varijacije, sticky ATC, stock).  
4. **PLP MVP filteri** + URL state.  
5. **Cart/Checkout styling** na WC hookovima (bez reinventa payment flowa).  
6. **Auth + account osnovno**.  
7. **Search typeahead / full facets / wishlist** kao Phase 2.  
8. **Checkout advanced** (paketomat, credits, saved cards) tek uz gateway stabilan.

---

## 11. Testiranje (smjernice)

| Područje | Tip testa | Zašto |
|----------|-----------|-------|
| Omnibus / cijene | Unit + integracija | Već postoji; ne regresirati |
| Facet query / sort | Integracija | Performanse i točnost countova |
| add_to_cart / variation stock | Integracija | Race i OOS |
| Checkout place_order | Integracija (+ kasnije E2E) | Duplicate order, gateway redirect |
| Wishlist merge guest→user | Integracija | Gubitak podataka |
| Pure CSS / copy | Bez autom. testova | Nizak rizik |

---

## 12. Izvori

- Figma canvas `Design - Webstore` (`0:1`) — Note/Button/Link Details anotacije  
- Lokalni screenshotovi: [`docs/assets/webstore-analiza/`](assets/webstore-analiza/)  
- Kod: [`wp-content/themes/farmaceut/`](../wp-content/themes/farmaceut/), [`wp-content/plugins/farmaceut-cjenik/`](../wp-content/plugins/farmaceut-cjenik/)

---

*Dokument je analiza kompleksnosti i planiranja, ne specifikacija implementacije po ticketima.*
