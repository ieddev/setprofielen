<?php
/**
 * Startvulling: de sets die AX25Chat al kent (MODELLEN in gemeenschappelijk/ax25chat_rig.py, stand win-v0.30) en de
 * combinaties die echt getest zijn. Bij de eerste activering, als de tabel met sets nog leeg is. Bij het bijwerken van de
 * plugin komen sets die er nog niet zijn erbij (setprofielen_startvulling_aanvullen), met hun profielen; wat de
 * beheerder zelf veranderde of weggooide, blijft zo.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** [merk, model, hamlib, yaesu_id, alleen_hf, geen_hf, usb [[vid_pid, naam]], tips] */
function setprofielen_start_sets(): array
{
    $icom = fn(string $naam) => [['10c4:ea60', $naam]];   // Icom: CP210x in de set, naam van de set in de USB-naam
    $cp2105 = [['10c4:ea70', '']];                         // Yaesu: CP2105 (Enhanced = CAT, Standard = PTT)
    return [
        ['Icom', 'IC-9700', 3081, '', 0, 1, $icom('IC-9700'),
            "MENU > SET > Connectors > MOD Input > DATA MOD: USB. USB MOD Level: 50% als begin.\n" .
            "USB SEND: OFF (PTT via CAT). Op Windows werkt ook USB (B) RTS; zet hem dan even op OFF bij Zoek mijn set.\n" .
            "CI-V > CI-V USB Port: Unlink from [REMOTE]. CI-V USB Baud Rate: 115200. CI-V Address: A2h.\n" .
            "Ontvangstniveau via AF Output Level op de set (de USB Audio CODEC heeft geen opnameschuif)."],
        ['Icom', 'IC-7300', 3073, '', 1, 0, $icom('IC-7300'),
            "Geen 2 m: gebruik hem op HF (300 baud, USB-D); APRS-baken op HF 30 m.\n" .
            "MENU > SET > Connectors > MOD Input > DATA MOD: USB. USB MOD Level: 50-70%.\n" .
            "USB SEND: OFF (PTT via CAT), zonder DATA VOX. CI-V USB Port: Unlink from [REMOTE].\n" .
            "ALC net een beetje laten uitslaan."],
        ['Icom', 'IC-7300MK2', 3094, '', 1, 0, [['0c26:0052', 'IC-7300MK2']],          // eigen Icom-chip, geen CP210x
            "Geen 2 m: gebruik hem op HF en 6 m. Een ander CI-V-adres dan de IC-7300: B6h. Heb je hem op 94h gezet, zet hem dan terug.\n" .
            "MENU > SET > Connectors > MOD Input > DATA MOD: USB. USB MOD Level: 50% als begin.\n" .
            "USB SEND: OFF (PTT via CAT). De besturing gaat over poort A, de geluidskaart heet USB Audio Device."],
        ['Icom', 'IC-7610', 3078, '', 1, 0, $icom('IC-7610'),
            "Geen 2 m: gebruik hem op HF en 6 m. USB-kabel in USB 1, datamode USB-D1.\n" .
            "MENU > SET > Connectors > MOD Input > DATA1 MOD: USB (af fabriek ACC). USB MOD Level: 50% als begin.\n" .
            "USB SEND/Keying > USB SEND: OFF (PTT via CAT). CI-V > CI-V USB Port: Unlink from [REMOTE]. CI-V Address: 98h."],
        ['Icom', 'IC-705', 3085, '', 0, 0, [['0c26:0036', 'IC-705']],          // eigen Icom-chip, geen CP210x
            "Windows: installeer eerst de Icom USB-driver voor de IC-705, anders zijn er geen COM-poorten.\n" .
            "MENU > SET > Connectors > MOD Input > DATA MOD: USB. USB MOD Level: 50% als begin.\n" .
            "Connectors > USB SEND/Keying > USB SEND: OFF (PTT via CAT).\n" .
            "CI-V > CI-V USB Port: Unlink from [REMOTE]. CI-V USB Baud Rate: Auto of 115200. CI-V Address: A4h.\n" .
            "Op de accu zendt hij 5 W, met 13,8 V 10 W."],
        ['Icom', 'IC-7100', 3070, '', 0, 0, $icom('IC-7100'), ''],
        ['Icom', 'IC-9100', 3068, '', 0, 0, $icom('IC-9100'), ''],
        ['Icom', 'IC-910', 3044, '', 0, 1, [], ''],
        ['Icom', 'ID-5100', 3071, '', 0, 1, $icom('ID-5100'), ''],
        ['Yaesu', 'FT-991 / FT-991A', 1035, '0570,0670', 0, 0, $cp2105,
            "031 CAT RATE: 4800 (standaard) of 38400. 033 CAT RTS: ENABLE.\n" .
            "077 FM PKT PORT SELECT: USB. DATA IN SELECT: REAR.\n" .
            "CAT op de Enhanced COM Port; de Standard COM Port is voor PTT via RTS.\n" .
            "Sluit Ham Radio Deluxe, JTDX en WSJT-X: een COM-poort kan maar door één programma open zijn."],
        ['Yaesu', 'FTDX3000', 1037, '0462', 1, 0, $cp2105,
            "Geen 2 m: gebruik hem op HF (300 baud, USB-D); APRS-baken op HF 30 m.\n" .
            "037 CAT SELECT: USB. 038 CAT RATE: 4800 (standaard) of 38400. 040 CAT RTS: ENABLE.\n" .
            "075 DATA IN SELECT: DATA of USB. Geen USB Audio CODEC bij de set? Dan een losse geluidskaart op DATA."],
        ['Yaesu', 'FTX-1', 1051, '0840', 0, 0, $cp2105,
            "CAT-1 RATE: 38400 (standaard). RPTT SELECT (MODE DATA en MODE FM): OFF.\n" .
            "MODE DATA > MOD SOURCE: USB. USB MOD GAIN en USB OUT LEVEL: 50 als begin.\n" .
            "Hamlib 4.7 of nieuwer kent hem; een oudere Hamlib stuurt hem als FT-991 aan.\n" .
            "Zet het eigen APRS-baken van de set uit als AX25Chat het baken doet."],
        ['Yaesu', 'FT-710', 1049, '0800', 1, 0, [], ''],
        ['Yaesu', 'FTDX101D', 1040, '0681', 1, 0, [], ''],
        ['Yaesu', 'FTDX101MP', 1044, '0682', 1, 0, [], ''],
        ['Yaesu', 'FT-818', 1041, '', 0, 0, [], ''],
        ['Yaesu', 'FT-817', 1020, '', 0, 0, [], ''],
        ['Yaesu', 'FT-857', 1022, '', 0, 0, [], ''],
        ['Yaesu', 'FT-897D', 1043, '', 0, 0, [], ''],
        ['Yaesu', 'FT-897', 1023, '', 0, 0, [], ''],
        ['Yaesu', 'FT-847', 1001, '', 0, 0, [], ''],
        ['Kenwood', 'TS-2000', 2014, '', 0, 0, [], ''],
        ['Kenwood', 'TM-D710', 2034, '', 0, 1, [], ''],
        ['Kenwood', 'TM-V71', 2035, '', 0, 1, [], ''],
        ['Kenwood', 'TH-D74', 2042, '', 0, 1, [], ''],
        ['Kenwood', 'TS-790', 2007, '', 0, 1, [], ''],
        // Sets zonder CAT (hamlib 0): via een DigiRig of losse geluidskaart; de gebruiker kiest ze zelf.
        ['Baofeng', 'UV-5R', 0, '', 0, 1, [],
            "Geen CAT: zet het kanaal of de frequentie op de set zelf.\n" .
            "Met een DigiRig: PTT via RTS, VOX op de set uit. TXDELAY 300-400 ms (Handmatig instellen).\n" .
            "Lage zendstand, squelch laag (SQL 1-2). Volume rond de helft; de luistertest zegt of het goed staat."],
        ['Motorola', 'GM-340', 0, '', 0, 1, [],
            "Geen CAT: programmeer vooraf een kanaal met de packetfrequentie (en een met 144,800 voor APRS).\n" .
            "Met een DigiRig: PTT via RTS. APRS-baken alleen als de set zelf op 144,800 staat."],
        ['Yaesu', 'FTM-200D', 0, '', 0, 1, [], setprofielen_tips_ftm(
            "Getest door PD3PAM met een DigiRig Mobile (Linux, 12-2026).\n" .
            "Menu 67 DATA BAND op de band van packet (standaard B-BAND FIX!), 68 DATA SPEED 1200, 69 DATA SQL standaard.")],
        ['Yaesu', 'FTM-300D', 0, '', 0, 1, [], setprofielen_tips_ftm(
            "Nog niet getest; zoals de FTM-200D. Menunummers kunnen anders zijn: zoek DATA BAND, DATA SPEED, DATA SQL.")],
        ['Yaesu', 'FTM-400D', 0, '', 0, 1, [], setprofielen_tips_ftm(
            "Nog niet getest; zoals de FTM-200D. Menunummers kunnen anders zijn: zoek DATA BAND, DATA SPEED, DATA SQL.")],
        ['Yaesu', 'FTM-500D', 0, '', 0, 1, [], setprofielen_tips_ftm(
            "Nog niet getest; zoals de FTM-200D. Menunummers kunnen anders zijn: zoek DATA BAND, DATA SPEED, DATA SQL.")],
    ];
}

