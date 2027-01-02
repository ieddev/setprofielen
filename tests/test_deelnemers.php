<?php
/**
 * Test van de deelnemerslijst in een lokale WordPress met de plugin (vers geactiveerd).
 *
 *     php tests/test_deelnemers.php /pad/naar/wordpress
 *
 * Niet voor de echte site: de test zet nepdeelnemers en een nepprofiel in de database en haalt ze daarna weer weg.
 */
$_SERVER['HTTP_HOST'] = '127.0.0.1:8099';
$_SERVER['REMOTE_ADDR'] = '192.0.2.7';          // eigen daglimiet, los van de andere tests
define('WP_ADMIN', true);                       // dan laadt de plugin ook wat bij wp-admin hoort
require rtrim($argv[1] ?? '', '/') . '/wp-load.php';

$fouten = 0;
function klopt(bool $goed, string $wat): void
{
    global $fouten;
    echo ($goed ? 'ok    ' : 'FOUT  ') . $wat . "\n";
    $fouten += $goed ? 0 : 1;
}

$mails = [];
add_filter('pre_wp_mail', function ($niets, $mail) use (&$mails) {
    $mails[] = $mail;
    return true;
}, 10, 2);

function meld(array $velden): array
{
    $req = new WP_REST_Request('POST', '/setprofielen/v1/melding');
    $req->set_header('Content-Type', 'application/json');
    $req->set_body(wp_json_encode($velden + ['installatie' => 'test-deelnemers', 'programma' => 'RigReady', 'versie' => '0.32',
        'platform' => 'linux', 'toepassing' => 'ft8', 'doel' => 'WSJT-X', 'uitkomst' => 'werkt',
        'profiel' => ['cat_model' => 3073, 'cat_baud' => 19200, 'ptt_methode' => 'CAT', 'cat_mode' => 'PKTUSB']]));
    $r = rest_do_request($req);
    return [$r->get_status(), $r->get_data()];
}

$db = setprofielen_db();
$td = setprofielen_tabel('deelnemers');
$rij = fn(string $r) => $db->get_results($db->prepare("SELECT * FROM $td WHERE roepnaam = %s", $r), ARRAY_A);
$pagina = fn(string $taal = 'nl') => do_shortcode("[setprofielen_deelnemers taal=\"$taal\"]");

foreach (['pd3pam' => 'PD3PAM', ' PA7HS/p ' => 'PA7HS', 'NL13494' => 'NL13494', '4X1ABC' => '4X1ABC', 'gert' => '', '12345' => '', 'A1' => '',
    'PD3PAM<b>' => '', "PD3PAM\n" => 'PD3PAM', 'koop nu 1 !' => '', '' => ''] as $in => $uit) {
    klopt(setprofielen_roepnaam($in) === $uit, 'roepnaam ' . json_encode($in));
}
klopt(setprofielen_roepnaam(['PD3PAM']) === '', 'roepnaam moet tekst zijn');
klopt(str_contains($pagina(), 'nog niemand') && str_contains($pagina('en'), 'nobody') && str_contains($pagina('de'), 'niemand auf der Liste'), 'lege lijst in drie talen');

[$st, $a] = meld([]);
klopt($st === 200 && !isset($a['deelnemer']) && !$db->get_var("SELECT COUNT(*) FROM $td"), 'zonder roepnaam komt er niets op de lijst');
$pid = $a['profiel_id'];
[$st, $a] = meld(['roepnaam' => 'geen call']);
klopt($st === 400 && str_contains($a['fout'], 'roepnaam'), 'onzin wordt geweigerd');
[$st, $a] = meld(['roepnaam' => 'pd9zzz']);
klopt($st === 200 && $a['deelnemer'] === 'nieuw' && $a['ok'] === true, 'met roepnaam: nieuw');
klopt(!$mails, 'de mails wachten tot het antwoord weg is');
setprofielen_mails_versturen();
klopt(count(array_filter($mails, fn($m) => str_contains($m['subject'], 'Nieuw profiel'))) === 1, 'daarna gaat de mail over het nieuwe profiel');
klopt(count(array_filter($mails, fn($m) => str_contains($m['subject'], 'PD9ZZZ'))) === 1, 'er gaat één mail naar de beheerder');
klopt(!str_contains($pagina(), 'PD9ZZZ'), 'nieuw staat niet op de website');
klopt(setprofielen_deelnemers_nieuw() === 1, 'telt mee in het bolletje');
klopt(!str_contains(json_encode($db->get_results('SELECT * FROM ' . setprofielen_tabel('meldingen'), ARRAY_A)), 'PD9ZZZ')
    && !str_contains(json_encode(setprofielen_alles()) . json_encode(setprofielen_toepassingen()), 'PD9ZZZ'), 'niet bij de meldingen en niet in de API');

$id = (int) $rij('PD9ZZZ')[0]['id'];
$db->update($td, ['status' => 'afgekeurd'], ['id' => $id]);
[, $a] = meld(['roepnaam' => 'PD9ZZZ']);
klopt($a['deelnemer'] === 'afgekeurd' && count($rij('PD9ZZZ')) === 1 && !str_contains($pagina(), 'PD9ZZZ'), 'afgekeurd blijft afgekeurd');
setprofielen_mails_versturen();
klopt(count(array_filter($mails, fn($m) => str_contains($m['subject'], 'PD9ZZZ'))) === 1, 'en geeft geen tweede mail');
meld(['roepnaam' => 'PD9YYY', 'uitkomst' => 'mislukt']);
klopt(!$rij('PD9YYY'), 'mislukt: niet op de lijst');

$sets = array_flip(setprofielen_setnamen());
setprofielen_deelnemer_erbij('PD9ZZZ', $sets['Icom IC-7300'], 'goedgekeurd');
setprofielen_deelnemer_erbij('PD9ZZZ', $sets['Icom IC-9700'], 'goedgekeurd');
setprofielen_deelnemer_erbij('PA9AAA', $sets['Yaesu FT-818'], 'goedgekeurd');
$tekst = preg_replace('/\s+/', ' ', strip_tags(preg_replace('~<style>.*?</style>~s', '', str_replace('<', ' <', $pagina()))));
klopt(trim($tekst) === 'PA9AAA Yaesu FT-818 PD9ZZZ Icom IC-7300 Icom IC-9700', 'goedgekeurd: op roepnaam, met de sets');
klopt($pagina('xx') === $pagina(), 'onbekende taal is Nederlands');

ob_start();
setprofielen_tab_deelnemers();
$tab = ob_get_clean();
klopt(substr_count($tab, 'PD9ZZZ</strong>') === 2 && str_contains($tab, 'deelnemer_weg'), 'tabblad in wp-admin');

$db->query("DELETE FROM $td WHERE roepnaam IN ('PD9ZZZ', 'PA9AAA')");
$db->delete(setprofielen_tabel('meldingen'), ['profiel_id' => $pid]);
$db->delete(setprofielen_tabel('profielen'), ['id' => $pid]);
klopt(str_contains($pagina(), 'nog niemand'), 'opgeruimd');
exit($fouten ? 1 : 0);
