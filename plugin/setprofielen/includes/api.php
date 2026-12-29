<?php
/**
 * De API voor AX25Chat, Noodnet, WeSC (en elk programma op Setprofielen → Instellingen), onder /wp-json/setprofielen/v1/:
 *
 *   GET  /alle       alle sets met hun USB-kenmerken en (bevestigde/goedgekeurde) profielen; met ETag
 *   GET  /profielen  profielen voor de USB-apparaten van de vrager, beste eerst
 *   GET  /sets       lijst merk/model (keuzelijst)
 *   GET  /toepassingen  voor RigReady: menu's per toepassing (FT8, SSTV, packet) en CAT-instellingen die werkten; met ETag
 *   POST /melding    "dit profiel werkte" of "werkte niet", na een test in het programma
 *   POST /probleem   knop Probleem melden: beschrijving + logboeken, wordt doorgemaild (zie probleem.php)
 *
 * Bij een melding wordt geen roepnaam, naam, e-mail of IP-adres opgeslagen. Vult de gebruiker zelf een roepnaam in voor de
 * deelnemerslijst op de website, dan komt die in een aparte tabel, los van de melding (zie deelnemers.php). Het IP-adres wordt alleen gebruikt voor de
 * daglimiet, als hash met een zout dat elke dag anders is; die tabel wordt elke dag geleegd.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SETPROFIELEN_NS = 'setprofielen/v1';

function setprofielen_rest_routes(): void
{
    register_rest_route(SETPROFIELEN_NS, '/alle', [
        'methods' => 'GET',
        'callback' => 'setprofielen_api_alle',
        'permission_callback' => '__return_true',
    ]);
    register_rest_route(SETPROFIELEN_NS, '/profielen', [
        'methods' => 'GET',
        'callback' => 'setprofielen_api_profielen',
        'permission_callback' => '__return_true',
    ]);
    register_rest_route(SETPROFIELEN_NS, '/toepassingen', [
        'methods' => 'GET',
        'callback' => 'setprofielen_api_toepassingen',
        'permission_callback' => '__return_true',
    ]);
    register_rest_route(SETPROFIELEN_NS, '/sets', [
        'methods' => 'GET',
        'callback' => 'setprofielen_api_sets',
        'permission_callback' => '__return_true',
    ]);
    register_rest_route(SETPROFIELEN_NS, '/melding', [
        'methods' => 'POST',
        'callback' => 'setprofielen_api_melding',
        'permission_callback' => '__return_true',
    ]);
    register_rest_route(SETPROFIELEN_NS, '/probleem', [
        'methods' => 'POST',
        'callback' => 'setprofielen_api_probleem',
        'permission_callback' => '__return_true',
    ]);
}

function setprofielen_fout(string $tekst, int $status = 400): WP_REST_Response
{
    return new WP_REST_Response(['ok' => false, 'fout' => $tekst], $status);
}

/** GET /alle. Stuurt het programma If-None-Match met de vorige ETag mee en is er niets veranderd: 304 zonder inhoud. */
function setprofielen_api_alle(WP_REST_Request $req): WP_REST_Response
{
    return setprofielen_lijst_antwoord($req, 'sp-', 'setprofielen_alles');
}

/** GET /toepassingen: wat RigReady nodig heeft (zie setprofielen_toepassingen in menus.php). */
function setprofielen_api_toepassingen(WP_REST_Request $req): WP_REST_Response
{
    return setprofielen_lijst_antwoord($req, 'spt-', 'setprofielen_toepassingen');
}

function setprofielen_lijst_antwoord(WP_REST_Request $req, string $soort, callable $maak): WP_REST_Response
{
    $etag = '"' . $soort . (int) get_option('setprofielen_versie', 1) . '"';
    $ongewijzigd = trim((string) $req->get_header('if_none_match')) === $etag;
    $r = $ongewijzigd ? new WP_REST_Response(null, 304) : new WP_REST_Response($maak());
    setprofielen_tel($req, $ongewijzigd);
    $r->header('ETag', $etag);
    $r->header('Cache-Control', 'no-cache');   // altijd vers (ETag maakt het goedkoop); geen tussencache
    return $r;
}