/** Tips die voor de hele Yaesu FTM-reeks gelden (DATA-aansluiting, geen CAT), na de regel(s) voor die ene set. */
function setprofielen_tips_ftm(string $eerst): string
{
    return $eerst . "\n" .
        "Geen CAT (de COM-poort is alleen voor GPS): zet de frequentie op de set zelf. APRS-baken alleen op 144,800.\n" .
        "DigiRig-kabel Yaesu FTM Mini-DIN-10 op de DATA-aansluiting achter. PTT via RTS. Gewone FM, niet AMS of DN.\n" .
        "Vast niveau: de volumeknop doet niets, regel met Ontvangstniveau. Meet met signaal (squelch).";
}

/** [hamlib van de set (of het model bij een set zonder CAT), profiel, status, notitie] */
function setprofielen_start_profielen(): array
{
    return [
        [3081, ['platform' => 'alle', 'cat_model' => 3081, 'cat_baud' => 115200, 'ptt_methode' => 'CAT',
            'cat_mode' => 'PKTFM', 'modem' => '1200', 'geluid' => 'USB Audio CODEC'],
            'goedgekeurd', 'Getest door PD3PAM (Pi, Linux; Windows vanaf win-v0.9). USB SEND: OFF.'],
        [3081, ['platform' => 'windows', 'cat_model' => 3081, 'cat_baud' => 115200, 'ptt_methode' => 'RTS',
            'ptt_letter' => 'B', 'cat_mode' => 'PKTFM', 'modem' => '1200', 'geluid' => 'USB Audio CODEC'],
            'goedgekeurd', 'Getest door PD3PAM: USB SEND = USB (B) RTS, zenden via RTS op poort B.'],
        [3073, ['platform' => 'alle', 'cat_model' => 3073, 'cat_baud' => 115200, 'ptt_methode' => 'CAT',
            'cat_mode' => 'PKTUSB', 'modem' => '300', 'geluid' => 'USB Audio CODEC'],
            'goedgekeurd', 'Getest door PD3PAM (Linux, Windows vanaf win-v0.9), HF 300 baud.'],
        [1035, ['platform' => 'windows', 'cat_model' => 1035, 'cat_baud' => 38400, 'ptt_methode' => 'CAT',
            'cat_mode' => 'PKTFM', 'modem' => '1200', 'geluid' => 'USB Audio CODEC'],
            'goedgekeurd', 'Getest met een FT-991A (Windows, win-v0.27, Enhanced COM Port).'],
        [1051, ['platform' => 'alle', 'cat_model' => 1051, 'cat_baud' => 38400, 'ptt_methode' => 'CAT',
            'cat_mode' => 'PKTFM', 'modem' => '1200', 'geluid' => 'USB Audio CODEC', 'hamlib_min' => '4.7'],
            'nieuw', 'Volgens Yaesu en Hamlib; nog niet getest.'],
        ['UV-5R', ['platform' => 'alle', 'cat_model' => 0, 'aansluiting' => 'digirig', 'ptt_methode' => 'RTS',
            'modem' => '1200', 'txdelay_ms' => 350, 'geluid' => 'USB Audio Device'],
            'goedgekeurd', 'Getest door PD3PAM: UV-5R met DigiRig, PTT via RTS.'],
        ['GM-340', ['platform' => 'alle', 'cat_model' => 0, 'aansluiting' => 'digirig', 'ptt_methode' => 'RTS',
            'modem' => '1200', 'txdelay_ms' => 300, 'geluid' => 'USB Audio Device'],
            'goedgekeurd', 'Getest door PD3PAM: GM-340 met DigiRig, PTT via RTS.'],
        ['FTM-200D', ['platform' => 'alle', 'cat_model' => 0, 'aansluiting' => 'digirig', 'ptt_methode' => 'RTS',
            'modem' => '1200', 'txdelay_ms' => 300, 'geluid' => 'USB Audio Device'],
            'goedgekeurd', 'Getest door PD3PAM: FTM-200D met DigiRig (DATA-aansluiting), PTT via RTS.'],
    ];
}

