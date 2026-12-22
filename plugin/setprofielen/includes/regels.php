<?php
/**
 * Regels: wat een geldig profiel is, hoe profielen geordend worden en hoe ze naar buiten gaan (JSON).
 */

if (!defined('ABSPATH')) {
    exit;
}

const SETPROFIELEN_PLATFORMS = ['alle', 'pi', 'linux', 'windows'];
const SETPROFIELEN_STATUS = ['nieuw', 'bevestigd', 'goedgekeurd', 'afgekeurd'];
const SETPROFIELEN_ZICHTBAAR = ['bevestigd', 'goedgekeurd'];         // wat de API standaard geeft
const SETPROFIELEN_BAUD = [1200, 2400, 4800, 9600, 19200, 38400, 57600, 115200];
const SETPROFIELEN_PTT = ['CAT', 'RTS', 'DTR', 'VOX'];
const SETPROFIELEN_MODE = ['', 'PKTFM', 'PKTUSB', 'PKTLSB', 'FM'];
/** Hoe een set zonder CAT aan de computer hangt ('' = de set zelf, met CAT). */
const SETPROFIELEN_AANSLUITING = ['', 'digirig', 'geluidskaart', 'anders'];
const SETPROFIELEN_MODEM = ['', 'auto', '300', '1200', '9600'];
/** Programma's die meldingen mogen sturen (aan te passen op Setprofielen → Instellingen). */
function setprofielen_programmas(): array
{
    $lijst = array_map('trim', explode(',', (string) get_option('setprofielen_programmas', 'AX25Chat,RigReady,Noodnet,WeSC')));
    return array_values(array_filter($lijst, fn($x) => (bool) preg_match('/^[A-Za-z0-9_\-]{2,20}$/', $x)));
}

/**
 * Een profiel (array uit een melding, de beheerpagina of een import) controleren en netjes maken.
 * Geeft [profiel, ''] of [null, foutmelding].
 */
function setprofielen_controleer_profiel(array $in): array
{
    $p = [];
    $p['toepassing'] = setprofielen_toepassing($in['toepassing'] ?? '');
    if ($p['toepassing'] === '') {
        return [null, 'toepassing moet ' . implode(', ', array_keys(SETPROFIELEN_TOEPASSINGEN)) . ' zijn'];
    }
    $model = (int) ($in['cat_model'] ?? 0);
    $aansl = strtolower((string) ($in['aansluiting'] ?? ''));
    if (!in_array($aansl, SETPROFIELEN_AANSLUITING, true)) {
        return [null, 'aansluiting moet leeg, digirig, geluidskaart of anders zijn'];
    }
    $zonder_cat = $model === 0 && $aansl !== '';
    if (!$zonder_cat && ($model < 1 || $model > 99999)) {
        return [null, 'cat_model moet een Hamlib-modelnummer zijn (1-99999), of 0 met een aansluiting (set zonder CAT)'];
    }
    $p['cat_model'] = $model;
    $p['aansluiting'] = $aansl;
    $baud = $zonder_cat ? 0 : (int) ($in['cat_baud'] ?? 0);
    if (!$zonder_cat && !in_array($baud, SETPROFIELEN_BAUD, true)) {
        return [null, 'cat_baud moet een van ' . implode(', ', SETPROFIELEN_BAUD) . ' zijn'];
    }
    $p['cat_baud'] = $baud;
    $hs = (string) ($in['cat_handshake'] ?? '');
    if (!in_array($hs, ['', 'geen'], true)) {
        return [null, "cat_handshake moet '' of 'geen' zijn"];
    }
    $p['cat_handshake'] = $hs;
    $ptt = strtoupper((string) ($in['ptt_methode'] ?? 'CAT'));
    if (!in_array($ptt, SETPROFIELEN_PTT, true)) {
        return [null, 'ptt_methode moet ' . implode('/', SETPROFIELEN_PTT) . ' zijn'];
    }
    if ($zonder_cat && $ptt === 'CAT') {
        return [null, 'een set zonder CAT zendt via RTS, DTR of VOX'];
    }
    $p['ptt_methode'] = $ptt;
    $letter = strtoupper((string) ($in['ptt_letter'] ?? ''));
    if (!in_array($letter, ['', 'A', 'B'], true)) {
        return [null, "ptt_letter moet '', A of B zijn"];
    }
    $p['ptt_letter'] = $letter;
    $mode = strtoupper((string) ($in['cat_mode'] ?? ''));
    if (!in_array($mode, SETPROFIELEN_MODE, true)) {
        return [null, 'cat_mode moet leeg of ' . implode('/', array_filter(SETPROFIELEN_MODE)) . ' zijn'];
    }
    $p['cat_mode'] = $mode;
    $modem = strtolower((string) ($in['modem'] ?? ''));
    if (!in_array($modem, SETPROFIELEN_MODEM, true)) {
        return [null, 'modem moet leeg, auto, 300, 1200 of 9600 zijn'];
    }
    $p['modem'] = $modem;
    $tx = (int) ($in['txdelay_ms'] ?? 0);
    if ($tx < 0 || $tx > 2000) {
        return [null, 'txdelay_ms moet tussen 0 en 2000 liggen'];
    }
    $p['txdelay_ms'] = $tx;
    $p['geluid'] = setprofielen_schoon_tekst($in['geluid'] ?? '', 60);
    $hm = (string) ($in['hamlib_min'] ?? '');
    if ($hm !== '' && !preg_match('/^\d{1,2}(\.\d{1,3}){0,2}$/', $hm)) {
        return [null, 'hamlib_min moet een versie zijn, bijv. 4.7'];
    }
    $p['hamlib_min'] = $hm;
    $pf = strtolower((string) ($in['platform'] ?? 'alle'));
    if (!in_array($pf, SETPROFIELEN_PLATFORMS, true)) {
        return [null, 'platform moet ' . implode('/', SETPROFIELEN_PLATFORMS) . ' zijn'];
    }
    $p['platform'] = $pf;
    return [$p, ''];
}

