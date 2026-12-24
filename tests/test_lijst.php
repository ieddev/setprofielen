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

foreach ($ids as $id) {
    $db->delete($tp, ['id' => $id]);
    $db->delete($tm, ['profiel_id' => $id]);
}
klopt(do_shortcode('[setprofielen]') === $gewoon, 'opgeruimd');
exit($fouten ? 1 : 0);