/**
 * Controles per Hamlib-model: menu-instellingen die AX25Chat via CAT uitleest (zie setprofielen_controle_regels).
 * Menunummers uit de CAT-handleidingen: FT-991/991A CAT Operation Reference, IC-9700 en IC-7300 CI-V Reference.
 * Let op: bij 072/077 zegt de FT-991-handleiding 1=DATA 2=USB, maar een echte FT-991A (PD3F, 12-2026) antwoordt 1 bij USB.
 */
function setprofielen_start_controles(): array
{
    return [
        1035 => implode("\n", [                                   // Yaesu FT-991 / FT-991A
            'EX077 | FM PKT PORT SELECT | 1 | 0=DATA 1=USB | mode=FM | Menu 077 FM PKT PORT SELECT op USB, anders komt het geluid van de computer niet bij de set.',
            'EX074 | FM MIC SELECT | 1 | 0=MIC 1=REAR | mode=FM ptt=CAT | Menu 074 FM MIC SELECT op REAR: bij zenden via CAT komt het geluid anders van de microfoon.',
            'EX075 | FM OUT LEVEL | 55-70 | | mode=FM | Menu 075 FM OUT LEVEL op 55 tot 70. Dit is het geluid naar de computer in DATA-FM (073 DATA OUT LEVEL geldt alleen voor DATA-USB).',
            'EX079 | FM PKT MODE | 0 | 0=1200 1=9600 | mode=FM modem=1200,auto | Menu 079 FM PKT MODE op 1200.',
            'EX079 | FM PKT MODE | 1 | 0=1200 1=9600 | mode=FM modem=9600 | Menu 079 FM PKT MODE op 9600.',
            'EX078 | FM PKT TX GAIN | | | mode=FM | Zendniveau in DATA-FM (menu 078); stel af met de testuitzending.',
            'EX076 | FM PKT PTT SELECT | 1 | 0=DAKY 1=RTS 2=DTR | mode=FM ptt=RTS | Menu 076 FM PKT PTT SELECT op RTS (zenden via RTS op de Standard COM-poort).',
            'EX072 | DATA PORT SELECT | 1 | 0=DATA 1=USB | mode=DATA | Menu 072 DATA PORT SELECT op USB.',
            'EX070 | DATA IN SELECT | 1 | 0=MIC 1=REAR | mode=DATA | Menu 070 DATA IN SELECT op REAR.',
            'EX062 | DATA MODE | 1 | 0=PSK 1=OTHERS | mode=DATA | Menu 062 DATA MODE op OTHERS.',
            'EX073 | DATA OUT LEVEL | | | mode=DATA | Geluid naar de computer in DATA-USB (menu 073); de luistertest zegt of het goed staat.',
            'EX071 | DATA PTT SELECT | 1 | 0=DAKY 1=RTS 2=DTR | mode=DATA ptt=RTS | Menu 071 DATA PTT SELECT op RTS (zenden via RTS op de Standard COM-poort).',
        ]),
        3081 => implode("\n", [                                   // Icom IC-9700
            '1A050116 | DATA MOD | 3 | 0=MIC 1=ACC 2=MIC,ACC 3=USB 4=MIC,USB 5=LAN | | MENU > SET > Connectors > MOD Input > DATA MOD op USB.',
            '1A050120 | USB SEND | 0 | 0=OFF 1=USB(A) DTR 2=USB(A) RTS 3=USB(B) DTR 4=USB(B) RTS | ptt=CAT systeem=pi,linux | MENU > SET > Connectors > USB SEND/Keying > USB SEND op OFF (AX25Chat zendt via CAT).',
            '1A050120 | USB SEND | 0,4 | 0=OFF 1=USB(A) DTR 2=USB(A) RTS 3=USB(B) DTR 4=USB(B) RTS | ptt=CAT systeem=windows | MENU > SET > Connectors > USB SEND/Keying > USB SEND op OFF (AX25Chat zendt via CAT). USB(B) RTS mag op Windows ook, maar zet hem dan even op OFF bij Zoek mijn set.',
            '1A050120 | USB SEND | 4 | 0=OFF 1=USB(A) DTR 2=USB(A) RTS 3=USB(B) DTR 4=USB(B) RTS | ptt=RTS | USB SEND op USB(B) RTS (AX25Chat zendt via RTS op poort B).',
            '1A050113 | USB MOD Level | 20-80% | | | MENU > SET > Connectors > MOD Input > USB MOD Level: 50% als begin.',
            '1A050106 | USB AF Output Level | | | | Geluid naar de computer (Connectors > USB AF/IF Output > AF Output Level); de luistertest zegt of het goed staat.',
            '1A050129 | CI-V USB Port | 1 | 0=Link to [REMOTE] 1=Unlink from [REMOTE] | | MENU > SET > Connectors > CI-V > CI-V USB Port op Unlink from [REMOTE].',
        ]),
        3073 => implode("\n", [                                   // Icom IC-7300
            '1A050067 | DATA MOD | 3 | 0=MIC 1=ACC 2=MIC,ACC 3=USB | | MENU > SET > Connectors > MOD Input > DATA MOD op USB.',
            '1A050078 | USB SEND | 0 | 0=OFF 1=DTR 2=RTS | ptt=CAT | MENU > SET > Connectors > USB SEND op OFF (AX25Chat zendt via CAT).',
            '1A050078 | USB SEND | 2 | 0=OFF 1=DTR 2=RTS | ptt=RTS | USB SEND op RTS (AX25Chat zendt via RTS).',
            '1A050065 | USB MOD Level | 20-80% | | | MENU > SET > Connectors > MOD Input > USB MOD Level: 50 tot 70%.',
            '1A050060 | USB AF Output Level | | | | Geluid naar de computer (Connectors > ACC/USB AF Output Level); de luistertest zegt of het goed staat.',
            '1A050074 | CI-V USB Port | 1 | 0=Link to [REMOTE] 1=Unlink from [REMOTE] | | MENU > SET > Connectors > CI-V > CI-V USB Port op Unlink from [REMOTE].',
        ]),
    ];
}