/**
 * Lijkt de geluidskaart van een profiel niet van de set te komen (dock, scherm, webcam, headset ...)? Dan de reden,
 * anders ''. Zo'n profiel wordt niet vanzelf bevestigd: de beheerder beslist. Realtek / High Definition Audio
 * (ingebouwd in de PC) is alleen verdacht bij een set met CAT: die heeft vrijwel altijd een eigen USB-geluidskaart.
 */
function setprofielen_geluid_verdacht(string $geluid, int $cat_model = 0): string
{
    $g = strtolower($geluid);
    $regels = [
        '/displaylink|\bdock\b|docking|thunderbolt/' => 'dock of USB-scherm',
        '/hdmi|displayport|nvidia|\bamd\b|intel\(r\) display/' => 'beeldscherm via HDMI of DisplayPort',
        '/webcam|camera|\bcam\b|lifecam|brio|\bc(170|270|310|505|920|922|930)\b/' => 'webcam',
        '/headset|headphone|koptelefoon|jabra|plantronics|poly |airpods|bluetooth|hands-free|handsfree/' => 'headset',
    ];
    foreach ($regels as $patroon => $wat) {
        if (preg_match($patroon, $g)) {
            return $wat;
        }
    }
    if ($cat_model > 0 && preg_match('/realtek|high definition audio|smart sound|conexant/', $g)) {
        return 'ingebouwde geluidskaart van de PC, terwijl de set eigen USB-geluid heeft';
    }
    return '';
}

/** 'let op: geluidskaart lijkt niet van de set (dock of USB-scherm)' of ''. */
function setprofielen_geluid_letop(array $p): string
{
    $wat = setprofielen_geluid_verdacht((string) ($p['geluid'] ?? ''), (int) ($p['cat_model'] ?? 0));
    return $wat === '' ? '' : "let op: geluidskaart lijkt niet van de set ($wat)";
}

/** Alleen gewone tekens, ingekort. Voor velden die van buiten komen. */
function setprofielen_schoon_tekst($x, int $max): string
{
    $x = is_scalar($x) ? (string) $x : '';
    $x = preg_replace('/[^\p{L}\p{N} .,:;()\/\-_+#]/u', '', $x) ?? '';
    return mb_substr(trim($x), 0, $max);
}