/** De usb-parameter: herhaald (usb[]=...) of één tekst met | ertussen. */
function setprofielen_usb_param($x): array
{
    if (is_array($x)) {
        $lijst = $x;
    } else {
        $lijst = explode('|', (string) $x);
    }
    return array_slice(array_values(array_filter(array_map('strval', $lijst))), 0, 12);
}

/**
 * GET /profielen?usb=10c4:ea70 Silicon Labs CP2105|08bb:2901 USB Audio CODEC&platform=windows&hamlib=4.7.2
 *   &yaesu_id=0462&model=1037&ook_nieuw=1&toepassing=ft8   (zonder toepassing: packet)
 */
function setprofielen_api_profielen(WP_REST_Request $req): WP_REST_Response
{
    $usb = setprofielen_usb_param($req->get_param('usb'));
    $yaesu = preg_match('/^\d{4}$/', (string) $req->get_param('yaesu_id')) ? (string) $req->get_param('yaesu_id') : '';
    $model = (int) $req->get_param('model');
    $platform = strtolower((string) $req->get_param('platform'));
    $platform = in_array($platform, SETPROFIELEN_PLATFORMS, true) ? $platform : '';
    $hamlib = preg_match('/^\d{1,2}(\.\d{1,3}){0,2}/', (string) $req->get_param('hamlib'), $m) ? $m[0] : '';
    $statussen = $req->get_param('ook_nieuw') ? ['nieuw', 'bevestigd', 'goedgekeurd'] : SETPROFIELEN_ZICHTBAAR;
    $toepassing = setprofielen_toepassing($req->get_param('toepassing'));
    if ($toepassing === '') {
        return setprofielen_fout('toepassing moet ' . implode(', ', array_keys(SETPROFIELEN_TOEPASSINGEN)) . ' zijn.');
    }
    if (!$usb && !$yaesu && !$model) {
        return setprofielen_fout('Geef usb, yaesu_id of model mee.');
    }
    $sets = setprofielen_zoek_sets($usb, $yaesu, $model);
    $uit = [];
    if ($sets) {
        $db = setprofielen_db();
        $ids = implode(',', array_map('intval', array_keys($sets)));
        $st = implode(',', array_fill(0, count($statussen), '%s'));
        $pf = setprofielen_platforms_voor($platform);
        $pfin = implode(',', array_fill(0, count($pf), '%s'));
        $rijen = $db->get_results($db->prepare(
            'SELECT * FROM ' . setprofielen_tabel('profielen') .
            " WHERE set_id IN ($ids) AND status IN ($st) AND platform IN ($pfin) AND toepassing = %s",
            ...array_merge($statussen, $pf, [$toepassing])
        ), ARRAY_A) ?: [];
        $rijen = array_filter($rijen, fn($r) => setprofielen_hamlib_ok($r['hamlib_min'], $hamlib));
        $setrijen = [];
        foreach ($db->get_results('SELECT * FROM ' . setprofielen_tabel('sets') . " WHERE id IN ($ids)", ARRAY_A) as $s) {
            $setrijen[(int) $s['id']] = setprofielen_set_uit($s);
        }
        foreach (setprofielen_orden(array_values($rijen), $platform) as $r) {
            $p = setprofielen_profiel_uit($r);
            $p['set'] = $setrijen[(int) $r['set_id']] ?? null;
            $p['gevonden_via'] = $sets[(int) $r['set_id']] ?? '';
            $uit[] = $p;
        }
        // Sets zonder (passend) profiel: wel de tips en kenmerken meegeven.
        $met = array_unique(array_map(fn($p) => $p['set']['id'] ?? 0, $uit));
        $zonder = array_values(array_filter($setrijen, fn($s) => !in_array($s['id'], $met, true)));
    }
    $r = new WP_REST_Response([
        'versie' => (int) get_option('setprofielen_versie', 1),
        'profielen' => $uit,
        'sets_zonder_profiel' => $zonder ?? [],
    ]);
    $r->header('Cache-Control', 'no-cache');   // altijd vers (ETag maakt het goedkoop); geen tussencache
    return $r;
}

