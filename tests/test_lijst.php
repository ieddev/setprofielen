<?php
/**
 * Test van de shortcode [setprofielen] in een lokale WordPress met de plugin (vers geactiveerd).
 *
 *     php tests/test_lijst.php /pad/naar/wordpress
 *
 * Niet voor de echte site: de test zet nepprofielen in de database en haalt ze daarna weer weg.
 */
$_SERVER['HTTP_HOST'] = '127.0.0.1:8099';
require rtrim($argv[1] ?? '', '/') . '/wp-load.php';

$fouten = 0;
function klopt(bool $goed, string $wat): void
{
    global $fouten;
    echo ($goed ? 'ok    ' : 'FOUT  ') . $wat . "\n";
    $fouten += $goed ? 0 : 1;
}

/** De rijen van een set: ['Icom IC-7300' => ['FT8 / data ...|Windows|...', ...]]. */
function rijen(string $html): array
{
    $uit = [];
    $naam = '';
    preg_match_all('~<tr>(<td>.*?)</tr>~s', $html, $m);
    foreach ($m[1] as $rij) {
        $cellen = array_map(fn($c) => trim(html_entity_decode(strip_tags($c))), explode('</td>', $rij));
        $naam = $cellen[0] !== '' ? $cellen[0] : $naam;
        $uit[$naam][] = implode('|', array_slice($cellen, 1, 4));
    }
    return $uit;
}

$db = setprofielen_db();
$tp = setprofielen_tabel('profielen');
$tm = setprofielen_tabel('meldingen');
$ids = [];
function profiel(int $model, string $toepassing, string $platform, string $status, array $meldingen, int $werkt = 1, int $mislukt = 0): void
{
    global $db, $tp, $tm, $ids;
    $set = (int) $db->get_var($db->prepare('SELECT id FROM ' . setprofielen_tabel('sets') . ' WHERE hamlib_model = %d', $model));
    $nu = setprofielen_nu();
    $db->insert($tp, ['set_id' => $set, 'sleutel' => sha1(uniqid('', true)), 'toepassing' => $toepassing, 'platform' => $platform,
        'cat_model' => $model, 'cat_baud' => 38400, 'ptt_methode' => 'CAT', 'status' => $status, 'werkt' => $werkt,
        'mislukt' => $mislukt, 'aangemaakt' => $nu, 'bijgewerkt' => $nu]);
    $ids[] = $id = (int) $db->insert_id;
    foreach ($meldingen as $i => [$programma, $doel]) {
        $db->insert($tm, ['profiel_id' => $id, 'installatie' => "test$i", 'programma' => $programma, 'uitkomst' => 'werkt',
            'doel' => $doel, 'datum' => $nu]);
    }
}

$gewoon = do_shortcode('[setprofielen]');
$leeg = rijen(do_shortcode('[setprofielen programma="rigready"]'));
klopt(($leeg['Yaesu FTX-1'] ?? []) === ['FT8 / data, SSTV, Packet|||Tester gezocht'], 'FTX-1 zoekt een tester');
klopt(!isset($leeg['Kenwood TS-2000']), "een set zonder menu's staat er niet in");

profiel(3073, 'ft8', 'windows', 'goedgekeurd', [['RigReady', 'WSJT-X, KOGGE Chat'], ['RigReady', 'JTDX'], ['RigReady', 'Koop nu']], 3);
profiel(3073, 'sstv', 'linux', 'nieuw', [['RigReady', '<b>QSSTV</b>']]);
profiel(1035, 'ft8', 'windows', 'afgekeurd', [['RigReady', 'WSJT-X']]);
profiel(1037, 'ft8', 'windows', 'nieuw', [], 0, 1);
profiel(1043, 'ft8', 'linux', 'goedgekeurd', [], 0);
$rr = rijen(do_shortcode('[setprofielen programma="RigReady"]'));
klopt($rr['Icom IC-7300'] === ['FT8 / data met JTDX, KOGGE Chat, WSJT-X|Windows|CAT 38.400 baud · PTT via CAT|Goedgekeurd',
    'SSTV|Linux|CAT 38.400 baud · PTT via CAT|Getest'], "IC-7300 met bekende programma's, onbekende namen niet");
