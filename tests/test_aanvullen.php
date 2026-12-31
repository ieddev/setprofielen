<?php
/**
 * Test van het bijwerken van de plugin als de IC-7610 er al staat uit een melding: er mag geen tweede bij komen.
 * In een lokale WordPress met de plugin; niet voor de echte site, want hij verandert de database.
 *
 *     php tests/test_aanvullen.php /pad/naar/wordpress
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

$db = setprofielen_db();
$ts = setprofielen_tabel('sets');
$tu = setprofielen_tabel('usb');
$tm = setprofielen_tabel('menus');
$rijen = fn(): array => $db->get_results("SELECT id, merk, model, civ_adres, alleen_hf, tips FROM $ts WHERE hamlib_model = 3078", ARRAY_A);

/** Zet de database terug naar voor v0.24.0, met alleen de set uit de melding, en werkt dan bij. */
$bijwerken = function (string $merk, string $model, string $tips) use ($db, $ts, $tu, $tm, $rijen): int {
    foreach ($rijen() as $r) {
        $db->delete($tu, ['set_id' => $r['id']]);
        $db->delete($tm, ['set_id' => $r['id']]);
        $db->delete($ts, ['id' => $r['id']]);
    }
    $id = setprofielen_set_voor_melding(3078, '');
    $db->update($ts, ['merk' => $merk, 'model' => $model, 'tips' => $tips], ['id' => $id]);
    update_option(setprofielen_db_versie_optie(), 15);
    setprofielen_bijwerken_db();
    return $id;
};
$menus = fn(int $id): int => count(setprofielen_menus_alle()[$id]['ft8']['checks'] ?? []);

foreach ([['', 'Hamlib-model 3078', '', 'nog zonder merk'], ['Icom', 'IC-7610', 'Mijn tip', 'door de beheerder benoemd'],
          ['Icom', 'IC 7610', '', 'met een net andere naam']] as [$merk, $model, $tips, $wat]) {
    $id = $bijwerken($merk, $model, $tips);
    $r = $rijen();
    gelijk(1, count($r), "$wat: geen tweede set");
    gelijk([$id, 'Icom', $merk ? $model : 'IC-7610', '98'], [(int) $r[0]['id'], $r[0]['merk'], $r[0]['model'], $r[0]['civ_adres']], "$wat: merk, naam en adres");
    gelijk(5, $menus($id), "$wat: met de menu's");
    if ($tips) {
        gelijk($tips, $r[0]['tips'], "$wat: eigen tips blijven");
    }
}
$id = $bijwerken('', 'Hamlib-model 3078', '');
gelijk('10c4:ea60 IC-7610', implode(' ', $db->get_row("SELECT vid_pid, naam FROM $tu WHERE set_id = $id", ARRAY_A)), 'USB-kenmerk erbij');

// De IC-7300MK2 (v0.26.0) kwam ook eerst als melding binnen, naast een gewone IC-7300 die er al staat
foreach ($db->get_col("SELECT id FROM $ts WHERE hamlib_model = 3094") as $oud) {
    foreach ([$tu, $tm] as $t) {
        $db->delete($t, ['set_id' => $oud]);
    }
    $db->delete($ts, ['id' => $oud]);
}
$id = setprofielen_set_voor_melding(3094, '');
update_option(setprofielen_db_versie_optie(), 17);
setprofielen_bijwerken_db();
$r = $db->get_results("SELECT id, merk, model, civ_adres FROM $ts WHERE hamlib_model = 3094", ARRAY_A);
gelijk([[(string) $id, 'Icom', 'IC-7300MK2', 'B6']], array_map(fn($x) => [(string) $x['id'], $x['merk'], $x['model'], $x['civ_adres']], $r), 'IC-7300MK2: zelfde set, met merk, naam en adres');
gelijk(4, $menus($id), "IC-7300MK2: met de menu's");
gelijk('0c26:0052 IC-7300MK2', implode(' ', $db->get_row("SELECT vid_pid, naam FROM $tu WHERE set_id = $id", ARRAY_A)), 'IC-7300MK2: USB-kenmerk erbij');

// De FT-857 (v0.27.0) stond al in de lijst, maar zonder menu's
$id = (int) $db->get_var("SELECT id FROM $ts WHERE hamlib_model = 1022");
$db->delete($tm, ['set_id' => $id]);
update_option(setprofielen_db_versie_optie(), 18);
setprofielen_bijwerken_db();
gelijk(5, $menus($id), "FT-857: menu's voor FT8 erbij");
exit($fouten ? 1 : 0);