/** GET /sets: voor een keuzelijst "mijn set". Alleen sets met een merk (automatisch gemaakte sets nog niet). */
function setprofielen_api_sets(): WP_REST_Response
{
    $db = setprofielen_db();
    $rijen = $db->get_results('SELECT * FROM ' . setprofielen_tabel('sets') . " WHERE merk <> '' ORDER BY merk, model",
        ARRAY_A) ?: [];
    $r = new WP_REST_Response(['versie' => (int) get_option('setprofielen_versie', 1),
        'sets' => array_map('setprofielen_set_uit', $rijen)]);
    $r->header('Cache-Control', 'no-cache');   // altijd vers (ETag maakt het goedkoop); geen tussencache
    return $r;
}

/** Daglimiet per IP-adres (als hash). Geeft true als het mag. */
function setprofielen_limiet_ok(): bool
{
    $db = setprofielen_db();
    $t = setprofielen_tabel('limiet');
    $dag = gmdate('Y-m-d');
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $hash = hash('sha256', $ip . '|' . wp_salt('nonce') . '|' . $dag);
    $db->query($db->prepare("DELETE FROM $t WHERE dag < %s", $dag));
    $db->query($db->prepare("INSERT INTO $t (ip, dag, aantal) VALUES (%s, %s, 1)
        ON DUPLICATE KEY UPDATE aantal = aantal + 1", $hash, $dag));
    $aantal = (int) $db->get_var($db->prepare("SELECT aantal FROM $t WHERE ip = %s AND dag = %s", $hash, $dag));
    return $aantal <= (int) get_option('setprofielen_limiet', 20);
}

/**
 * POST /melding, JSON:
 * {
 *   "installatie": "willekeurig nummer van deze installatie (8-64 tekens)",
 *   "programma": "AX25Chat", "versie": "win-v0.31", "platform": "windows", "hamlib": "4.7.2",
 *   "usb": "10c4:ea70 Silicon Labs CP2105 Dual USB to UART Bridge Controller",   (de USB-chip van de CAT-poort)
 *   "yaesu_id": "0462",                                                            (mag leeg)
 *   "profiel": {"cat_model": 1037, "cat_baud": 38400, "cat_handshake": "", "ptt_methode": "CAT", "ptt_letter": "",
 *               "cat_mode": "PKTUSB", "modem": "300", "txdelay_ms": 300, "geluid": "USB Audio CODEC"},
 *   "uitkomst": "werkt",                                                            (of "mislukt")
 *   "toepassing": "ft8", "doel": "WSJT-X",                       (mag weg: dan is het packet; doel = het programma dat ermee werkt)
 *   "firmware": "1.40", "menus": {"EX070": 1, "EX072": 1}        (mogen weg; de waarden die de set zelf teruggaf)
 * }
 */
function setprofielen_api_melding(WP_REST_Request $req): WP_REST_Response
{
    $in = $req->get_json_params();
    if (!is_array($in)) {
        return setprofielen_fout('Stuur JSON.');
    }
    $inst = (string) ($in['installatie'] ?? '');
    if (!preg_match('/^[A-Za-z0-9\-]{8,64}$/', $inst)) {
        return setprofielen_fout('installatie ontbreekt of is ongeldig.');
    }
    $programma = (string) ($in['programma'] ?? '');
    if (!in_array($programma, setprofielen_programmas(), true)) {
        return setprofielen_fout('programma moet ' . implode(' of ', setprofielen_programmas()) . ' zijn.');
    }
    $uitkomst = (string) ($in['uitkomst'] ?? '');
    if (!in_array($uitkomst, ['werkt', 'mislukt'], true)) {
        return setprofielen_fout("uitkomst moet 'werkt' of 'mislukt' zijn.");
    }
    $platform = strtolower((string) ($in['platform'] ?? ''));
    if (!in_array($platform, ['pi', 'linux', 'windows'], true)) {
        return setprofielen_fout('platform moet pi, linux of windows zijn.');
    }
    $prof = is_array($in['profiel'] ?? null) ? $in['profiel'] : [];
    $prof['platform'] = $platform;                 // een melding geldt voor het eigen platform
    $prof['toepassing'] = $in['toepassing'] ?? '';
    [$p, $fout] = setprofielen_controleer_profiel($prof);
    if (!$p) {
        return setprofielen_fout($fout);
    }
    if ($programma === 'RigReady' && $p['toepassing'] === 'packet') {
        // RigReady test alleen zenden en ontvangen, geen pakketten; AX25Chat meldt packet zelf als het echt werkt.
        return setprofielen_fout('Voor packet komt de melding van AX25Chat zelf.');
    }
    $roepnaam = '';
    if (($in['roepnaam'] ?? '') !== '') {                // alleen als de gebruiker op de deelnemerslijst wil
        $roepnaam = setprofielen_roepnaam($in['roepnaam']);
        if ($roepnaam === '') {
            return setprofielen_fout('roepnaam klopt niet: 3 tot 10 letters en cijfers.');
        }
    }
    $doel = setprofielen_schoon_tekst($in['doel'] ?? '', 20);
    $firmware = setprofielen_schoon_tekst($in['firmware'] ?? '', 20);
    $menus = setprofielen_menus_melding($in['menus'] ?? null);
    $yaesu = preg_match('/^\d{4}$/', (string) ($in['yaesu_id'] ?? '')) ? (string) $in['yaesu_id'] : '';
    $usb = setprofielen_usb((string) ($in['usb'] ?? ''));
    $versie = setprofielen_schoon_tekst($in['versie'] ?? '', 30);
    $hamlib = preg_match('/^\d{1,2}(\.\d{1,3}){0,2}/', (string) ($in['hamlib'] ?? ''), $m) ? $m[0] : '';
    if (!setprofielen_limiet_ok()) {
        return setprofielen_fout('Te veel meldingen vandaag vanaf dit adres. Probeer het morgen opnieuw.', 429);
    }

    $db = setprofielen_db();
    if ($p['cat_model'] === 0) {
        // Set zonder CAT (bijv. UV-5R met een DigiRig): de gebruiker koos de set uit /sets of typte de naam.
        $set_id = setprofielen_set_zonder_cat((int) ($in['set_id'] ?? 0), (string) ($in['set_naam'] ?? ''));
        if (!$set_id) {
            return setprofielen_fout('Kies de set (set_id uit /sets) of vul de naam in (set_naam).');
        }
    } else {
        $set_id = setprofielen_set_voor_melding($p['cat_model'], $yaesu);
    }
    $sleutel = setprofielen_sleutel($set_id, $p);
    $tp = setprofielen_tabel('profielen');
    $profiel = $db->get_row($db->prepare("SELECT * FROM $tp WHERE sleutel = %s", $sleutel), ARRAY_A);
    if (!$profiel) {
        // Dezelfde instellingen staan er al voor alle platforms, of met een minimale Hamlib-versie (bijv. uit de
        // startvulling): dan telt de melding daar mee in plaats van een dubbel profiel te maken.
        $profiel = $db->get_row($db->prepare("SELECT * FROM $tp WHERE set_id = %d AND toepassing = %s AND platform IN (%s, 'alle')
            AND cat_model = %d AND cat_baud = %d AND cat_handshake = %s AND ptt_methode = %s AND ptt_letter = %s
            AND cat_mode = %s AND modem = %s AND aansluiting = %s ORDER BY (platform = %s) DESC, id LIMIT 1",
            $set_id, $p['toepassing'], $p['platform'], $p['cat_model'], $p['cat_baud'], $p['cat_handshake'], $p['ptt_methode'],
            $p['ptt_letter'], $p['cat_mode'], $p['modem'], $p['aansluiting'], $p['platform']), ARRAY_A);
    }
    if (!$profiel) {
        if ($uitkomst === 'mislukt') {
            // Een mislukte proef met een combinatie die nergens in staat: niets om bij te tellen.
            return new WP_REST_Response(['ok' => true, 'uitleg' => 'Dank je. Dit profiel stond nog niet in de lijst.']);
        }
        $db->insert($tp, array_merge($p, [
            'set_id' => $set_id, 'sleutel' => $sleutel, 'status' => 'nieuw', 'bron' => 'melding',
            'aangemaakt' => setprofielen_nu(), 'bijgewerkt' => setprofielen_nu(),
        ]));
        $profiel = $db->get_row($db->prepare("SELECT * FROM $tp WHERE sleutel = %s", $sleutel), ARRAY_A);
        if (!$profiel) {
            return setprofielen_fout('Opslaan lukte niet.', 500);
        }
        $nieuw_profiel = true;
    }
    $pid = (int) $profiel['id'];
    $tm = setprofielen_tabel('meldingen');
    $hash = hash('sha256', $inst . '|' . wp_salt('auth'));
    // Eén stem per installatie per profiel; een nieuwe melding vervangt de vorige (bijv. eerst mislukt, nu werkt). Werkt het
    // ook met een ander programma (WSJT-X, daarna KOGGE Chat), dan blijven ze allebei in doel staan.
    $db->query($db->prepare("INSERT INTO $tm (profiel_id, installatie, programma, versie, platform, hamlib, usb, yaesu_id,
        uitkomst, datum, doel, firmware, menus) VALUES (%d, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
        ON DUPLICATE KEY UPDATE doel = IF(uitkomst <> VALUES(uitkomst), VALUES(doel),
            IF(VALUES(doel) = '' OR FIND_IN_SET(VALUES(doel), REPLACE(doel, ', ', ',')) OR CHAR_LENGTH(doel) > 98, doel,
            CONCAT_WS(', ', NULLIF(doel, ''), VALUES(doel)))), uitkomst = VALUES(uitkomst), versie = VALUES(versie), hamlib = VALUES(hamlib),
        usb = VALUES(usb), datum = VALUES(datum), firmware = VALUES(firmware), menus = VALUES(menus)",
        $pid, $hash, $programma, $versie, $platform, $hamlib, $usb ? trim($usb[0] . ' ' . $usb[1]) : '', $yaesu,
        $uitkomst, setprofielen_nu(), $doel, $firmware, $menus));
    $status = setprofielen_tel_opnieuw($pid);
    if (!empty($nieuw_profiel)) {
        setprofielen_mail_nieuw($pid);
    }
    // Alleen bij CAT hoort de USB-chip bij de set; bij een DigiRig is het de chip van de DigiRig. En alleen bij packet:
    // AX25Chat zoekt met deze kenmerken, dus die lijst verandert niet door een FT8-melding.
    if ($p['toepassing'] === 'packet' && in_array($status, SETPROFIELEN_ZICHTBAAR, true) && $usb && $p['cat_model'] > 0) {
        setprofielen_koppel_usb($set_id, $usb);
    }
    $deelnemer = $roepnaam !== '' && $uitkomst === 'werkt' ? ['deelnemer' => setprofielen_deelnemer_erbij($roepnaam, $set_id)] : [];
    return new WP_REST_Response($deelnemer + [
        'ok' => true,
        'profiel_id' => $pid,
        'status' => $status,
        'uitleg' => $status === 'nieuw'
            ? 'Dank je. Het profiel wordt gedeeld zodra nog een station het bevestigt of de beheerder het goedkeurt.'
            : 'Dank je. Je melding telt mee.',
    ]);
}

/** De uitgelezen menuwaarden uit een melding: {"EX070": 1} -> 'EX070=1, EX072=1'. Alleen geldige opdrachten en getallen. */
function setprofielen_menus_melding($in): string
{
    $uit = [];
    foreach (array_slice(is_array($in) ? $in : [], 0, SETPROFIELEN_MENUS_MAX, true) as $k => $v) {
        if (preg_match('/^(EX|1A05)\d{3,6}$/', (string) $k) && is_int($v) && $v >= 0 && $v <= 99999) {
            $uit[] = "$k=$v";
        }
    }
    return implode(', ', $uit);
}

/**
 * Het set-nummer voor een set zonder CAT: een bestaande set (id uit /sets), of op naam ('Baofeng UV-5R' of 'UV-5R').
 * Onbekende naam: een nieuwe set zonder merk; de beheerder geeft hem later een merk (tot dan niet in /sets). 0 = niets.
 */
function setprofielen_set_zonder_cat(int $id, string $naam): int
{
    $db = setprofielen_db();
    $ts = setprofielen_tabel('sets');
    if ($id > 0 && (int) $db->get_var($db->prepare("SELECT id FROM $ts WHERE id = %d", $id))) {
        return $id;
    }
    $naam = setprofielen_schoon_tekst($naam, 60);
    if ($naam === '') {
        return 0;
    }
    $id = (int) $db->get_var($db->prepare("SELECT id FROM $ts WHERE LOWER(CONCAT(merk, ' ', model)) = LOWER(%s)
        OR LOWER(model) = LOWER(%s) ORDER BY (merk <> '') DESC, id LIMIT 1", $naam, $naam));
    if ($id) {
        return $id;
    }
    $db->insert($ts, ['merk' => '', 'model' => $naam, 'hamlib_model' => 0, 'yaesu_id' => '', 'tips' => '', 'controles' => '',
        'bijgewerkt' => setprofielen_nu()]);
    return (int) $db->insert_id;
}

/** Het set-nummer voor een melding: via het Yaesu-ID, anders het Hamlib-model; onbekend -> nieuwe set zonder merk. */
function setprofielen_set_voor_melding(int $model, string $yaesu): int
{
    $db = setprofielen_db();
    $ts = setprofielen_tabel('sets');
    if ($yaesu !== '') {
        $id = (int) $db->get_var($db->prepare("SELECT id FROM $ts WHERE FIND_IN_SET(%s, yaesu_id) LIMIT 1", $yaesu));
        if ($id) {
            return $id;
        }
    }
    $id = (int) $db->get_var($db->prepare("SELECT id FROM $ts WHERE hamlib_model = %d ORDER BY id LIMIT 1", $model));
    if ($id) {
        return $id;
    }
    // Nog onbekend: de beheerder geeft hem later een merk en naam (tot dan niet in /sets).
    $db->insert($ts, ['merk' => '', 'model' => "Hamlib-model $model", 'hamlib_model' => $model,
        'yaesu_id' => $yaesu, 'tips' => '', 'controles' => '', 'bijgewerkt' => setprofielen_nu()]);
    return (int) $db->insert_id;
}

/** werkt/mislukt opnieuw tellen; 'nieuw' wordt 'bevestigd' bij genoeg verschillende installaties. Geeft de status. */
function setprofielen_tel_opnieuw(int $pid): string
{
    $db = setprofielen_db();
    $tm = setprofielen_tabel('meldingen');
    $tp = setprofielen_tabel('profielen');
    $werkt = (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM $tm WHERE profiel_id = %d AND uitkomst = 'werkt'", $pid));
    $mislukt = (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM $tm WHERE profiel_id = %d AND uitkomst = 'mislukt'", $pid));
    $status = (string) $db->get_var($db->prepare("SELECT status FROM $tp WHERE id = %d", $pid));
    $oud = $status;
    $p = $db->get_row($db->prepare("SELECT geluid, cat_model FROM $tp WHERE id = %d", $pid), ARRAY_A) ?: [];
    // Een geluidskaart die niet van de set lijkt (DisplayLink, HDMI, webcam ...): niet vanzelf bevestigen.
    if ($status === 'nieuw' && setprofielen_geluid_letop($p) === ''
        && $werkt >= max(1, (int) get_option('setprofielen_drempel', 2))) {
        $status = 'bevestigd';
    }
    $db->update($tp, ['werkt' => $werkt, 'mislukt' => $mislukt, 'status' => $status, 'bijgewerkt' => setprofielen_nu()],
        ['id' => $pid]);
    if (in_array($status, SETPROFIELEN_ZICHTBAAR, true) || $oud !== $status) {
        setprofielen_versie_omhoog();
    }
    return $status;
}

/**
 * Het USB-kenmerk van de CAT-poort aan de set koppelen (alleen bij een bevestigd profiel). Staat de modelnaam
 * van de set in de apparaatnaam (Icom: 'IC-705'), dan wordt die naam erbij bewaard, zodat 10c4:ea60 niet op
 * elke Icom past.
 */
function setprofielen_koppel_usb(int $set_id, array $usb): void
{
    [$vp, $naam] = $usb;
    $db = setprofielen_db();
    $tu = setprofielen_tabel('usb');
    $model = strtolower((string) $db->get_var($db->prepare('SELECT model FROM ' . setprofielen_tabel('sets') .
        ' WHERE id = %d', $set_id)));
    $kern = strtok($model, ' /') ?: '';
    $sleutelnaam = ($kern !== '' && (str_contains($naam, $kern) || str_contains(str_replace('-', '', $naam),
        str_replace('-', '', $kern)))) ? strtoupper($kern) : '';
    $bestaat = (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM $tu WHERE set_id = %d AND vid_pid = %s", $set_id, $vp));
    if (!$bestaat) {
        $db->insert($tu, ['set_id' => $set_id, 'vid_pid' => $vp, 'naam' => $sleutelnaam]);
        setprofielen_versie_omhoog();
    }
}