klopt(end($rr['Yaesu FT-991 / FT-991A']) === 'FT8 / data, SSTV|||Tester gezocht', 'afgekeurd telt niet als getest');
klopt(str_ends_with($rr['Yaesu FTDX3000'][0], 'Tester gezocht'), 'alleen mislukt telt niet als getest');
klopt($rr['Yaesu FT-897D'] === ['FT8 / data|Linux|CAT 38.400 baud · PTT via CAT|Goedgekeurd'], 'door de beheerder toegevoegd telt mee');
klopt(!isset(rijen(do_shortcode('[setprofielen programma="rigready" status="bevestigd"]'))['Icom IC-7300'][1]), 'status="bevestigd" laat nieuw weg');
klopt(do_shortcode('[setprofielen]') === $gewoon, 'de gewone lijst (AX25Chat) blijft precies gelijk');

foreach (['en' => ['FT8 / data with JTDX, KOGGE Chat, WSJT-X|Windows|CAT 38,400 baud · PTT via CAT|Approved', 'Tester wanted'],
    'de' => ['FT8 / data mit JTDX, KOGGE Chat, WSJT-X|Windows|CAT 38.400 baud · PTT über CAT|Freigegeben', 'Tester gesucht']] as $taal => [$rij, $gezocht]) {
    $html = do_shortcode("[setprofielen programma=\"rigready\" taal=\"$taal\"]");
    klopt(rijen($html)['Icom IC-7300'][0] === $rij, "taal=\"$taal\": geteste set");
    klopt(str_ends_with(rijen($html)['Yaesu FTX-1'][0], $gezocht), "taal=\"$taal\": tester gezocht");
    $over = array_filter(array_keys(SETPROFIELEN_LIJST_VERTALING[$taal]),
        fn($nl) => SETPROFIELEN_LIJST_VERTALING[$taal][$nl] !== $nl && str_contains($html, '>' . esc_html($nl) . '<'));
    klopt(!$over && !str_contains($html, 'door '), "taal=\"$taal\": geen Nederlands over");
}
klopt(array_keys(SETPROFIELEN_LIJST_VERTALING['en']) === array_keys(SETPROFIELEN_LIJST_VERTALING['de']), 'Engels en Duits even compleet');
klopt(do_shortcode('[setprofielen programma="rigready" taal="xx"]') === do_shortcode('[setprofielen programma="rigready"]'), 'onbekende taal is Nederlands');

profiel(1051, 'packet', 'windows', 'nieuw', [['AX25Chat', '']]);
$rr = rijen(do_shortcode('[setprofielen programma="rigready"]'));
klopt(str_starts_with($rr['Yaesu FTX-1'][0], 'Packet met AX25Chat|Windows'), 'packet van AX25Chat telt mee');
klopt($rr['Yaesu FTX-1'][1] === 'FT8 / data, SSTV|||Tester gezocht', 'FT8 en SSTV blijven dan gezocht');
klopt($rr['Yaesu FTM-200D'][0] === 'Packet met AX25Chat|Alle|DigiRig · PTT via RTS · 1200 baud packet|Goedgekeurd', 'FTM-200D staat bij packet');
profiel(3085, 'packet', 'windows', 'goedgekeurd', [['AX25Chat', '']]);
klopt(!isset(rijen(do_shortcode('[setprofielen programma="rigready"]'))['Icom IC-705']), "packet zonder menu's in RigReady niet");

