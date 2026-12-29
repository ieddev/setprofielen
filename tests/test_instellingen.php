<?php
/**
 * Test van de shortcode [setprofielen_instellingen] in een lokale WordPress met de plugin (vers geactiveerd).
 *
 *     php tests/test_instellingen.php /pad/naar/wordpress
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

/** Het stuk van één set, als gewone tekst met | tussen de cellen. */
function stuk(string $html, string $id): string
{
    preg_match('~<details class="sp-set" id="' . preg_quote($id, '~') . '">(.*?)</details>~s', $html, $m);
    return html_entity_decode(strip_tags(preg_replace('~</(td|th|b|small|h4|summary|span)>~', '$0|', $m[1] ?? '')));
}

$nl = do_shortcode('[setprofielen_instellingen]');
$ic = stuk($nl, 'ic-7300');
klopt(str_contains($ic, 'DATA MOD|MENU > SET > Connectors > MOD Input||USB|'), 'IC-7300: DATA MOD op USB, met waar het menu staat');
klopt(str_contains($ic, 'USB MOD Level|') && str_contains($ic, '20% tot 80%'), 'IC-7300: niveau als percentage');
klopt(str_contains($ic, 'Nagekeken|') && !str_contains($ic, 'uit de handleiding'), 'IC-7300: alles nagekeken');
klopt(str_contains($ic, 'CAT 115.200 baud · PTT via CAT'), 'IC-7300: de snelheid die werkte');
klopt(!str_contains($nl, 'PTT via RTS op poort'), 'geen profiel met PTT via RTS naast USB SEND op OFF');
$ft = stuk($nl, 'ft-991-ft-991a');
klopt(str_contains($ft, 'Deels nagekeken|') && str_contains($ft, '070 DATA IN SELECT|uit de handleiding||REAR|'), 'FT-991A: deels, 070 uit de handleiding');
klopt(str_contains($ft, 'SSTV in FM|') && str_contains($ft, 'Packet in FM|'), 'FT-991A: SSTV en packet in FM apart');
klopt(str_contains(stuk($nl, 'ftx-1'), 'SSTV en packet in FM|') && str_contains(stuk($nl, 'ftx-1'), 'USB of AUTO'), 'FTX-1: gelijke menu\'s één keer, twee goede waarden');
klopt(str_contains(stuk($nl, 'ftx-1'), 'Uit de handleiding|'), 'FTX-1: uit de handleiding');
klopt(str_contains(stuk($nl, 'ftm-200d'), 'SSTV en packet|') && str_contains(stuk($nl, 'ftm-200d'), 'A-BAND FIX'), 'FTM-200D: set zonder CAT');
klopt(stuk($nl, 'ts-2000') === '', "een set zonder menu's staat er niet in");
foreach (['nl', 'en', 'de'] as $taal) {
    $html = do_shortcode("[setprofielen_instellingen taal=\"$taal\"]");
    klopt(!str_contains($html, '{program}') && !preg_match('/ontvangsttest|receive test|Empfangstest/i', $html), "$taal: leesbaar zonder RigReady");
    klopt(substr_count($html, '<details') === substr_count($nl, '<details') && substr_count($html, '<tr>') === substr_count($nl, '<tr>'), "$taal: even compleet");
    klopt(array_keys(SETPROFIELEN_INSTELLINGEN_TEKST[$taal]) === array_keys(SETPROFIELEN_INSTELLINGEN_TEKST['nl']), "$taal: alle teksten");
}
klopt(str_contains(do_shortcode('[setprofielen_instellingen taal="de"]'), 'Dein Programm schaltet das Funkgerät'), 'de: hoofdletter aan het begin van de zin');
klopt(do_shortcode('[setprofielen_instellingen taal="xx"]') === $nl, 'onbekende taal is Nederlands');

// Wat de beheerder verandert, staat meteen op de website, zonder HTML
$id = (int) setprofielen_db()->get_var('SELECT id FROM ' . setprofielen_tabel('sets') . ' WHERE hamlib_model = 3073');
$oud = setprofielen_menus_alle()[$id]['ft8'];
$nieuw = $oud;
$nieuw['checks'][0]['why']['nl'] = 'Anders <b>stil</b>.';
$nieuw['checks'][0]['verified'] = false;
setprofielen_menus_bewaar($id, 'ft8', $nieuw);
$html = do_shortcode('[setprofielen_instellingen]');
klopt(str_contains($html, 'Anders &lt;b&gt;stil&lt;/b&gt;.') && str_contains(stuk($html, 'ic-7300'), 'Deels nagekeken|'), 'wijziging van de beheerder staat er meteen, veilig');
setprofielen_menus_bewaar($id, 'ft8', $oud, true);
klopt(do_shortcode('[setprofielen_instellingen]') === $nl, 'opgeruimd');
exit($fouten ? 1 : 0);
