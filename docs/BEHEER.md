# Setprofielen: installeren en beheren

Een gedeelde lijst met **werkende instellingen per transceiver** voor *Zoek mijn set* in AX25Chat, Noodnet en WeSC:
Hamlib-model, CAT-snelheid, handshake, PTT-methode en -poort, mode, modem en geluidskaart. Zo hoeft een nieuwe set
geen nieuwe release meer te kosten: het wordt een regel in de database.

## Installeren

1. Download `setprofielen.zip` bij de nieuwste release op GitHub (of maak hem zelf: zip de map `plugin/setprofielen/`,
   met de map zelf in de zip).
2. WordPress → **Plugins → Nieuwe plugin → Plugin uploaden** → kies de zip → **Nu installeren** → **Activeren**.
3. Links in het menu staat nu **Setprofielen**. De sets die AX25Chat al kent staan er meteen in, met de geteste
   profielen (IC-9700, IC-7300, FT-991A) en een nog niet getest profiel voor de FTX-1.
4. Controleer of de API werkt: open `https://ied.nl/wp-json/setprofielen/v1/alle` in de browser. Je ziet dan JSON.
   Krijg je een foutmelding, kijk dan of een beveiligingsplugin de REST-API voor bezoekers dichtzet en laat
   `setprofielen/v1` toe.

Nodig: WordPress 6.4 of nieuwer, PHP 8.1 of nieuwer, MySQL of MariaDB.

**Bijwerken** (vanaf versie 0.8.0): de plugin kijkt zelf op GitHub of er een nieuwere release is. Een nieuwe versie
verschijnt dan gewoon in wp-admin bij **Dashboard → Updates** en bij **Plugins**, met de knop **Nu bijwerken**. Wil je
niet wachten: **Dashboard → Updates → Opnieuw controleren**. Onder **Plugins** kun je bij Setprofielen ook
**Automatische updates inschakelen**. De gegevens blijven staan, en de map blijft `setprofielen` heten.

WordPress controleert twee keer per dag; de plugin vraagt de nieuwste release hoogstens eens per 6 uur op bij
`api.github.com` (zonder inlog, er wordt niets van de site meegestuurd).

Heb je een versie ouder dan 0.8.0, upload dan 0.8.0 nog één keer met de hand: **Plugins → Nieuwe plugin → Plugin
uploaden** → `setprofielen.zip`; WordPress vraagt of hij de bestaande plugin mag vervangen. Daarna gaat het vanzelf.

**Had je de eerste versie (*AX25Chat Setprofielen*, map `ax25chat-setprofielen`) al geïnstalleerd?** Zet die uit en
verwijder hem, en installeer daarna `setprofielen.zip`. Verwijderen haalt de tabellen niet weg: wat erin stond blijft
bewaard en de nieuwe plugin gebruikt het gewoon.

### Eigen database (mag, hoeft niet)

Standaard staan de tabellen in de database van WordPress (`wp_setprofielen_sets` enzovoort). Dan zitten ze in de
gewone back-up van de site. Wil je ze liever in een eigen database (bijvoorbeeld de vrije MySQL-database in Plesk):

1. Maak in Plesk de database en een gebruiker aan.
2. Zet in `wp-config.php`, boven de regel `/* That's all, stop editing! */`:

   ```php
   define('SETPROFIELEN_DB_NAAM', 'naam_van_de_database');
   define('SETPROFIELEN_DB_GEBRUIKER', 'gebruiker');
   define('SETPROFIELEN_DB_WACHTWOORD', 'wachtwoord');
   // define('SETPROFIELEN_DB_HOST', 'localhost');   // alleen als de database op een andere host staat
   ```

3. Open een pagina van wp-admin: de plugin maakt de tabellen in die database en vult ze. Op
   **Setprofielen → Instellingen** staat welke database hij gebruikt.

Doe dit vóórdat er meldingen binnenkomen: wat al in de andere database staat, verhuist niet vanzelf mee (gebruik
dan Exporteren en Importeren).

## Beheer

