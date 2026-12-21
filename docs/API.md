# Setprofielen: de API (voor AX25Chat, Noodnet, WeSC)

Adres: `https://ied.nl/wp-json/setprofielen/v1/` (zonder mooie permalinks: `https://ied.nl/?rest_route=/setprofielen/v1/`).
Alles is JSON. Lezen mag iedereen; meldingen alleen van programma's die op *Setprofielen → Instellingen* staan.

## GET /alle

Alle sets met hun USB-kenmerken en de **bevestigde en goedgekeurde** profielen. Bedoeld om op te slaan (cache) en als
momentopname mee te leveren met een release.

- Antwoord met een `ETag` (bijv. `"sp-23"`). Stuur die bij de volgende keer mee als `If-None-Match`: is er niets
  veranderd, dan komt er `304` zonder inhoud.
- `Cache-Control: public, max-age=300`.
- Stuur voor de telling (tabblad *Gebruik*) deze koppen mee; allemaal mogen ze ontbreken:

  | Kop | Voorbeeld |
  |---|---|
  | `X-Setprofielen-Programma` | `AX25Chat/win-v0.33` (programma/versie) |
  | `X-Setprofielen-Platform` | `pi`, `linux` of `windows` |
  | `X-Setprofielen-Installatie` | een willekeurig nummer dat het programma één keer maakt en bewaart (8-64 tekens) |

  Laat de gebruiker weten dat dit nummer meegaat; het zegt niets over wie hij is.

```json
{
  "formaat": 1, "versie": 23, "bijgewerkt": "2026-12-09T09:45:00Z", "bron": "https://ied.nl/",
  "sets": [
    {"id": 1, "merk": "Icom", "model": "IC-9700", "hamlib_model": 3081, "yaesu_id": [], "alleen_hf": false,
     "geen_hf": true, "tips": "MENU > SET > Connectors > ...",
     "controles": "1A050116 | DATA MOD | 3 | 0=MIC ... | | ...",
     "usb": [{"vid_pid": "10c4:ea60", "naam": "IC-9700"}],
     "profielen": [
       {"id": 1, "platform": "alle", "cat_model": 3081, "cat_baud": 115200, "cat_handshake": "", "ptt_methode": "CAT",
        "ptt_letter": "", "cat_mode": "PKTFM", "modem": "1200", "txdelay_ms": 0, "geluid": "USB Audio CODEC",
        "hamlib_min": "", "status": "goedgekeurd", "werkt": 0, "mislukt": 0, "notitie": "..."}
     ]}
  ]
}
```

Hoe een programma een set bij een USB-apparaat zoekt (zelfde regel als de server):

- Een USB-kenmerk met een naam (`10c4:ea60` + `IC-9700`) past als VID:PID gelijk is **en** de naam in de
  apparaatnaam staat (hoofdletters en streepjes doen niet mee).
- Zonder naam (`10c4:ea70`) past hij op elk apparaat met die VID:PID.
- Antwoordt een Yaesu op `ID;` met een nummer uit `yaesu_id`, dan is het precies die set.

## GET /profielen

Profielen voor één station, beste eerst.

| Parameter | Voorbeeld | |
|---|---|---|
| `usb` | `10c4:ea70 Silicon Labs CP2105` | VID:PID en naam van een serieel USB-apparaat; meerdere met `\|` of als `usb[]=` |
| `yaesu_id` | `0462` | antwoord op `ID;` (maakt het precies) |
| `model` | `1037` | Hamlib-model (bijv. als de gebruiker zelf een set kiest) |
| `platform` | `pi`, `linux`, `windows` | eigen platform eerst; een Pi krijgt ook `linux` |
| `hamlib` | `4.7.2` | profielen met een hogere `hamlib_min` vallen weg |
| `ook_nieuw` | `1` | ook nog niet bevestigde profielen (achteraan) |

Minstens één van `usb`, `yaesu_id`, `model` is nodig. Antwoord: `{"versie", "profielen": [... met "set" en
"gevonden_via"], "sets_zonder_profiel": [... sets die passen maar geen profiel hebben, met hun tips]}`.

Volgorde: goedgekeurd, dan bevestigd, dan nieuw; daarbinnen eerst precies het eigen platform, dan meer *werkt* en
minder *mislukt*.

## GET /sets

Alle sets met een merk, voor een keuzelijst: `{"versie", "sets": [{id, merk, model, hamlib_model, yaesu_id, alleen_hf, geen_hf, tips, controles}]}`. Het formaat van `controles` staat in BEHEER.md.

## POST /melding

Na een test: dit profiel werkte, of niet. Alleen sturen **met toestemming van de gebruiker**, en laat vooraf zien
wat er verstuurd wordt.

