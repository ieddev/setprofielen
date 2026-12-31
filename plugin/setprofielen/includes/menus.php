<?php
/**
 * Menu's per toepassing, voor RigReady (en later ook andere programma's): welke menu-instellingen van een set tellen
 * voor FT8, SSTV of packet, met uitleg in het Nederlands, Engels en Duits.
 *
 * Los van het veld Controles bij de set: dat blijft voor packet in AX25Chat en gaat via /alle. Deze menu's gaan alleen
 * via /toepassingen. Bewaard per set en toepassing als JSON, in dezelfde vorm als common/data/ in ieddev/rigready:
 *
 *   {"checks": [{"command": "EX070", "name": "070 DATA IN SELECT", "path": "", "values": {"0": "MIC", "1": "REAR"},
 *                "good": [1], "from_hz": 28000000, "firmware": "1.40", "verified": true,
 *                "why": {"nl": "...", "en": "...", "de": "..."}}],
 *    "note": {"nl": "...", "en": "...", "de": "..."}}
 *
 * Een menu zonder command kan de computer niet uitlezen: dan staat in "wanted" wat de gebruiker zelf moet nakijken.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * De toepassingen. Alles wat er vóór versie 0.13.0 was, is packet. ft8 is niet alleen FT8: ook JS8, Hell/PSK/RTTY en KOGGE,
 * want die gebruiken dezelfde menu's, mode en CAT-instellingen van de set. Welk programma het was, staat in 'doel'.
 */
const SETPROFIELEN_TOEPASSINGEN = ['packet' => 'Packet', 'ft8' => 'FT8 / data', 'sstv' => 'SSTV'];
const SETPROFIELEN_TALEN = ['nl' => 'Nederlands', 'en' => 'Engels', 'de' => 'Duits'];
const SETPROFIELEN_MENUS_MAX = 40;

/** 'FT8' -> 'ft8'; leeg -> 'packet'; onbekend -> ''. */
function setprofielen_toepassing($x): string
{
    $t = strtolower(trim(is_scalar($x) ? (string) $x : ''));
    return $t === '' ? 'packet' : (isset(SETPROFIELEN_TOEPASSINGEN[$t]) ? $t : '');
}

/** Eén regel gewone tekst: geen HTML, geen regeleinden. */
function setprofielen_regel($x, int $max): string
{
    return mb_substr(sanitize_text_field(is_scalar($x) ? (string) $x : ''), 0, $max);
}

/** Tekst in drie talen; lege talen vallen weg. */
function setprofielen_talen($x, int $max): array
{
    $uit = [];
    foreach (array_keys(SETPROFIELEN_TALEN) as $taal) {
        $tekst = setprofielen_regel(is_array($x) ? ($x[$taal] ?? '') : '', $max);
        if ($tekst !== '') {
            $uit[$taal] = $tekst;
        }
    }
    return $uit;
}

/** Eén menu nakijken en in de vaste vorm zetten. Geeft [menu, ''] of [null, wat er niet klopt]. */
function setprofielen_menu_schoon(array $in): array
{
    $m = [];
    $command = strtoupper(str_replace(' ', '', setprofielen_regel($in['command'] ?? '', 20)));
    $naam = setprofielen_regel($in['name'] ?? '', 60);
    if ($naam === '') {
        return [null, 'de naam van het menu ontbreekt'];
    }
    // Alleen leesopdrachten: EX met een menunummer (Yaesu) of 1A 05 met een menunummer (Icom). Een langere opdracht zou
    // een waarde achter het nummer kunnen hebben, en dan verandert hij de set.
    if ($command !== '' && !preg_match('/^(EX\d{3,4}|EX\d{6}|1A05\d{4})$/', $command)) {
        return [null, "$naam: opdracht moet EX met een menunummer (Yaesu) of 1A05 met een menunummer (Icom) zijn"];
    }
    if ($command !== '') {
        $m['command'] = $command;
    }
    $m['name'] = $naam;
    if (($pad = setprofielen_regel($in['path'] ?? '', 120)) !== '') {
        $m['path'] = $pad;
    }
    if (($hz = (int) ($in['from_hz'] ?? 0)) > 0) {
        $m['from_hz'] = $hz;
    }
    if (($fw = setprofielen_regel($in['firmware'] ?? '', 20)) !== '') {
        $m['firmware'] = $fw;
    }
    if ($command === '') {
        $m['wanted'] = setprofielen_regel($in['wanted'] ?? '', 60);
        if ($m['wanted'] === '') {
            return [null, "$naam: vul in hoe het menu moet staan (de computer kan het niet uitlezen)"];
        }
    } else {
        $waarden = [];
        foreach (is_array($in['values'] ?? null) ? $in['values'] : [] as $k => $v) {
            $v = setprofielen_regel($v, 40);
            if (!preg_match('/^\d{1,4}$/', (string) $k) || $v === '') {
                return [null, "$naam: waarden moeten een getal en een naam hebben, bijv. 1=USB"];
            }
            $waarden[(string) $k] = $v;
        }
        if ($waarden) {
            $m['values'] = $waarden;
        }
        $goed = array_values(array_map('intval', is_array($in['good'] ?? null) ? $in['good'] : []));
        $bereik = array_values(array_map('intval', is_array($in['range'] ?? null) ? $in['range'] : []));
        if ($bereik) {
            if (count($bereik) !== 2 || $bereik[0] > $bereik[1] || $waarden) {
                return [null, "$naam: een bereik is laagste-hoogste, bijv. 20-80, en gaat niet samen met namen bij de waarden"];
            }
            $m['range'] = $bereik;
        } elseif ($goed) {
            if ($waarden && array_diff(array_map('strval', $goed), array_map('strval', array_keys($waarden)))) {
                return [null, "$naam: de goede waarde staat niet bij de waarden"];
            }
            $m['good'] = $goed;
        }
    }
    $m['verified'] = !empty($in['verified']);
    $m['why'] = setprofielen_talen($in['why'] ?? null, 400);
    if (!isset($m['why']['nl']) && !isset($m['why']['en'])) {
        return [null, "$naam: de uitleg ontbreekt (minstens Nederlands of Engels)"];
    }
    return [$m, ''];
}

