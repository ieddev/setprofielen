<?php
/**
 * Shortcode [setprofielen_instellingen]: per set de menu's en hoe ze moeten staan, om zelf over te nemen op de set.
 *
 *   [setprofielen_instellingen]            alle sets waarvan de menu's bekend zijn (tabblad Menu's)
 *   [setprofielen_instellingen taal="en"]  in het Engels, of in het Duits met taal="de"
 *
 * Voor wie RigReady of AX25Chat niet kan gebruiken, bijvoorbeeld op een Mac. Dezelfde gegevens als /toepassingen, dus wat de
 * beheerder op het tabblad Menu's verandert, staat meteen op de website. Een bezoeker kan een menu niet laten uitlezen: daarom
 * staat bij elk menu dat nog niemand met het scherm van een echte set vergeleek, dat het uit de handleiding komt.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SETPROFIELEN_INSTELLINGEN_TEKST = [
    'nl' => [
        'leeg' => 'De lijst met instellingen is nu niet beschikbaar.',
        'kies' => 'Klik op je set.',
        'nagekeken' => 'Nagekeken', 'deels' => 'Deels nagekeken', 'handleiding' => 'Uit de handleiding',
        'nagekeken_uitleg' => 'alle menu\'s zijn vergeleken met het scherm van een echte set.',
        'deels_uitleg' => 'een deel van de menu\'s is vergeleken met een echte set. Bij de rest staat "uit de handleiding".',
        'handleiding_uitleg' => 'nog niet vergeleken met een echte set. Er kan een fout in zitten.',
        'menu' => 'Menu', 'zet_op' => 'Zet op', 'waarom' => 'Waarom',
        'afregelen' => 'zelf afregelen', 'tot' => 'tot', 'of' => 'of', 'vanaf' => 'vanaf firmware',
        'uit_handleiding' => 'uit de handleiding',
        'data' => 'Digitale modes: FT8, SSTV en packet', 'sstv' => 'SSTV', 'packet' => 'Packet', 'beide' => 'SSTV en packet', 'fm' => 'in FM',
        'werkte' => 'Zo werkte het bij een ander station:', 'programma' => 'je programma',
        'let_op' => 'Let op:',
    ],
    'en' => [
        'leeg' => 'The list of settings is not available right now.',
        'kies' => 'Click your transceiver.',
        'nagekeken' => 'Checked', 'deels' => 'Partly checked', 'handleiding' => 'From the manual',
        'nagekeken_uitleg' => 'all menus were compared with the screen of a real transceiver.',
        'deels_uitleg' => 'some menus were compared with a real transceiver. The others say "from the manual".',
        'handleiding_uitleg' => 'not yet compared with a real transceiver. There may be a mistake in it.',
        'menu' => 'Menu', 'zet_op' => 'Set to', 'waarom' => 'Why',
        'afregelen' => 'adjust yourself', 'tot' => 'to', 'of' => 'or', 'vanaf' => 'from firmware',
        'uit_handleiding' => 'from the manual',
        'data' => 'Digital modes: FT8, SSTV and packet', 'sstv' => 'SSTV', 'packet' => 'Packet', 'beide' => 'SSTV and packet', 'fm' => 'in FM',
        'werkte' => 'This worked for another station:', 'programma' => 'your program',
        'let_op' => 'Note:',
    ],
    'de' => [
        'leeg' => 'Die Liste der Einstellungen ist gerade nicht verfügbar.',
        'kies' => 'Klicke auf dein Funkgerät.',
        'nagekeken' => 'Geprüft', 'deels' => 'Teilweise geprüft', 'handleiding' => 'Aus dem Handbuch',
        'nagekeken_uitleg' => 'alle Menüs wurden mit der Anzeige eines echten Funkgeräts verglichen.',
        'deels_uitleg' => 'ein Teil der Menüs wurde mit einem echten Funkgerät verglichen. Bei den anderen steht "aus dem Handbuch".',
        'handleiding_uitleg' => 'noch nicht mit einem echten Funkgerät verglichen. Es kann ein Fehler darin sein.',
        'menu' => 'Menü', 'zet_op' => 'Einstellen auf', 'waarom' => 'Warum',
        'afregelen' => 'selbst einpegeln', 'tot' => 'bis', 'of' => 'oder', 'vanaf' => 'ab Firmware',
        'uit_handleiding' => 'aus dem Handbuch',
        'data' => 'Digitale Betriebsarten: FT8, SSTV und Packet', 'sstv' => 'SSTV', 'packet' => 'Packet', 'beide' => 'SSTV und Packet', 'fm' => 'in FM',
        'werkte' => 'So hat es bei einer anderen Station funktioniert:', 'programma' => 'dein Programm',
        'let_op' => 'Achtung:',
    ],
];

/** Zinnen over de ontvangsttest van RigReady: die heeft de lezer van de website niet. */
const SETPROFIELEN_INSTELLINGEN_WEG = '/\s*[^.]*\b(ontvangsttest|receive test|Empfangstest)\b[^.]*\./u';