```json
{
  "installatie": "3f9c2b7e6a1d4c0e9b8a7f6e5d4c3b2a",
  "programma": "AX25Chat", "versie": "win-v0.31", "platform": "windows", "hamlib": "4.7.2",
  "usb": "10c4:ea70 Silicon Labs CP2105 Dual USB to UART Bridge Controller",
  "yaesu_id": "0462",
  "profiel": {"cat_model": 1037, "cat_baud": 38400, "cat_handshake": "", "ptt_methode": "CAT", "ptt_letter": "",
              "cat_mode": "PKTUSB", "modem": "300", "txdelay_ms": 300, "geluid": "USB Audio CODEC"},
  "uitkomst": "werkt"
}
```

| Veld | Regel |
|---|---|
| `installatie` | Willekeurig nummer dat het programma één keer maakt en bewaart (8-64 tekens, letters, cijfers, `-`). Geen roepnaam of computernaam. |
| `programma` | Een van de programma's op *Instellingen* (standaard `AX25Chat`, `Noodnet`, `WeSC`) |
| `platform` | `pi`, `linux` of `windows` |
| `usb` | Alleen de USB-chip van de **CAT-poort** (niet de geluidskaart: die is bij veel merken gelijk) |
| `profiel.cat_baud` | 1200, 2400, 4800, 9600, 19200, 38400, 57600 of 115200 |
| `profiel.cat_handshake` | `""` (standaard van het model) of `"geen"` (geen handshake, RTS aan) |
| `profiel.ptt_methode` | `CAT`, `RTS`, `DTR` of `VOX`; `ptt_letter` `A`/`B` bij een set met twee USB-poorten |
| `profiel.cat_mode` | `""`, `PKTFM`, `PKTUSB`, `PKTLSB` of `FM` |
| `profiel.modem` | `""`, `auto`, `300`, `1200` of `9600` |
| `uitkomst` | `werkt` of `mislukt` |

**Set zonder CAT** (vanaf v0.4.0; bijv. een UV-5R met een DigiRig): `profiel.cat_model` `0`, `profiel.aansluiting`
`digirig`, `geluidskaart` (losse USB-geluidskaart, VOX) of `anders`, en `ptt_methode` `RTS`, `DTR` of `VOX`.
`cat_baud` en `cat_handshake` doen dan niet mee. Zeg welke set het is met `set_id` (een `id` uit `/sets`) of
`set_naam` (vrij ingetypt, bijv. `Baofeng UV-5R`; gezocht op merk + model of alleen model). Een onbekende naam wordt
een nieuwe set zonder merk; die komt pas in `/sets` als de beheerder hem een merk geeft. `usb` is dan de chip van de
DigiRig en wordt **niet** aan de set gekoppeld. In `/alle` hebben zulke profielen `cat_model` 0 en een `aansluiting`.

Antwoord: `{"ok": true, "profiel_id": 9, "status": "nieuw", "uitleg": "..."}`. Fout: status 400 met
`{"ok": false, "fout": "..."}`; te veel meldingen: 429.

Een nieuwe combinatie wordt een profiel met status *nieuw*; dezelfde combinatie van een ander station telt mee.
Staan dezelfde instellingen er al voor `alle` platforms, of met een `hamlib_min` (bijv. uit de startvulling), dan telt
de melding daar mee en komt er geen tweede profiel voor alleen dit platform. `txdelay_ms` en `geluid` tellen niet mee
bij het vergelijken.
Een `mislukt` voor een combinatie die nog niet bestaat, wordt niet bewaard.

## POST /probleem

De knop *Probleem melden* in AX25Chat (Status → Probleem melden). De server mailt de melding meteen door naar het
adres op *Setprofielen → Instellingen* (leeg = het beheerdersadres van WordPress), met de logboeken als bijlage
(`ax25chat-probleem-<roepnaam>-<datum>.txt`). Er wordt niets bewaard.

```json
{"installatie": "3f2a...", "programma": "AX25Chat", "versie": "win-v0.76", "platform": "windows",
 "roepnaam": "PD3PAM", "contact": "iemand@voorbeeld.nl",
 "omschrijving": "Na wisselen van 2 m naar 20 m zendt hij niet meer.",
 "bijlage": "AX25Chat probleemmelding ...\n==== Logboek Direwolf ... ===="}
```

- `contact` mag leeg; anders wordt het de *Reply-To* van de mail, zodat je met Beantwoorden de gebruiker mailt.
- `omschrijving` 5 tot 4000 tekens; `bijlage` platte tekst, hoogstens 300 kB (groter: 413).
- Daglimiet per IP-adres (dezelfde als bij `/melding`) en hoogstens 40 probleemmeldingen per dag in totaal: 429.
- Kan WordPress niet mailen: 502. Het programma zegt dan dat de gebruiker de melding als bestand kan opslaan.

Antwoord: `{"ok": true, "uitleg": "Dank je, je melding is verstuurd naar de maker."}`.