/** Teksten van eerdere startvullingen: staan die er nog ongewijzigd, dan worden ze bij het bijwerken vervangen. */
function setprofielen_oude_controles(): array
{
    $nieuw = setprofielen_start_controles();
    $zonder074 = implode("\n", array_filter(explode("\n", $nieuw[1035]), fn($r) => strpos($r, 'EX074 ') !== 0));
    return [
        // v0.9.0: USB SEND bij PTT via CAT alleen OFF, ook op Windows
        3081 => [str_replace(
            "ptt=CAT systeem=pi,linux | MENU > SET > Connectors > USB SEND/Keying > USB SEND op OFF (AX25Chat zendt via CAT).\n"
            . "1A050120 | USB SEND | 0,4 | 0=OFF 1=USB(A) DTR 2=USB(A) RTS 3=USB(B) DTR 4=USB(B) RTS | ptt=CAT systeem=windows | "
            . "MENU > SET > Connectors > USB SEND/Keying > USB SEND op OFF (AX25Chat zendt via CAT). USB(B) RTS mag op Windows ook, "
            . "maar zet hem dan even op OFF bij Zoek mijn set.",
            "ptt=CAT | MENU > SET > Connectors > USB SEND/Keying > USB SEND op OFF (AX25Chat zendt via CAT).",
            $nieuw[3081])],
        // v0.9.0/v0.9.1: 072 en 077 met de waarden uit de handleiding (1=DATA 2=USB); de set antwoordt 0=DATA 1=USB
        1035 => [str_replace(
            ['EX077 | FM PKT PORT SELECT | 1 | 0=DATA 1=USB', 'EX072 | DATA PORT SELECT | 1 | 0=DATA 1=USB'],
            ['EX077 | FM PKT PORT SELECT | 2 | 1=DATA 2=USB', 'EX072 | DATA PORT SELECT | 2 | 1=DATA 2=USB'],
            $zonder074),
            $zonder074],                                     // v0.9.2: nog zonder 074 FM MIC SELECT
    ];
}