// Test nog eens: zolang geen melding menustanden heeft
$vraag = 'Test nog eens met de nieuwste versie';
$cel = fn(string $set, int $rij = 0): string => rijen(do_shortcode('[setprofielen programma="rigready"]'))[$set][$rij] ?? '';
klopt(!str_contains($cel('Yaesu FT-710'), $vraag), 'alleen gezocht: geen test nog eens');
profiel(1049, 'ft8', 'windows', 'nieuw', [['RigReady', 'JTDX']]);
$ft710 = end($ids);
profiel(1049, 'ft8', 'linux', 'nieuw', [['RigReady', 'WSJT-X']]);
klopt(str_contains($cel('Yaesu FT-710'), $vraag) && !str_contains($cel('Yaesu FT-710', 1), $vraag), 'FT-710 zonder menustanden: één keer test nog eens');
klopt(!str_contains($cel('Yaesu FTX-1'), $vraag), 'packet van AX25Chat vraagt niets');
klopt(!str_contains(implode($rr['Yaesu FT-897D']), $vraag), "niet uit te lezen menu's: geen vraag");
profiel(1041, 'ft8', 'windows', 'nieuw', [['RigReady', 'WSJT-X']]);
klopt($cel('Yaesu FT-818') !== '' && !str_contains($cel('Yaesu FT-818'), $vraag), 'FT-818 getest: geen vraag');
foreach (['nl' => '#downloaden', 'en' => '#download', 'de' => '#herunterladen'] as $taal => $anker) {
    $html = do_shortcode("[setprofielen programma=\"rigready\" taal=\"$taal\"]");
    klopt(str_contains($html, "<a href=\"$anker\">") && ($taal === 'nl' || !str_contains($html, 'nog eens')), "taal=\"$taal\": link naar downloaden");
}
$db->update($tm, ['menus' => 'EX999999=1'], ['profiel_id' => $ft710]);
klopt(str_contains($cel('Yaesu FT-710'), $vraag), 'een onbekend menu telt niet');
$db->update($tm, ['menus' => 'EX010414=1, EX010417=0'], ['profiel_id' => $ft710]);
$html = do_shortcode('[setprofielen programma="rigready"]');
klopt(!str_contains(implode(rijen($html)['Yaesu FT-710']), $vraag), 'melding met menustanden: de vraag is weg, ook bij Linux');

// De gewone lijst (AX25Chat) in het Engels en Duits
profiel(3073, 'packet', 'pi', 'bevestigd', [], 2, 1);
$db->update($tp, ['hamlib_min' => '4.7', 'cat_handshake' => 'geen'], ['id' => end($ids)]);
profiel(3073, 'packet', 'linux', 'nieuw', [], 1);
foreach (['en' => ['CAT 38,400 baud (no handshake) · PTT via CAT|Raspberry Pi (Hamlib 4.7 or newer)|Confirmed|2 successful, 1 not', 'Check transceiver'],
    'de' => ['CAT 38.400 baud (ohne Handshake) · PTT über CAT|Raspberry Pi (Hamlib 4.7 oder neuer)|Bestätigt|2 erfolgreich, 1 nicht', 'Funkgerät prüfen']]
    as $taal => [$rij, $controle]) {
    $html = do_shortcode("[setprofielen taal=\"$taal\" tips=\"ja\"]");
    klopt(in_array($rij, array_merge(...array_values(rijen($html))), true), "AX25Chat taal=\"$taal\": set met meldingen");
    klopt(str_contains($html, "✓ $controle</span>"), "AX25Chat taal=\"$taal\": label set controleren");
    klopt(substr_count($html, '<tr>') === substr_count(do_shortcode('[setprofielen]'), '<tr>'), "AX25Chat taal=\"$taal\": even veel rijen");
    klopt(!preg_match('~\b(door|sets|profielen|bijgewerkt|gemeld|werkt|vooraf|ingevuld|nieuwer|Aansluiting|Meldingen|Goedgekeurd|Bevestigd|Getest|gebruikt|beheerder|wacht|het|een)\b~u', $html)
        && !str_contains($html, '<ul'), "AX25Chat taal=\"$taal\": geen Nederlands over");
}
klopt(do_shortcode('[setprofielen taal="xx"]') === do_shortcode('[setprofielen]'), 'AX25Chat: onbekende taal is Nederlands');

foreach ($ids as $id) {
    $db->delete($tp, ['id' => $id]);
    $db->delete($tm, ['profiel_id' => $id]);
}
klopt(do_shortcode('[setprofielen]') === $gewoon, 'opgeruimd');
exit($fouten ? 1 : 0);