/** Dezelfde combinatie geeft dezelfde sleutel: zo telt een tweede melding mee bij het bestaande profiel. */
function setprofielen_sleutel(int $set_id, array $p): string
{
    $delen = [$set_id, $p['platform'], $p['cat_model'], $p['cat_baud'], $p['cat_handshake'], $p['ptt_methode'],
        $p['ptt_letter'], $p['cat_mode'], $p['modem'], $p['hamlib_min']];
    if (($p['aansluiting'] ?? '') !== '') {
        $delen[] = $p['aansluiting'];          // alleen dan: zo blijven de sleutels van bestaande profielen gelijk
    }
    if (($p['toepassing'] ?? 'packet') !== 'packet') {
        $delen[] = 'toepassing=' . $p['toepassing'];
    }
    return sha1(implode('|', $delen));
}

/** '10c4:ea70 Silicon Labs CP2105' -> ['10c4:ea70', 'silicon labs cp2105']; ongeldig -> null. */
function setprofielen_usb(string $tekst): ?array
{
    if (!preg_match('/^\s*([0-9a-f]{4}):([0-9a-f]{4})\b(.*)$/i', $tekst, $m)) {
        return null;
    }
    return [strtolower($m[1] . ':' . $m[2]), strtolower(setprofielen_schoon_tekst($m[3], 200))];
}

/** Welke platforms passen bij het platform van de vrager (een Pi is ook Linux). */
function setprofielen_platforms_voor(string $platform): array
{
    return match ($platform) {
        'pi' => ['alle', 'linux', 'pi'],
        'linux' => ['alle', 'linux'],
        'windows' => ['alle', 'windows'],
        default => SETPROFIELEN_PLATFORMS,
    };
}

/** Kan deze Hamlib het profiel aan? Onbekende Hamlib-versie: ja. */
function setprofielen_hamlib_ok(string $min, string $heeft): bool
{
    return $min === '' || $heeft === '' || version_compare($heeft, $min, '>=');
}

/** Rangorde: goedgekeurd boven bevestigd boven nieuw; dan precies het platform; dan werkt min mislukt. */
function setprofielen_score(array $p, string $platform = ''): int
{
    $status = ['goedgekeurd' => 3000, 'bevestigd' => 2000, 'nieuw' => 1000][$p['status']] ?? 0;
    $precies = ($platform !== '' && $p['platform'] === $platform) ? 500 : 0;
    $linux = ($platform === 'pi' && $p['platform'] === 'linux') ? 250 : 0;
    return $status + $precies + $linux + min(400, (int) $p['werkt'] * 10) - min(900, (int) $p['mislukt'] * 20);
}

function setprofielen_orden(array $lijst, string $platform = ''): array
{
    usort($lijst, fn($a, $b) => setprofielen_score($b, $platform) <=> setprofielen_score($a, $platform)
        ?: (int) $a['id'] <=> (int) $b['id']);
    return $lijst;
}

/** Een profielrij uit de database zoals de API hem geeft. */
function setprofielen_profiel_uit(array $r): array
{
    return [
        'id' => (int) $r['id'],
        'platform' => $r['platform'],
        'cat_model' => (int) $r['cat_model'],
        'cat_baud' => (int) $r['cat_baud'],
        'cat_handshake' => $r['cat_handshake'],
        'ptt_methode' => $r['ptt_methode'],
        'ptt_letter' => $r['ptt_letter'],
        'cat_mode' => $r['cat_mode'],
        'modem' => $r['modem'],
        'txdelay_ms' => (int) $r['txdelay_ms'],
        'geluid' => $r['geluid'],
        'aansluiting' => $r['aansluiting'] ?? '',
        'hamlib_min' => $r['hamlib_min'],
        'status' => $r['status'],
        'werkt' => (int) $r['werkt'],
        'mislukt' => (int) $r['mislukt'],
        'notitie' => $r['notitie'],
    ];
}

function setprofielen_set_uit(array $s): array
{
    return [
        'id' => (int) $s['id'],
        'merk' => $s['merk'],
        'model' => $s['model'],
        'hamlib_model' => (int) $s['hamlib_model'],
        'yaesu_id' => array_values(array_filter(explode(',', $s['yaesu_id']))),
        'alleen_hf' => (bool) $s['alleen_hf'],
        'geen_hf' => (bool) $s['geen_hf'],
        'tips' => $s['tips'],
        'controles' => (string) ($s['controles'] ?? ''),
    ];
}