/** Controles uit de startvulling invullen bij sets die er nog geen hebben (na het bijwerken van de plugin). */
function setprofielen_controles_aanvullen(): void
{
    $db = setprofielen_db();
    $ts = setprofielen_tabel('sets');
    $oude = setprofielen_oude_controles();
    $klaar = false;
    foreach (setprofielen_start_controles() as $hamlib => $tekst) {
        // Vergelijken zoals het na opslaan in wp-admin staat: wie de set opsloeg (bijv. om de tips te veranderen) kreeg
        // de controles netjes gezet (setprofielen_schoon_controles) en dan klopte de tekst niet meer letterlijk.
        $herkend = array_map('setprofielen_schoon_controles', $oude[$hamlib] ?? []);
        $rijen = $db->get_results($db->prepare("SELECT id, controles FROM $ts WHERE hamlib_model = %d", $hamlib), ARRAY_A) ?: [];
        foreach ($rijen as $r) {
            $nu = (string) $r['controles'];
            if (trim($nu) === '' || in_array(setprofielen_schoon_controles($nu), $herkend, true)) {
                $db->update($ts, ['controles' => $tekst], ['id' => (int) $r['id']]);
                $klaar = true;
            }
        }
    }
    if ($klaar) {
        setprofielen_versie_omhoog();
    }
}

