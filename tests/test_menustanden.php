<?php
/**
 * Test van het vergelijken van gemelde menustanden met het advies, in een lokale WordPress met de plugin (vers geactiveerd).
 *
 *     php tests/test_menustanden.php /pad/naar/wordpress
 *
 * Leest alleen: verandert niets in de database.
 */
$_SERVER['HTTP_HOST'] = '127.0.0.1:8099';
require rtrim($argv[1] ?? '', '/') . '/wp-load.php';

$fouten = 0;
function gelijk($verwacht, $echt, string $wat): void
{
    global $fouten;
    $goed = $verwacht === $echt;
    echo ($goed ? 'ok    ' : 'FOUT  ') . $wat . ($goed ? '' : ': ' . var_export($echt, true)) . "\n";
    $fouten += $goed ? 0 : 1;
}

$menus = setprofielen_menus_alle();
$id = fn(int $model): int => (int) setprofielen_db()->get_var(setprofielen_db()->prepare(
    'SELECT id FROM ' . setprofielen_tabel('sets') . ' WHERE hamlib_model = %d', $model));
$af = fn(string $gemeld, int $model, string $toepassing, string $mode = ''): array => array_values(array_map('setprofielen_menu_afwijking',
    array_filter(setprofielen_menus_beoordeel($gemeld, $menus, $id($model), $toepassing, $mode), fn($b) => $b['wijkt_af'])));

gelijk([], $af('EX062=1, EX070=1, EX072=1, EX073=50', 1035, 'ft8'), 'FT-991A volgens het advies');
gelijk(['070 DATA IN SELECT: MIC, advies REAR (uit de handleiding)', '072 DATA PORT SELECT: DATA, advies USB'],
    $af('EX062=1, EX070=0, EX072=0, EX073=3', 1035, 'ft8'), 'FT-991A: 070 en 072 wijken af, 073 (niveau) nooit');
gelijk(['MOD SOURCE: Bluetooth, advies USB of AUTO (uit de handleiding)'], $af('EX010413=2', 1051, 'ft8'), 'twee goede waarden');
gelijk([], $af('EX010413=3', 1051, 'ft8'), 'de tweede goede waarde is ook goed');
gelijk([], $af('1A050065=128', 3073, 'ft8'), 'niveau bij Icom binnen het bereik (50%)');
gelijk(['USB MOD Level: 10%, advies 20-80%'], $af('1A050065=26', 3073, 'ft8'), 'niveau bij Icom buiten het bereik');
gelijk(['070 DATA IN SELECT: MIC, advies REAR (uit de handleiding)', '077 FM PKT PORT SELECT: DATA, advies USB'],
    $af('EX070=0, EX077=0', 1035, 'sstv'), 'SSTV bouwt voort op FT8');
gelijk([], $af('EX070=1, EX074=0', 1035, 'sstv', 'PKTUSB'), '074 telt niet bij SSTV in USB-data');
gelijk(['074 FM MIC SELECT: MIC, advies REAR (uit de handleiding)'], $af('EX070=1, EX074=0', 1035, 'sstv', 'PKTFM'), '074 telt wel in FM');
gelijk(['070 DATA IN SELECT: MIC, advies REAR (uit de handleiding)'], $af('EX070=0, EX074=0', 1035, 'sstv', 'PKTUSB'), '070 telt in elke mode');
gelijk('074 FM MIC SELECT: MIC, advies REAR, telt alleen bij FM (uit de handleiding)<br>077 FM PKT PORT SELECT: USB',
    setprofielen_menus_cel('EX074=0, EX077=1', $menus, $id(1035), 'sstv', 'PKTUSB'), 'dat staat er dan bij, niet oranje');
gelijk([], $af('EX010414=1, EX010417=0, EX010415=50, EX010411=50', 1049, 'ft8', 'PKTUSB'), 'FT-710 volgens het advies');
gelijk('RPTT SELECT: DAKY, advies OFF (uit de handleiding)', $af('EX010414=3, EX010417=3', 1049, 'ft8', 'PKTUSB')[0] ?? '', 'FT-710: RPTT SELECT wijkt af');
foreach ([1040, 1044] as $m) {
    gelijk([], $af('EX010413=1, EX010414=1, EX010416=0, EX010410=0, EX010415=50, EX010411=50', $m, 'ft8', 'PKTUSB'), "FTDX101 ($m) volgens het advies");
    gelijk(['REAR SELECT: DATA, advies USB (uit de handleiding)'], $af('EX010413=1, EX010414=0', $m, 'ft8', 'PKTUSB'), "FTDX101 ($m): REAR SELECT op de fabrieksstand");
}
gelijk([], $af('1A050092=3, 1A050095=0, 1A050089=128, 1A050082=128, 1A050115=1', 3078, 'ft8', 'PKTUSB'), 'IC-7610 volgens het advies');
gelijk(['50%', '50%', '51%', '0%', '100%'], array_map(fn($w) => setprofielen_menu_waarde(['command' => '1A050089'], $w), [128, 130, 131, 0, 255]), 'procenten naar beneden afgerond, zoals op de set');
gelijk(['DATA1 MOD: ACC, advies USB'], $af('1A050092=1', 3078, 'ft8', 'PKTUSB'), 'IC-7610: DATA1 MOD op de fabrieksstand');
gelijk([], $af('1A050085=1, 1A050096=0, 1A050081=128, 1A050070=128', 3094, 'ft8', 'PKTUSB'), 'IC-7300MK2 volgens het advies');
gelijk(['DATA MOD: ACC, advies USB (uit de handleiding)'], $af('1A050085=2', 3094, 'ft8', 'PKTUSB'), 'IC-7300MK2: DATA MOD op ACC');
gelijk([], $af('EX999=5', 1035, 'ft8'), 'een menu zonder advies wijkt niet af');
gelijk([], setprofielen_menus_beoordeel('', $menus, 0, ''), 'geen menustanden');
gelijk('<strong style="color:#996800">070 DATA IN SELECT: MIC, advies REAR (uit de handleiding)</strong><br>062 DATA MODE: OTHERS',
    setprofielen_menus_cel('EX062=1, EX070=0', $menus, $id(1035), 'ft8'), 'wat afwijkt staat bovenaan');
exit($fouten ? 1 : 0);