/** De menu's van één set en toepassing nakijken. Geeft [gegevens, []] of [null, [fouten]]. */
function setprofielen_menus_schoon(array $in): array
{
    $uit = ['checks' => []];
    $fouten = [];
    foreach (array_slice(array_values(is_array($in['checks'] ?? null) ? $in['checks'] : []), 0, SETPROFIELEN_MENUS_MAX) as $c) {
        [$m, $fout] = is_array($c) ? setprofielen_menu_schoon($c) : [null, 'geen menu'];
        if ($m) {
            $uit['checks'][] = $m;
        } else {
            $fouten[] = $fout;
        }
    }
    $noot = setprofielen_talen($in['note'] ?? null, 600);
    if ($noot) {
        $uit['note'] = $noot;
    }
    return $fouten ? [null, $fouten] : [$uit, []];
}

function setprofielen_menus_json(array $gegevens): string
{
    return (string) wp_json_encode($gegevens, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Uit de database lezen. values blijft een object in JSON, ook als de sleutels 0, 1, 2 zijn. */
function setprofielen_menus_uit(string $json): array
{
    $d = json_decode($json, true);
    $d = is_array($d) ? $d : [];
    $d['checks'] = is_array($d['checks'] ?? null) ? $d['checks'] : [];
    foreach ($d['checks'] as &$c) {
        if (isset($c['values'])) {
            $c['values'] = (object) $c['values'];
        }
    }
    return $d;
}

/** Bewaren (vervangt wat er stond). $start: de tekst komt uit de startvulling en mag later vanzelf vervangen worden. */
function setprofielen_menus_bewaar(int $set_id, string $toepassing, array $gegevens, bool $start = false): bool
{
    foreach ($gegevens['checks'] as &$c) {
        if (isset($c['values'])) {
            $c['values'] = (object) $c['values'];
        }
    }
    unset($c);
    $json = setprofielen_menus_json($gegevens);
    $db = setprofielen_db();
    // Opgeslagen zonder iets te veranderen: zo laten, dan blijft het bijwerken uit de startvulling werken.
    if (!$start && $json === $db->get_var($db->prepare('SELECT gegevens FROM ' . setprofielen_tabel('menus') .
        ' WHERE set_id = %d AND toepassing = %s', $set_id, $toepassing))) {
        return true;
    }
    return false !== $db->query($db->prepare('INSERT INTO ' . setprofielen_tabel('menus') . ' (set_id, toepassing, gegevens, start, bijgewerkt)
        VALUES (%d, %s, %s, %s, %s) ON DUPLICATE KEY UPDATE gegevens = VALUES(gegevens), start = VALUES(start),
        bijgewerkt = VALUES(bijgewerkt)', $set_id, $toepassing, $json, $start ? sha1($json) : '', setprofielen_nu()));
}

/** Alle menu's: [set_id => [toepassing => gegevens]]. */
function setprofielen_menus_alle(): array
{
    $uit = [];
    foreach (setprofielen_db()->get_results('SELECT * FROM ' . setprofielen_tabel('menus') .
        " ORDER BY set_id, FIELD(toepassing, 'ft8', 'sstv', 'packet')", ARRAY_A) ?: [] as $r) {
        $uit[(int) $r['set_id']][$r['toepassing']] = setprofielen_menus_uit($r['gegevens']);
    }
    return $uit;
}

/** Een niveau van een Icom (0-255) in procent, naar beneden afgerond zoals op het scherm van de set. Gelijk aan percent() in RigReady. */
function setprofielen_icom_procent(int $waarde): int
{
    return intdiv($waarde * 100, 255);
}

/** Een menuwaarde zoals de set hem toont: de naam van de keuze, een percentage (niveau bij Icom) of het getal. */
function setprofielen_menu_waarde(array $check, int $waarde): string
{
    $namen = (array) ($check['values'] ?? []);
    if ($namen) {
        return (string) ($namen[(string) $waarde] ?? $waarde);
    }
    return str_starts_with($check['command'], '1A') ? setprofielen_icom_procent($waarde) . '%' : (string) $waarde;
}

/**
 * De menustanden uit een melding ('EX062=1, EX070=0') naast het advies van nu, met dezelfde regels als RigReady (judge() in
 * common/rig_menus.py). $menus: van setprofielen_menus_alle(). SSTV bouwt net als in RigReady voort op FT8.
 * Geeft per menu [opdracht, naam, waarde, advies, wijkt_af, telt_niet, nagekeken]. Zonder vaste goede waarde (een
 * geluidsniveau) of zonder advies wijkt een menu nooit af. Een menu met from_hz telt alleen bij FM: was de set volgens
 * $mode (Hamlib-naam) niet in FM, dan staat een andere waarde bij telt_niet in plaats van bij wijkt_af.
 */
function setprofielen_menus_beoordeel(string $gemeld, array $menus, int $set_id, string $toepassing, string $mode = ''): array
{
    $checks = [];
    foreach ($toepassing === 'sstv' ? ['ft8', 'sstv'] : [$toepassing] as $t) {
        foreach ($menus[$set_id][$t]['checks'] ?? [] as $c) {
            if (!empty($c['command'])) {
                $checks[$c['command']] = $c;
            }
        }
    }
    $uit = [];
    preg_match_all('/([0-9A-Z]+)=(\d+)/', $gemeld, $m, PREG_SET_ORDER);
    foreach ($m as [, $opdracht, $waarde]) {
        $waarde = (int) $waarde;
        $c = $checks[$opdracht] ?? null;
        $advies = '';
        $af = false;
        if ($c && !empty($c['range'])) {
            $icom = str_starts_with($opdracht, '1A');
            $x = $icom ? setprofielen_icom_procent($waarde) : $waarde;
            $advies = $c['range'][0] . '-' . $c['range'][1] . ($icom ? '%' : '');
            $af = $x < $c['range'][0] || $x > $c['range'][1];
        } elseif ($c && !empty($c['good'])) {
            $advies = implode(' of ', array_map(fn($g) => setprofielen_menu_waarde($c, (int) $g), $c['good']));
            $af = !in_array($waarde, $c['good'], true);
        }
        $telt_niet = $af && !empty($c['from_hz']) && $mode !== '' && !str_contains($mode, 'FM');
        $uit[] = ['opdracht' => $opdracht, 'naam' => $c['name'] ?? $opdracht,
            'waarde' => $c ? setprofielen_menu_waarde($c, $waarde) : (string) $waarde,
            'advies' => $advies, 'wijkt_af' => $af && !$telt_niet, 'telt_niet' => $telt_niet, 'nagekeken' => !empty($c['verified'])];
    }
    return $uit;
}

/** '070 DATA IN SELECT: MIC, advies REAR (uit de handleiding)' voor een menu dat afwijkt, of '... REAR, telt alleen bij FM'. */
function setprofielen_menu_afwijking(array $b): string
{
    return "{$b['naam']}: {$b['waarde']}, advies {$b['advies']}" . ($b['telt_niet'] ? ', telt alleen bij FM' : '') . ($b['nagekeken'] ? '' : ' (uit de handleiding)');
}

/**
 * Menu's uit de startvulling (menus-start.json) erbij zetten. Wat er nog niet is, komt erbij; wat nog precies de vorige
 * startvulling is, wordt vervangen; wat de beheerder zelf opsloeg, ook leeg, blijft zoals het is.
 */
function setprofielen_menus_startvulling(): void
{
    $data = json_decode((string) file_get_contents(SETPROFIELEN_MAP . '/includes/menus-start.json'), true);
    $db = setprofielen_db();
    $ts = setprofielen_tabel('sets');
    $tm = setprofielen_tabel('menus');
    $klaar = false;
    foreach (is_array($data) ? $data['applications'] : [] as $toepassing => $sets) {
        foreach ($sets as $s) {
            [$gegevens, $fouten] = setprofielen_menus_schoon($s);
            if (!$gegevens) {
                error_log("Setprofielen: startvulling $toepassing: " . implode('; ', $fouten));
                continue;
            }
            $ids = isset($s['hamlib_model'])
                ? $db->get_col($db->prepare("SELECT id FROM $ts WHERE hamlib_model = %d", $s['hamlib_model']))
                : $db->get_col($db->prepare("SELECT id FROM $ts WHERE CONCAT(merk, ' ', model) = %s", $s['name']));
            foreach ($ids as $id) {
                $rij = $db->get_row($db->prepare("SELECT gegevens, start FROM $tm WHERE set_id = %d AND toepassing = %s",
                    $id, $toepassing), ARRAY_A);
                if ($rij && ($rij['start'] === '' || $rij['start'] !== sha1($rij['gegevens']))) {
                    continue;
                }
                setprofielen_menus_bewaar((int) $id, $toepassing, $gegevens, true);
                $klaar = true;
            }
        }
    }
    if ($klaar) {
        setprofielen_versie_omhoog();
    }
}

/** CI-V-adressen van de Icoms (standaard van de fabriek), alleen waar nog niets staat. */
function setprofielen_civ_startvulling(): void
{
    $db = setprofielen_db();
    foreach ([3081 => 'A2', 3073 => '94', 3094 => 'B6', 3078 => '98', 3085 => 'A4', 3070 => '88', 3068 => '7C', 3044 => '60', 3071 => '8C'] as $model => $adres) {
        $db->update(setprofielen_tabel('sets'), ['civ_adres' => $adres], ['hamlib_model' => $model, 'civ_adres' => '']);
    }
}

/**
 * Alles voor GET /toepassingen: per set (alleen met een merk) de menu's per toepassing en de CAT-instellingen die voor
 * andere stations werkten. Veldnamen in het Engels, want RigReady leest dit rechtstreeks.
 */
function setprofielen_toepassingen(): array
{
    $db = setprofielen_db();
    $menus = setprofielen_menus_alle();
    $usb = [];
    foreach ($db->get_results('SELECT * FROM ' . setprofielen_tabel('usb') . ' ORDER BY id', ARRAY_A) ?: [] as $u) {
        $usb[(int) $u['set_id']][] = ['vid_pid' => $u['vid_pid'], 'name' => $u['naam']];
    }
    $prof = [];
    foreach ($db->get_results('SELECT * FROM ' . setprofielen_tabel('profielen') .
        " WHERE status IN ('bevestigd', 'goedgekeurd')", ARRAY_A) ?: [] as $p) {
        $prof[(int) $p['set_id']][] = $p;
    }
    $uit = [];
    foreach ($db->get_results('SELECT * FROM ' . setprofielen_tabel('sets') . " WHERE merk <> '' ORDER BY merk, model", ARRAY_A) ?: [] as $s) {
        $id = (int) $s['id'];
        $uit[] = [
            'id' => $id,
            'hamlib_model' => (int) $s['hamlib_model'],
            'brand' => $s['merk'],
            'model' => $s['model'],
            'yaesu_id' => array_values(array_filter(explode(',', $s['yaesu_id']))),
            'civ_address' => $s['civ_adres'],
            'usb' => $usb[$id] ?? [],
            'worked' => array_map(fn($p) => [
                'application' => $p['toepassing'],
                'platform' => $p['platform'],
                'baud' => (int) $p['cat_baud'],
                'handshake' => $p['cat_handshake'] === 'geen' ? 'none' : '',
                'ptt' => $p['ptt_methode'],
                'connection' => ['' => '', 'digirig' => 'digirig', 'geluidskaart' => 'soundcard'][$p['aansluiting']] ?? 'other',
                'hamlib_min' => $p['hamlib_min'],
                'approved' => $p['status'] === 'goedgekeurd',
                'works' => (int) $p['werkt'],
                'failed' => (int) $p['mislukt'],
            ], setprofielen_orden($prof[$id] ?? [])),
            'applications' => (object) ($menus[$id] ?? []),
        ];
    }
    return [
        'format' => 1,
        'version' => (int) get_option('setprofielen_versie', 1),
        'updated' => (string) get_option('setprofielen_bijgewerkt', ''),
        'transceivers' => $uit,
    ];
}