function setprofielen_startvulling(): void
{
    setprofielen_vul(setprofielen_start_sets());
}

/**
 * Sets uit de startvulling die er nog niet zijn erbij zetten, met hun profielen. Een set is er al bij hetzelfde merk en model,
 * of als een set met een merk hetzelfde Hamlib-model heeft (bijv. door de beheerder gemaakt uit een melding). Staat hij er als
 * 'Hamlib-model 3078', zonder merk, omdat er al een melding was, dan krijgt die het merk en de naam; er komt geen tweede bij.
 */
function setprofielen_startvulling_aanvullen(): void
{
    $db = setprofielen_db();
    $bestaand = [];
    foreach ($db->get_results('SELECT merk, model, hamlib_model FROM ' . setprofielen_tabel('sets'), ARRAY_A) ?: [] as $r) {
        $bestaand[strtolower($r['merk'] . '|' . $r['model'])] = 1;
        if ($r['merk'] !== '' && (int) $r['hamlib_model']) {
            $bestaand['hamlib|' . (int) $r['hamlib_model']] = 1;
        }
    }
    $nieuw = array_values(array_filter(setprofielen_start_sets(),
        fn($x) => !isset($bestaand[strtolower($x[0] . '|' . $x[1])]) && !isset($bestaand['hamlib|' . $x[2]])));
    $nieuw = array_values(array_filter($nieuw, fn($x) => !setprofielen_naamloze_set_benoemen($x)));
    if ($nieuw) {
        setprofielen_vul($nieuw);
    }
    setprofielen_controles_aanvullen();
}

