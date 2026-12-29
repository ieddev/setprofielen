# Setprofielen

Gedeelde lijst met **werkende instellingen per transceiver** voor *Zoek mijn set* in
[AX25Chat](https://github.com/ieddev/AX25Chat), [Noodnet](https://github.com/ieddev/noodnet) en WeSC.

Elke nieuwe set kostte tot nu toe een nieuwe release: een model erbij, een snelheid, een uitzondering voor de
handshake. Met setprofielen wordt dat **data** in plaats van code. Een WordPress-plugin op ied.nl bewaart per set de
combinatie die bij een echte gebruiker werkte (Hamlib-model, CAT-snelheid, handshake, PTT-methode en -poort, mode,
modem, geluidskaart) met de menu-instellingen op de set als tips. De programma's halen die lijst op en proberen die
profielen als eerste. Na een geslaagde test kan een gebruiker, met toestemming en anoniem, zijn werkende
combinatie terugsturen.

## Inhoud

| Map | Wat |
|---|---|
| `plugin/setprofielen/` | De WordPress-plugin: tabellen, API (`/wp-json/setprofielen/v1/`), beheerpagina in wp-admin, startvulling, shortcodes `[setprofielen]`, `[setprofielen_instellingen]` en `[setprofielen_deelnemers]` voor openbare lijsten |
| `docs/` | [BEHEER.md](docs/BEHEER.md): installeren en beheren · [API.md](docs/API.md): de API voor de programma's |
| `tests/` | `test_setprofielen.py`: test de API tegen een test-WordPress |
| `.github/workflows/` | `plugin.yml`: controle, test tegen WordPress, zip en release |

## Installeren

Download `setprofielen.zip` bij de nieuwste [release](https://github.com/ieddev/setprofielen/releases) en upload hem in
WordPress via **Plugins → Nieuwe plugin → Plugin uploaden**. Daarna werkt de plugin zichzelf bij via
**Dashboard → Updates** (vanaf 0.8.0). Zie [docs/BEHEER.md](docs/BEHEER.md).

Een nieuwe release gaat vanzelf: verhoog `Version:` (en `SETPROFIELEN_VERSIE`) in
`plugin/setprofielen/setprofielen.php`; na de merge naar main maakt GitHub Actions tag `vX.Y.Z` met de zip.

## Programma's

| Programma | Stand |
|---|---|
| AX25Chat | Ophalen, Zoek mijn set probeert profielen eerst, sets zonder CAT, delen na een test (vanaf win-v0.40) |
| Noodnet | Ophalen (momentopname meegeleverd, werkt offline) en Zoek mijn set probeert profielen eerst, met de tips van de set; anoniem delen na een klik, ook sets zonder CAT (DigiRig, geluidskaart, PTT-kabel) |
| WeSC (wesc.ied.nl) | Later |

Een nieuw programma: zet de naam bij *Setprofielen → Instellingen → Programma's* en volg [docs/API.md](docs/API.md).

## Licentie

EUPL-1.2. Makers: Gert de Haan (PD3PAM) en Claude.AI.