const SETPROFIELEN_INSTELLINGEN_STIJL = '<style>
.sp-inst details.sp-set{border:1px solid #dde3ea;border-radius:10px;margin:0 0 8px;padding:0;background:#fff;color:#1c2733;scroll-margin-top:90px}
.sp-inst summary{cursor:pointer;padding:12px 14px;font-weight:600}
.sp-inst details[open]>summary{border-bottom:1px solid #dde3ea}
.sp-inst .sp-in{padding:4px 14px 14px}
.sp-inst h3{font-size:18px;font-weight:600;margin:16px 0 6px}
.sp-inst h4{font-size:16px;font-weight:600;margin:14px 0 6px}
.sp-inst table{width:100%;border-collapse:collapse;font-size:15px;margin:0}
.sp-inst th,.sp-inst td{text-align:left;padding:8px 10px;border:0;border-bottom:1px solid #dde3ea;vertical-align:top}
.sp-inst th{background:#f4f6f8}
.sp-inst th:nth-child(1){width:34%}.sp-inst th:nth-child(2){width:22%}
.sp-inst small{display:block;font-size:13px;color:#4a5560}
.sp-inst .sp-hand{color:#8a5300}
.sp-inst .sp-klein{font-size:14px;color:#4a5560;margin:10px 0 0}
.sp-inst .sp-status{display:inline-block;margin-left:8px;padding:2px 8px;border-radius:10px;font-size:13px;font-weight:400;white-space:nowrap}
.sp-inst .sp-nagekeken{background:#dff3e4;color:#14632b}
.sp-inst .sp-deels{background:#e1ecf8;color:#1d4f91}
.sp-inst .sp-handleiding{background:#fff1dc;color:#8a5300}
@media (max-width:640px){.sp-inst thead{display:none}.sp-inst tr{display:block;border-bottom:1px solid #dde3ea;padding:8px 0}
.sp-inst td{display:block;border:0;padding:2px 0}.sp-inst td:nth-child(2){font-size:17px}}
</style>';

/** Wie met #ft-991a in het adres komt, krijgt die set meteen open. */
const SETPROFIELEN_INSTELLINGEN_SCRIPT = '<script>
(function(){function open(){var d=location.hash&&document.getElementById(decodeURIComponent(location.hash.slice(1)));
if(d&&d.matches(".sp-inst details")){d.open=true;d.scrollIntoView();}}
open();window.addEventListener("hashchange",open);})();
</script>';

add_action('init', function () {
    add_shortcode('setprofielen_instellingen', 'setprofielen_instellingen_shortcode');
});

/** Hoe een menu moet staan, in gewone tekst: 'USB', 'USB of AUTO', '20% tot 80%', '50'; '' bij een niveau zonder vaste waarde. */
function setprofielen_instelling_advies(array $check, string $taal): string
{
    $t = SETPROFIELEN_INSTELLINGEN_TEKST[$taal];
    if (empty($check['command'])) {
        return (string) ($check['wanted'] ?? '');
    }
    if (!empty($check['range'])) {
        $eenheid = str_starts_with($check['command'], '1A') ? '%' : '';
        return $check['range'][0] . $eenheid . ' ' . $t['tot'] . ' ' . $check['range'][1] . $eenheid;
    }
    return implode(' ' . $t['of'] . ' ', array_map(fn($g) => setprofielen_menu_waarde($check, (int) $g), $check['good'] ?? []));
}

/** Uitleg uit de menu's, in de gevraagde taal en leesbaar zonder RigReady. */
function setprofielen_instelling_uitleg(array $talen, string $taal): string
{
    $tekst = (string) ($talen[$taal] ?? $talen['en'] ?? $talen['nl'] ?? '');
    $tekst = trim((string) preg_replace(SETPROFIELEN_INSTELLINGEN_WEG, '', $tekst));
    $programma = SETPROFIELEN_INSTELLINGEN_TEKST[$taal]['programma'];
    $tekst = (string) preg_replace_callback('/(^|[.!?]\s+)\{program\}/u', fn($m) => $m[1] . ucfirst($programma), $tekst);
    return str_replace('{program}', $programma, $tekst);
}

/** 'nagekeken' als elk menu met een echte set vergeleken is, 'handleiding' als er geen een vergeleken is, anders 'deels'. */
function setprofielen_instellingen_stand(array $menus): string
{
    $alle = array_merge(...array_values(array_map(fn($m) => $m['checks'], $menus)) ?: [[]]);
    $goed = count(array_filter($alle, fn($c) => !empty($c['verified'])));
    return $goed === count($alle) ? 'nagekeken' : ($goed ? 'deels' : 'handleiding');
}

/**
 * De blokken van een set: [[kop, gegevens, toepassingen], ...]. De menu's bij ft8 gelden voor elke digitale mode via USB (ook
 * SSTV, en packet op HF). sstv en packet zijn bij zo'n set wat er in FM telt; ontbreken ze, dan geldt ft8 ook daarvoor. Zijn die twee gelijk, dan staan ze er één keer.
 */
function setprofielen_instellingen_blokken(array $menus, string $taal): array
{
    $t = SETPROFIELEN_INSTELLINGEN_TEKST[$taal];
    $menus = array_filter($menus, fn($m) => !empty($m['checks']));
    $fm = isset($menus['ft8']) ? ' ' . $t['fm'] : '';
    $rest = array_values(array_diff(['sstv', 'packet'], array_keys($menus)));
    $uit = isset($menus['ft8']) ? [[$t['data'], $menus['ft8'], ['ft8', ...$rest]]] : [];
    $kaal = fn(array $m) => wp_json_encode([array_map(fn($c) => array_diff_key($c, ['from_hz' => 1]), $m['checks']), $m['note'] ?? []]);
    if (isset($menus['sstv'], $menus['packet']) && $kaal($menus['sstv']) === $kaal($menus['packet'])) {
        $uit[] = [$t['beide'] . $fm, $menus['packet'], ['sstv', 'packet']];
        return $uit;
    }
    foreach (['sstv', 'packet'] as $toepassing) {
        if (isset($menus[$toepassing])) {
            $uit[] = [$t[$toepassing] . $fm, $menus[$toepassing], [$toepassing]];
        }
    }
    return $uit;
}

/**
 * De aansluiting die bij een ander station werkte, het beste profiel eerst; '' als er geen is. Bij een set met CAT alleen met PTT
 * via CAT, want daar horen de menu's bij (USB SEND en RPTT SELECT op OFF).
 */
function setprofielen_instellingen_werkte(array $profielen, array $toepassingen, string $taal): string
{
    foreach ($toepassingen as $toepassing) {
        foreach (setprofielen_orden($profielen) as $p) {
            if ($p['toepassing'] === $toepassing && (!(int) $p['cat_model'] || $p['ptt_methode'] === 'CAT')) {
                return setprofielen_lijst_aansluiting($p, $taal);
            }
        }
    }
    return '';
}

function setprofielen_instellingen_tabel(array $checks, string $taal): string
{
    $t = SETPROFIELEN_INSTELLINGEN_TEKST[$taal];
    $uit = '<table><thead><tr><th>' . esc_html($t['menu']) . '</th><th>' . esc_html($t['zet_op']) . '</th><th>' .
        esc_html($t['waarom']) . '</th></tr></thead><tbody>';
    foreach ($checks as $c) {
        $advies = setprofielen_instelling_advies($c, $taal);
        $uit .= '<tr><td><b>' . esc_html($c['name']) . '</b>' .
            (!empty($c['path']) ? '<small>' . esc_html($c['path']) . '</small>' : '') .
            (!empty($c['firmware']) ? '<small>' . esc_html($t['vanaf'] . ' ' . $c['firmware']) . '</small>' : '') .
            (empty($c['verified']) ? '<small class="sp-hand">' . esc_html($t['uit_handleiding']) . '</small>' : '') . '</td><td>' .
            ($advies !== '' ? '<b>' . esc_html($advies) . '</b>' : esc_html($t['afregelen'])) . '</td><td>' .
            esc_html(setprofielen_instelling_uitleg($c['why'] ?? [], $taal)) . '</td></tr>';
    }
    return $uit . '</tbody></table>';
}

function setprofielen_instellingen_shortcode($atts): string
{
    $taal = strtolower(trim((string) shortcode_atts(['taal' => 'nl'], $atts, 'setprofielen_instellingen')['taal']));
    $taal = isset(SETPROFIELEN_INSTELLINGEN_TEKST[$taal]) ? $taal : 'nl';
    $t = SETPROFIELEN_INSTELLINGEN_TEKST[$taal];
    try {
        $db = setprofielen_db();
        $menus = setprofielen_menus_alle();
        $sets = $db->get_results('SELECT id, merk, model FROM ' . setprofielen_tabel('sets') . " WHERE merk <> '' ORDER BY merk, model", ARRAY_A) ?: [];
        $profielen = [];
        foreach ($db->get_results('SELECT * FROM ' . setprofielen_tabel('profielen') . " WHERE status IN ('bevestigd', 'goedgekeurd')", ARRAY_A) ?: [] as $p) {
            $profielen[(int) $p['set_id']][] = $p;
        }
    } catch (Throwable $e) {
        return '<p>' . esc_html($t['leeg']) . '</p>';
    }
    $rijen = '';
    $merk = '';
    foreach ($sets as $s) {
        $blokken = setprofielen_instellingen_blokken($menus[(int) $s['id']] ?? [], $taal);
        if (!$blokken) {
            continue;
        }
        if ($s['merk'] !== $merk) {
            $merk = $s['merk'];
            $rijen .= '<h3>' . esc_html($merk) . '</h3>';
        }
        $stand = setprofielen_instellingen_stand(array_column($blokken, 1));
        $rijen .= '<details class="sp-set" id="' . esc_attr(sanitize_title($s['model'])) . '"><summary>' . esc_html($merk . ' ' . $s['model']) .
            '<span class="sp-status sp-' . $stand . '">' . esc_html($t[$stand]) . '</span></summary><div class="sp-in">';
        foreach ($blokken as [$kop, $gegevens, $toepassingen]) {
            $rijen .= '<h4>' . esc_html($kop) . '</h4>' . setprofielen_instellingen_tabel($gegevens['checks'], $taal);
            $noot = setprofielen_instelling_uitleg($gegevens['note'] ?? [], $taal);
            if ($noot !== '') {
                $rijen .= '<p class="sp-klein"><b>' . esc_html($t['let_op']) . '</b> ' . esc_html($noot) . '</p>';
            }
            $werkte = setprofielen_instellingen_werkte($profielen[(int) $s['id']] ?? [], $toepassingen, $taal);
            if ($werkte !== '') {
                $rijen .= '<p class="sp-klein">' . esc_html($t['werkte']) . ' <b>' . esc_html($werkte) . '</b></p>';
            }
        }
        $rijen .= '</div></details>';
    }
    if ($rijen === '') {
        return '<p>' . esc_html($t['leeg']) . '</p>';
    }
    $uitleg = implode('<br>', array_map(fn($k) => '<span class="sp-status sp-' . $k . '" style="margin-left:0">' . esc_html($t[$k]) . '</span> ' .
        esc_html($t[$k . '_uitleg']), ['nagekeken', 'deels', 'handleiding']));
    return '<div class="sp-inst">' . SETPROFIELEN_INSTELLINGEN_STIJL . '<p>' . esc_html($t['kies']) . '</p><p class="sp-klein">' . $uitleg . '</p>' .
        $rijen . '</div>' . SETPROFIELEN_INSTELLINGEN_SCRIPT;
}