/**
 * Alle sets met hun USB-kenmerken en profielen (voor /alle en de export). 'profielen' is altijd alleen packet: AX25Chat kent
 * geen toepassing en zou een FT8-profiel (PKTUSB) voor packet gebruiken. $export: ook de rest, in eigen velden.
 */
function setprofielen_alles(array $statussen = SETPROFIELEN_ZICHTBAAR, bool $export = false): array
{
    $db = setprofielen_db();
    $sets = $db->get_results('SELECT * FROM ' . setprofielen_tabel('sets') . ' ORDER BY merk, model', ARRAY_A) ?: [];
    $usb = $db->get_results('SELECT * FROM ' . setprofielen_tabel('usb') . ' ORDER BY id', ARRAY_A) ?: [];
    $in = implode(',', array_fill(0, count($statussen), '%s'));
    $prof = $statussen ? $db->get_results($db->prepare(
        'SELECT * FROM ' . setprofielen_tabel('profielen') . " WHERE status IN ($in) ORDER BY id",
        ...$statussen
    ), ARRAY_A) : [];
    $menus = $export ? setprofielen_menus_alle() : [];
    $uit = [];
    foreach ($sets as $s) {
        $set = setprofielen_set_uit($s);
        $set['usb'] = [];
        foreach ($usb as $u) {
            if ((int) $u['set_id'] === (int) $s['id']) {
                $set['usb'][] = ['vid_pid' => $u['vid_pid'], 'naam' => $u['naam']];
            }
        }
        $eigen = array_filter($prof ?: [], fn($p) => (int) $p['set_id'] === (int) $s['id']);
        $packet = array_filter($eigen, fn($p) => $p['toepassing'] === 'packet');
        $set['profielen'] = array_map('setprofielen_profiel_uit', setprofielen_orden(array_values($packet)));
        if ($export) {
            $set['civ_adres'] = $s['civ_adres'];
            $set['profielen_toepassing'] = array_map(fn($p) => ['toepassing' => $p['toepassing']] + setprofielen_profiel_uit($p),
                setprofielen_orden(array_values(array_diff_key($eigen, $packet))));
            $set['menus'] = (object) ($menus[(int) $s['id']] ?? []);
        }
        $uit[] = $set;
    }
    return [
        'formaat' => 1,
        'versie' => (int) get_option('setprofielen_versie', 1),
        'bijgewerkt' => (string) get_option('setprofielen_bijgewerkt', ''),
        'bron' => home_url('/'),
        'sets' => $uit,
    ];
}

/**
 * Sets die passen bij de USB-apparaten en/of Yaesu-ID of Hamlib-model van de vrager. Geeft [set_id => reden].
 * Een USB-kenmerk met een naam (bijv. 10c4:ea60 + 'IC-9700') past alleen als die naam in de apparaatnaam staat;
 * zonder naam (bijv. 10c4:ea70, de CP2105 van Yaesu) past het op elke set met dat kenmerk.
 */
function setprofielen_zoek_sets(array $usb_lijst, string $yaesu_id = '', int $model = 0): array
{
    $db = setprofielen_db();
    $gevonden = [];
    foreach ($usb_lijst as $tekst) {
        $u = setprofielen_usb((string) $tekst);
        if (!$u) {
            continue;
        }
        [$vp, $naam] = $u;
        $rijen = $db->get_results($db->prepare('SELECT set_id, naam FROM ' . setprofielen_tabel('usb') .
            ' WHERE vid_pid = %s AND set_id > 0', $vp), ARRAY_A) ?: [];
        foreach ($rijen as $r) {
            $kern = strtolower($r['naam']);
            $vrij = str_replace('-', '', $kern);
            if ($kern === '' || str_contains($naam, $kern) || str_contains(str_replace('-', '', $naam), $vrij)) {
                $gevonden[(int) $r['set_id']] = "usb $vp";
            }
        }
    }
    if ($yaesu_id !== '') {
        // Het ID-antwoord is exact: dan alleen die set (de CP2105 zit in meerdere Yaesu's).
        $sets = $db->get_col($db->prepare('SELECT id FROM ' . setprofielen_tabel('sets') .
            ' WHERE FIND_IN_SET(%s, yaesu_id)', $yaesu_id));
        if ($sets) {
            $gevonden = [];
            foreach ($sets as $id) {
                $gevonden[(int) $id] = "yaesu_id $yaesu_id";
            }
        }
    }
    if ($model > 0) {
        foreach ($db->get_col($db->prepare('SELECT id FROM ' . setprofielen_tabel('sets') .
            ' WHERE hamlib_model = %d', $model)) as $id) {
            $gevonden[(int) $id] = "model $model";
        }
    }
    return $gevonden;
}