**Setprofielen → Profielen.** Alle profielen, gesorteerd op set: de profielen van dezelfde set staan bij elkaar, met
een lijntje tussen de sets. Klik op een kolomkop (#, Set, Platform, Hamlib-model, Status, Werkt / mislukt) om daarop te
sorteren; nog een keer klikken draait de volgorde om. Op *Status* sorteren zet de nieuwe bovenaan; *Toon: nieuw* laat
alleen de nieuwe zien. Het bolletje in het menu telt de nieuwe.

| Status | Betekenis | Krijgen de programma's hem? |
|---|---|---|
| nieuw | Binnengekomen via een melding, nog niet bevestigd | Nee (alleen als een programma er speciaal om vraagt) |
| bevestigd | Vanzelf: genoeg verschillende stations meldden dat het werkt (standaard 2) | Ja |
| goedgekeurd | Door jou goedgekeurd (of zelf ingevoerd) | Ja, en gaat voor |
| afgekeurd | Door jou afgekeurd | Nee |

**Let op: geluidskaart lijkt niet van de set** (vanaf v0.6.0). Staat bij een profiel als geluidskaart iets dat
geen set is, zoals *DisplayLink Audio* (dock of USB-scherm), HDMI/DisplayPort, een webcam of een headset (of bij
een set met CAT de ingebouwde Realtek / High Definition Audio van de PC), dan wordt het profiel niet weggegooid
maar gemarkeerd: geel in de lijst met die tekst onder *Geluid*, in het bewerkscherm en in de mail. Zo'n profiel
wordt **niet vanzelf bevestigd**, ook niet na genoeg meldingen: jij beslist met *Goedkeuren* of *Afkeuren*.
Aanleiding: een IC-705-profiel met *2- DisplayLink Audio* (10-12-2026).

- **Voor** (vanaf v0.13.0): Packet, FT8 / data of SSTV. AX25Chat krijgt alleen de profielen voor Packet; meldingen van RigReady
  komen binnen als FT8 / data of SSTV en tellen niet mee voor Packet.
  - *FT8 / data* is ook voor JS8, Hell, PSK, RTTY en KOGGE: die gebruiken op de set dezelfde menu's en dezelfde
    mode als FT8. Daarom delen ze één profiel, en tellen hun meldingen samen.
  - Eronder staat klein met welke programma's het werkte, bijvoorbeeld *KOGGE Chat, WSJT-X* (vanaf v0.14.0). Dat komt
    uit de meldingen; bij een profiel dat je zelf invoerde staat er niets. Meldt één station twee programma's, dan
    blijven ze allebei staan, maar het telt als één melding. Vóór v0.14.0 bleef alleen het laatste programma bewaard.
- **Goedkeuren / Afkeuren / Bewerken / Kopiëren / Verwijderen** staan achter elk profiel.
- **Kopiëren** (vanaf v0.16.0) opent een nieuw profiel, vooraf ingevuld met de gegevens van het bestaande. Handig als een set
  voor Packet en voor SSTV werkt: dat zijn twee profielen. Klik achter het Packet-profiel op *Kopiëren*, zet *Voor* op SSTV en
  sla op. Het bestaande profiel verandert niet. De notitie komt niet mee en de status staat op *goedgekeurd*. *Modem* en
  *TXDELAY* zijn alleen voor Packet; bij SSTV en FT8 / data worden ze bij het opslaan leeggemaakt.
- Een rode regel met *vaak mislukt*: minstens 3 meldingen *werkte niet* en meer mislukt dan werkt. Kijk of het
  profiel nog klopt.
- **Platform**: `alle`, `linux` (geldt ook voor de Pi), `pi` of `windows`. Bijvoorbeeld de IC-9700: op elk platform
  PTT via CAT, en op Windows daarnaast PTT via RTS op poort B.
- **Hamlib vanaf**: voor sets die pas in een nieuwe Hamlib zitten (FTX-1: 4.7). Een programma met een oudere Hamlib
  krijgt dat profiel niet.
- **Sets zonder CAT** (vanaf v0.4.0), bijv. een UV-5R of GM-340 met een DigiRig: Hamlib-model **0** en een
  **Aansluiting** (DigiRig, losse USB-geluidskaart of andere interface). Zo'n profiel geeft TXDELAY, modem en de tips
  van de set. Typt een gebruiker een set in die er nog niet is, dan komt er een set zonder merk bij (*Sets*, merk —);
  geef hem een merk en model, dan staat hij voortaan in de keuzelijst van de programma's.
- Bij het bijwerken van de plugin komen nieuwe sets uit de startvulling erbij (v0.4.0: Baofeng UV-5R en Motorola
  GM-340, met hun DigiRig-profiel; v0.11.0: Yaesu FTM-200D met DigiRig-profiel, en FTM-300D, FTM-400D en FTM-500D
  zonder profiel, nog niet getest; v0.19.0: Yaesu FT-710, en v0.20.0: Yaesu FTDX101D en FTDX101MP, met de menu's voor FT8 / data en SSTV; v0.22.0: de menu's van de Yaesu FT-818 en FT-817, ook voor Packet; v0.24.0: Icom IC-7610, en v0.26.0: Icom IC-7300MK2, met de menu's voor FT8 / data; v0.27.0: de menu's van de Yaesu FT-857, ook voor Packet, en voor SSTV in FM ook die van de FT-897 en FT-897D). Wat je zelf hebt aangepast of verwijderd, blijft zoals het is.
  Heb je een set al zelf gemaakt uit een melding, zoals de FT-710 of de FTDX101MP (Hamlib-model 1044), en hem een merk gegeven, dan krijgt die set de menu's; er komt geen tweede bij. Vanaf v0.24.0 gaat dat ook goed als hij nog *Hamlib-model …* heet, zonder merk: dan krijgt hij merk en naam vanzelf. Staat er al een
  ingetypte set zonder merk met dezelfde naam (bijv. *— FTM-200D*), dan staat hij er daarna twee keer: gooi de
  ingetypte weg (meldingen bij die set tellen dan niet meer mee).

**Setprofielen → Sets.** Merk, model, Hamlib-nummer, Yaesu-ID (antwoord op `ID;`), banden, USB-kenmerken en
**tips** (menu-instellingen op de set; de programma's laten die zien bij het voorstel van Zoek mijn set).

- USB-kenmerken: één per regel, `VID:PID` en eventueel een stukje van de naam. `10c4:ea60 IC-9700` past alleen als
  *IC-9700* in de USB-naam staat (alle Icoms hebben dezelfde chip). `10c4:ea70` zonder naam past op elke Yaesu met
  een CP2105; het Yaesu-ID maakt het daarna precies.
- Komt er een melding met een Hamlib-model dat nog niet in de lijst staat, dan maakt de plugin een set
  *Hamlib-model 1234* zonder merk. Geef hem een merk en naam; tot dan staat hij niet in de keuzelijst.
- **Controles** (vanaf v0.9.0): menu-instellingen die AX25Chat via CAT uitleest en controleert na Zoek mijn set en
  met de knop *Set controleren*. Alleen lezen: de set wordt nooit veranderd. Zo kun je een nieuwe controle of een
  andere set toevoegen zonder nieuwe versie van AX25Chat. Eén controle per regel:

  `opdracht | naam | goed | waarden | als | uitleg`

  | Veld | Wat | Voorbeeld |
  |---|---|---|
  | opdracht | Yaesu/Kenwood: de CAT-opdracht zonder `;`. Icom: de CI-V-opdracht in hex, zonder `FE FE`, adres en `FD` | `EX075`, `1A050116` |
  | naam | zoals in het menu van de set | `FM OUT LEVEL` |
  | goed | leeg = alleen laten zien; één waarde, een keuze, een bereik, of bij Icom-niveaus (0–255) een bereik in procent | `2`, `1,2`, `55-70`, `20-80%` |
  | waarden | namen bij de getallen (met spaties ertussen) | `1=DATA 2=USB` |
  | als | alleen controleren als het past: `mode=FM` of `mode=DATA` (de mode die AX25Chat gebruikt), `ptt=CAT/RTS/DTR/VOX`, `modem=300/1200/9600/auto`, `systeem=pi/linux/windows`. Meer keuzes met een komma, meer voorwaarden met een spatie | `mode=FM ptt=RTS` |
  | uitleg | wat de gebruiker moet doen als het niet goed staat | `Menu 075 FM OUT LEVEL op 55 tot 70.` |

  Voorbeelden uit de startvulling:

  ```
  EX075 | FM OUT LEVEL | 55-70 | | mode=FM | Menu 075 FM OUT LEVEL op 55 tot 70.
  1A050120 | USB SEND | 0 | 0=OFF 1=USB(A) DTR 2=USB(A) RTS 3=USB(B) DTR 4=USB(B) RTS | ptt=CAT | USB SEND op OFF.
  ```

  Regels die met `#` beginnen zijn commentaar. Een regel die niet klopt, krijgt bij opslaan `# fout: ...` ervoor en
  doet niet mee. Waarden bij Icom zijn de BCD-getallen uit de CI-V-handleiding (`0128` = 128, als procent 50%).
  De startvulling heeft controles voor de FT-991/991A, IC-9700 en IC-7300 (uit de CAT-handleidingen; bij de FT-991A
  072/077 zoals de echte set antwoordt: 0=DATA 1=USB, de handleiding zegt 1/2). Bij het
  bijwerken van de plugin krijgen sets met een leeg veld *Controles* die vanzelf; wat je zelf invulde blijft staan.

**Setprofielen → Menu's** (vanaf v0.13.0). Wat RigReady per set laat zien en controleert, apart voor FT8, SSTV en Packet.
RigReady haalt een wijziging op bij de volgende keer zoeken; er is geen nieuwe versie van RigReady voor nodig.

- De tabel telt per set de menu's en hoeveel er zijn *nagekeken*. Klik op een vakje om ze te bekijken, te wijzigen of er een
  toe te voegen.
- **Nagekeken op een echte set**: zet dit vinkje pas als iemand de waarde die RigReady leest heeft vergeleken met het scherm
  van zijn set. Een handleiding kan fout zijn: bij de FT-991A klopten 072 en 077 niet. Zonder vinkje zegt RigReady erbij dat
  het uit de handleiding komt.
- **Opdracht**: `EX070` (Yaesu) of `1A050116` (Icom). Er zijn alleen opdrachten mogelijk die lezen. Leeg = de computer kan het
  menu niet uitlezen; zet dan bij *Goed* wat er op de set moet staan, bijv. `USER-U`.
- **Goed**: `1` (één waarde), `1,2` (mag allebei), `20-80` (bereik; bij Icom in procent) of leeg (alleen laten zien).
- **Waarden**: één per regel, bijv. `0=MIC`.
- **Alleen vanaf MHz**: voor menu's die pas bij FM tellen, bijv. `28`. **Vanaf firmware**: alleen invullen als oudere firmware
  dit menu niet heeft.
- **Uitleg**: Nederlands, Engels en Duits. Mist er een, dan toont RigReady een andere taal.
- Bij *FT8* staan de menu's voor geluid via DATA-USB. Bij *SSTV* en *Packet* alleen wat er voor FM bij komt.
- De plugin komt met menu's voor de IC-7300, IC-7610, IC-9700 en FT-991/991A, voor de FTM-200D en UV-5R (zonder CAT), en uit de
  handleiding voor de IC-7300MK2, FTX-1, FTDX3000, FT-817, FT-857 en FT-897/897D. Wat je zelf opslaat, blijft bij het bijwerken staan.
- Dit staat los van *Controles* bij *Sets*: die zijn voor AX25Chat.

**Setprofielen → Meldingen.** De laatste 200 meldingen: welk profiel, werkt of mislukt, programma en versie,
platform, Hamlib-versie en de USB-chip van de CAT-poort. Geen roepnaam (die staat, als iemand hem invulde, apart bij *Deelnemers*) en geen IP-adres. *Station* is een
versleuteld nummer, zodat je ziet of twee meldingen van hetzelfde station komen.

- **Menu's** (vanaf v0.17.0 leesbaar): de standen die RigReady bij dat station uitlas, met de naam van het menu. Wat anders
  staat dan het advies op het tabblad *Menu's*, staat bovenaan in **oranje**, bijvoorbeeld *070 DATA IN SELECT: MIC, advies REAR*.
  *(uit de handleiding)* betekent dat het advies nog niet op een echte set is nagekeken.
- Menu's zonder vaste goede waarde, zoals het geluidsniveau 073 van de FT-991A, worden nooit oranje.
- Menu's met *Alleen vanaf MHz* tellen alleen bij FM. Zond de set niet in FM, dan staat er *telt alleen bij FM* achter en
  wordt het menu niet oranje (vanaf v0.19.0). Bijvoorbeeld 074 FM MIC SELECT op MIC bij SSTV in USB-data. In de mail heet
  dat *Telt niet*. Is de mode niet gemeld, dan wordt het wel oranje.
- Een afwijking verandert niets vanzelf: de melding telt gewoon mee en het advies blijft staan. Eén afwijking zegt weinig; het
  station zond toch met vermogen. Wijken meerdere stations op dezelfde manier af, kijk dan of het advies klopt.
- Er wordt vergeleken met het advies van nu. Pas je het aan, dan verandert ook wat er bij oude meldingen oranje is.
- In de mail bij een nieuw profiel staat zo'n menu achter *Wijkt af*.

**Setprofielen → Deelnemers** (vanaf v0.23.0). Wie in RigReady een set deelt, mag daar zijn roepnaam bij invullen om op de
deelnemerslijst op de website te komen. Je krijgt dan een mail, en de regel staat hier geel bovenaan.

- *Goedkeuren*: de roepnaam staat met die set op de website. Zonder jouw goedkeuring komt er niets op, want iedereen kan
  andermans roepnaam intypen. Er staat een link naar qrz.com bij om hem na te kijken.
- *Afkeuren*: hij komt er niet op, ook niet als dezelfde roepnaam met dezelfde set nog eens binnenkomt.
- *Verwijderen*: als iemand van de lijst af wil. Doe dat bij elke regel met zijn roepnaam.
- *Zelf toevoegen*: roepnaam en set kiezen; dat staat meteen op de website. Doe dat alleen als diegene dat goedvindt.
- Elke set is een eigen regel. Iemand met drie sets keur je dus drie keer goed; op de website staan ze bij elkaar.

**Setprofielen → Gebruik.** Hoe vaak de lijst wordt opgehaald, anoniem geteld:

- Bovenaan het aantal installaties in totaal, actief in de laatste 30 dagen en nieuw in de laatste 30 dagen.
- *Per programma*: hoeveel installaties per programma en platform (Pi, Linux, Windows).
- *Laatste 30 dagen*, per dag: hoe vaak de lijst echt is opgehaald, hoe vaak een programma hoorde dat er niets nieuws
  was (*al bij*), hoeveel verschillende stations er vroegen en hoeveel daarvan voor het eerst.

Een installatie is een willekeurig nummer dat het programma één keer maakt (AX25Chat vanaf win-v0.33). Programma's
zonder dat nummer tellen alleen mee bij *Lijst opgehaald*, onder *anders* als ze zich niet bekendmaken.

**Setprofielen → Importeren / exporteren.**

- *JSON downloaden*: alles behalve afgekeurde profielen, met de menu's. FT8- en SSTV-profielen staan apart in
  `profielen_toepassing`, zodat een programma dat alleen packet kent ze niet gebruikt. Goed als reservekopie, en als momentopname die met een
  release van een programma meegaat (zodat een Pi zonder internet ook de lijst heeft).
- *Importeren*: plak JSON in hetzelfde formaat. Staan er menu's in (`"menus": {"ft8": {"checks": [...]}}`), dan vervangen die
  wat er voor die set en toepassing stond. Handig als een gebruiker een zoeklog mailt: Claude maakt er een
  profiel van en jij plakt het hier. Een profiel zonder status wordt *goedgekeurd*; een profiel dat al bestaat
  wordt overgeslagen. Voorbeeld:

  ```json
  {"sets": [{"merk": "Yaesu", "model": "FTDX3000", "hamlib_model": 1037,
    "profielen": [{"platform": "windows", "cat_model": 1037, "cat_baud": 38400, "ptt_methode": "CAT",
                   "cat_mode": "PKTUSB", "modem": "300", "notitie": "uit zoeklog december"}]}]}
  ```

**Setprofielen → Instellingen.**

- *Bevestigd na*: na hoeveel verschillende stations een profiel vanzelf *bevestigd* wordt (standaard 2).
- *Daglimiet*: hoeveel meldingen één IP-adres per dag mag sturen (standaard 20).
- *Mail*: een mail naar het beheerdersadres van WordPress (Instellingen → Algemeen) bij elk nieuw profiel, met de
  set, de instellingen en van welk programma het kwam. Standaard aan. Je hoeft niets met de mail te doen: na genoeg
  stations wordt het profiel vanzelf bevestigd; vertrouw je het niet, keur het dan af.
  Vanaf v0.28.0 gaat de mail pas weg nadat het programma antwoord heeft. Eerder wachtte RigReady op je mailserver en stond er soms
  *Delen lukte niet*, terwijl de melding wel binnen was. Hij kan nu iets later komen.
- *Probleemmeldingen naar* (vanaf v0.12.0): waar de knop *Probleem melden* van AX25Chat heen mailt (beschrijving
  in de mail, logboeken als bijlage, *Beantwoorden* gaat naar de gebruiker als die een adres invulde). Leeg = het
  beheerdersadres. De mail gaat via WP Mail SMTP, net als het contactformulier. Er wordt niets bewaard.
- *Programma's*: welke programma's meldingen mogen sturen (standaard `AX25Chat,RigReady,Noodnet,WeSC`). Een nieuw programma
  voeg je hier toe; meer is er niet nodig.
- Daaronder staan de adressen van de API.

## Lijst op de website (vanaf v0.5.0)

Zet de geteste sets op een gewone WordPress-pagina met de shortcode **`[setprofielen]`**: in de blokeditor een blok
*Shortcode* (of in de Code-editor `<!-- wp:shortcode -->[setprofielen]<!-- /wp:shortcode -->`). De lijst komt live
uit de database; je hoeft hem nooit bij te werken.

| Shortcode | Wat je ziet |
|---|---|
| `[setprofielen]` | Alle geteste sets: *Goedgekeurd*, *Bevestigd* en *Getest* (nog maar door één station gemeld) |
| `[setprofielen status="bevestigd"]` | Alleen wat Zoek mijn set ook gebruikt (goedgekeurd en bevestigd) |
| `[setprofielen toepassing="ft8"]` | De sets die via RigReady met FT8 getest zijn (`sstv` kan ook). Zonder toepassing: Packet |
| `[setprofielen programma="rigready"]` | Voor de RigReady-pagina (vanaf v0.15.0): alles wat met RigReady getest is, en de sets die nog een tester zoeken |
| `[setprofielen taal="en"]` | De lijst in het Engels, of met `taal="de"` in het Duits (vanaf v0.29.0; met `programma="rigready"` erbij vanaf v0.18.0) |
| `[setprofielen tips="ja"]` | Met de menu-instellingen per set eronder (langere pagina; alleen in het Nederlands) |

Per profiel: de set, de aansluiting (CAT-snelheid en PTT, of DigiRig/geluidskaart), de computer (Windows, Linux,
Raspberry Pi of alle), de status en het aantal meldingen. Heeft de set *Controles* (zie hierboven), dan staat onder de naam het label
**✓ Set controleren** (vanaf v0.10.0): AX25Chat leest bij die set het menu uit. Dat gaat vanzelf: vul je bij een
nieuwe set controles in, dan krijgt hij het label meteen. **Niet** in de lijst: afgekeurde profielen, sets zonder merk
(door een gebruiker ingetypt; geef ze eerst een merk), de notitie (daar kan een roepnaam in staan), USB-kenmerken en
installaties. Op een telefoon worden de rijen onder elkaar gezet.

**De lijst voor RigReady** (`programma="rigready"`, vanaf v0.15.0) toont per set waarvoor hij getest is (FT8 / data, SSTV of
Packet), met welke programma's, op welke computer en met welke aansluiting. Packet meldt AX25Chat
zelf; dat staat erbij als *Packet met AX25Chat* bij sets waarvan RigReady de menu's voor packet kent (vanaf v0.17.0). Eronder staat **Tester gezocht** bij elke set die op het
tabblad *Menu's* staat, maar waarvoor nog geen melding is. Komt die melding er, dan schuift de set vanzelf naar boven.
Is alleen Packet getest, dan blijven FT8 / data en SSTV op *Tester gezocht* staan. Heb je
een set zelf getest zonder te delen, voeg dan onder *Profielen* een profiel toe met *Voor* op FT8 / data of SSTV. De naam van
een programma komt uit de melding. Alleen bekende namen komen op de pagina; een nieuw programma staat er pas bij als het in
`SETPROFIELEN_BEKENDE_DOELEN` (`includes/lijst.php`) staat. `status="bevestigd"` mag erbij, `toepassing` en `tips` doen hier
niets. De vertalingen van beide lijsten staan in `SETPROFIELEN_LIJST_VERTALING` (`includes/lijst.php`).

**Test nog eens** (vanaf v0.21.0). Is een set met FT8 / data of SSTV getest, maar bevat geen enkele melding menustanden, dan staat
onder de status *Bedankt voor de test! Heb jij deze set? Test nog eens met de nieuwste versie*. Dat gebeurt als de tester een versie
had die de menu's van die set nog niet uitlas, of als die stap 4 oversloeg. De regel staat hoogstens één keer per set en verdwijnt vanzelf zodra er
een melding met menustanden is. Hij komt niet bij sets waarvan de computer de menu's niet kan uitlezen (zoals de FT-818 en FT-897), en ook
niet als op het tabblad *Menu's* alles al op nagekeken staat. De link gaat naar het kopje Downloaden op dezelfde pagina
(`#downloaden`, `#download` of `#herunterladen`). Heet dat kopje anders, pas dan `SETPROFIELEN_LIJST_DOWNLOAD` in `includes/lijst.php` aan.

**Instellingen per set** (vanaf v0.25.0): **`[setprofielen_instellingen]`** toont per set de menu's en hoe ze moeten staan, met
uitleg, ook met `taal="en"` of `taal="de"`. Bedoeld voor wie RigReady of AX25Chat niet kan gebruiken, zoals op een Mac. Alles komt van het
tabblad *Menu's*: wat je daar verandert, staat meteen op de website. Sets zonder menu's staan er niet in.
Een menu waar *nagekeken* niet aan staat, krijgt op de website *uit de handleiding*; de set zelf heet dan *Deels nagekeken* of *Uit de
handleiding*. Zet het vinkje dus pas als iemand het menu met het scherm van een echte set vergeleek. Onder de menu's staat de CAT-snelheid van het beste
goedgekeurde of bevestigde profiel. Bij een set met CAT telt alleen een profiel met PTT via CAT, want daar horen de menu's bij.
Zinnen over de ontvangsttest van RigReady laat de website weg. Een adres met `#ic-7300` erachter opent die set meteen.

**Deelnemerslijst** (vanaf v0.23.0): **`[setprofielen_deelnemers]`** toont de goedgekeurde roepnamen met hun sets, op alfabet, ook
met `taal="en"` of `taal="de"`. Een set zonder merk staat er nog niet bij. De uitleg eromheen schrijf je op de pagina zelf.

**Cache.** De pagina met de shortcode vraagt de browser en de server om hem niet te bewaren (vanaf v0.5.1), en bij elke
wijziging leegt de plugin de cache van bekende cacheplugins (WP Super Cache, W3 Total Cache, WP Rocket, LiteSpeed,
Breeze). Zie je toch een oude stand, kijk dan of er in Plesk *nginx caching* aan staat (Websites & Domains →
Hosting & DNS → Apache & nginx) of een andere cacheplugin, en leeg die cache. De API (`/alle`, `/sets`, `/profielen`)
stuurt `Cache-Control: no-cache`; de programma's krijgen dankzij de ETag toch een kort *304 niet gewijzigd*.

## Privacy en spam

- Opgeslagen per melding: profiel, werkt/mislukt, programma en versie, het doel (bijv. WSJT-X), firmware en uitgelezen menuwaarden van de set, platform, Hamlib-versie, USB-chip van de
  CAT-poort, Yaesu-ID, datum, en een **versleuteld** installatienummer (een willekeurig nummer dat het programma zelf
  maakt). Geen roepnaam, naam, e-mail, computernaam, COM-poort of IP-adres.
- Deelnemerslijst: alleen wie zelf een roepnaam invult. Opgeslagen: roepnaam, set, status en datum, in een eigen tabel zonder
  installatienummer. Openbaar pas na jouw goedkeuring, en weg na *Verwijderen*.
- Bij het ophalen van de lijst: per dag en programma een teller; per installatie een **versleuteld** nummer met
  programma, versie, platform en de eerste en laatste dag. Welke installatie op welke dag ophaalde (voor *Stations*
  per dag) wordt na 90 dagen gewist.
- Het IP-adres wordt alleen gebruikt voor de daglimiet, als hash met een zout dat elke dag anders is. Die tabel
  wordt elke dag geleegd.
- Probleemmeldingen (knop *Probleem melden*) worden niet bewaard: ze gaan alleen als mail naar het adres op
  Instellingen. Daarin staan wel de roepnaam, het e-mailadres (als de gebruiker dat invulde) en de logboeken; de
  gebruiker ziet vooraf wat er meegaat en verstuurt pas na een klik.
- Eén stem per station per profiel; een nieuwe melding van hetzelfde station vervangt de vorige.
- Elk veld wordt gecontroleerd (vaste lijsten voor snelheid, PTT, mode, modem, platform). Gebruikers kunnen geen
  vrije tekst in profielen zetten; tips en notities schrijf alleen jij.
- Een nieuw profiel gaat pas naar de programma's als genoeg verschillende stations het bevestigen, of als jij het
  goedkeurt. Een fout profiel kost een gebruiker hooguit één mislukte proef van een paar seconden.