/** Geeft de set die uit een melding ontstond ('Hamlib-model 3078', zonder merk) de gegevens uit de startvulling. Was hij er? */
function setprofielen_naamloze_set_benoemen(array $set): bool
{
    [$merk, $model, $hamlib, $yid, $hf, $geenhf, $usb, $tips] = $set;
    if (!$hamlib) {
        return false;
    }
    $db = setprofielen_db();
    $ts = setprofielen_tabel('sets');
    $rij = $db->get_row($db->prepare("SELECT id, yaesu_id, tips FROM $ts WHERE merk = '' AND hamlib_model = %d AND model = %s ORDER BY id LIMIT 1",
        $hamlib, "Hamlib-model $hamlib"), ARRAY_A);
    if (!$rij) {
        return false;
    }
    $id = (int) $rij['id'];
    $db->update($ts, ['merk' => $merk, 'model' => $model, 'yaesu_id' => $rij['yaesu_id'] ?: $yid, 'alleen_hf' => $hf,
        'geen_hf' => $geenhf, 'tips' => $rij['tips'] ?: $tips, 'bijgewerkt' => setprofielen_nu()], ['id' => $id]);
    $tu = setprofielen_tabel('usb');
    if (!(int) $db->get_var($db->prepare("SELECT COUNT(*) FROM $tu WHERE set_id = %d", $id))) {
        foreach ($usb as [$vp, $naam]) {
            $db->insert($tu, ['set_id' => $id, 'vid_pid' => $vp, 'naam' => $naam]);
        }
    }
    setprofielen_versie_omhoog();
    return true;
}

/** De sets erin zetten, met de profielen uit de startvulling die bij deze sets horen. */
function setprofielen_vul(array $sets): void
{
    $db = setprofielen_db();
    $nu = setprofielen_nu();
    $ids = [];
    foreach ($sets as [$merk, $model, $hamlib, $yid, $hf, $geenhf, $usb, $tips]) {
        $db->insert(setprofielen_tabel('sets'), ['merk' => $merk, 'model' => $model, 'hamlib_model' => $hamlib,
            'yaesu_id' => $yid, 'alleen_hf' => $hf, 'geen_hf' => $geenhf, 'tips' => $tips,
            'controles' => setprofielen_start_controles()[$hamlib] ?? '', 'bijgewerkt' => $nu]);
        $sleutel = $hamlib ?: $model;
        $ids[$sleutel] = (int) $db->insert_id;
        foreach ($usb as [$vp, $naam]) {
            $db->insert(setprofielen_tabel('usb'), ['set_id' => $ids[$sleutel], 'vid_pid' => $vp, 'naam' => $naam]);
        }
    }
    foreach (setprofielen_start_profielen() as [$sleutel, $in, $status, $notitie]) {
        [$p] = setprofielen_controleer_profiel($in);
        if (!$p || empty($ids[$sleutel])) {
            continue;
        }
        $db->insert(setprofielen_tabel('profielen'), array_merge($p, [
            'set_id' => $ids[$sleutel], 'sleutel' => setprofielen_sleutel($ids[$sleutel], $p), 'status' => $status,
            'bron' => 'start', 'notitie' => $notitie, 'aangemaakt' => $nu, 'bijgewerkt' => $nu,
        ]));
    }
    setprofielen_versie_omhoog();
}
