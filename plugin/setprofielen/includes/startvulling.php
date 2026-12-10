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
    ];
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
    ];
}

function setprofielen_startvulling(): void
{
    setprofielen_vul(setprofielen_start_sets());
}

/** Sets uit de startvulling die er nog niet zijn (zelfde merk en model) erbij zetten, met hun profielen. */
function setprofielen_startvulling_aanvullen(): void
{
    $db = setprofielen_db();
    $bestaand = [];
    foreach ($db->get_results('SELECT merk, model FROM ' . setprofielen_tabel('sets'), ARRAY_A) ?: [] as $r) {
        $bestaand[strtolower($r['merk'] . '|' . $r['model'])] = 1;
    }
    $nieuw = array_values(array_filter(setprofielen_start_sets(),
        fn($x) => !isset($bestaand[strtolower($x[0] . '|' . $x[1])])));
    if ($nieuw) {
        setprofielen_vul($nieuw);
    }
}

/** De sets erin zetten, met de profielen uit de startvulling die bij deze sets horen. */
function setprofielen_vul(array $sets): void
{
    $db = setprofielen_db();
    $nu = setprofielen_nu();
    $ids = [];
    foreach ($sets as [$merk, $model, $hamlib, $yid, $hf, $geenhf, $usb, $tips]) {
        $db->insert(setprofielen_tabel('sets'), ['merk' => $merk, 'model' => $model, 'hamlib_model' => $hamlib,
            'yaesu_id' => $yid, 'alleen_hf' => $hf, 'geen_hf' => $geenhf, 'tips' => $tips, 'bijgewerkt' => $nu]);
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