/*
 * Controles: menu-instellingen die een programma via CAT uitleest en controleert (alleen lezen).
 * Eén per regel: opdracht | naam | goed | waarden | als | uitleg. Regels die met # beginnen zijn commentaar.
 *   opdracht  Yaesu/Kenwood: de tekstopdracht zonder ; (bijv. EX075). Icom: de CI-V-opdracht in hex zonder FE FE,
 *             adres en FD (bijv. 1A050116).
 *   goed      leeg = alleen laten zien; 3 of 2,3 (een van deze); 55-70 (van-tot); 20-80% (Icom-niveau 0-255 als procent).
 *   waarden   namen bij de getallen, bijv. 1=DATA 2=USB.
 *   als       alleen controleren als het past: mode=FM|DATA, ptt=CAT|RTS|DTR|VOX, modem=300|1200|9600|auto,
 *             systeem=pi|linux|windows; meer keuzes met komma (ptt=RTS,DTR), meer voorwaarden met een spatie.
 */

/** De geldige regels als [opdracht, naam, goed, waarden, als, uitleg]. */
function setprofielen_controle_regels(string $tekst): array
{
    $uit = [];
    foreach (preg_split('/\r?\n/', $tekst) as $regel) {
        $regel = trim($regel);
        if ($regel === '' || $regel[0] === '#') {
            continue;
        }
        $v = setprofielen_controle_regel($regel);
        if (is_array($v)) {
            $uit[] = $v;
        }
    }
    return $uit;
}

/** Eén regel ontleden: array met 6 velden, of een tekst met wat er niet klopt. */
function setprofielen_controle_regel(string $regel)
{
    $v = array_map('trim', explode('|', $regel));
    if (count($v) > 6) {                                   // een | in de uitleg mag
        $v = array_merge(array_slice($v, 0, 5), [implode(' | ', array_slice($v, 5))]);
    }
    $v = array_pad($v, 6, '');
    [$opdracht, $naam, $goed, , $als] = $v;
    $opdracht = strtoupper(str_replace(' ', '', $opdracht));
    $v[0] = $opdracht;
    if (!preg_match('/^[A-Z]{2}[0-9A-Z]{0,10}$/', $opdracht) && !preg_match('/^([0-9A-F]{2}){1,6}$/', $opdracht)) {
        return 'opdracht niet herkend (Yaesu bijv. EX075, Icom bijv. 1A050116)';
    }
    if ($naam === '') {
        return 'naam ontbreekt';
    }
    if ($goed !== '' && !preg_match('/^(\d+(,\d+)*|\d+-\d+%?)$/', str_replace(' ', '', $goed))) {
        return 'goed niet herkend (bijv. 2 of 1,2 of 55-70 of 20-80%)';
    }
    $v[2] = str_replace(' ', '', $goed);
    foreach (preg_split('/\s+/', $als, -1, PREG_SPLIT_NO_EMPTY) as $x) {
        if (!preg_match('/^(mode|ptt|modem|systeem)=[A-Za-z0-9]+(,[A-Za-z0-9]+)*$/', $x)) {
            return "voorwaarde '$x' niet herkend (mode=, ptt=, modem= of systeem=)";
        }
    }
    return $v;
}

/** Bij opslaan: regels netjes zetten; een regel die niet klopt blijft staan met '# fout: ...' ervoor. */
function setprofielen_schoon_controles(string $tekst): string
{
    $uit = [];
    foreach (preg_split('/\r?\n/', sanitize_textarea_field($tekst)) as $regel) {
        $regel = trim($regel);
        if ($regel === '') {
            continue;
        }
        if ($regel[0] === '#') {
            $uit[] = $regel;
            continue;
        }
        $v = setprofielen_controle_regel($regel);
        $uit[] = is_array($v) ? rtrim(implode(' | ', $v), ' |') : "# fout: $v: $regel";
    }
    return implode("\n", $uit);
}
