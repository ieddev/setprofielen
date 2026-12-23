<?php
/**
 * Shortcode [setprofielen]: de geteste sets met hun status, voor een openbare pagina op de website.
 *
 *   [setprofielen]                    alle geteste profielen (nieuw, bevestigd, goedgekeurd); afgekeurd nooit
 *   [setprofielen status="bevestigd"] alleen wat Zoek mijn set ook gebruikt (bevestigd en goedgekeurd)
 *   [setprofielen tips="ja"]          met de menu-instellingen per set
 *   [setprofielen toepassing="ft8"]   de sets die met FT8 getest zijn (RigReady); zonder toepassing: packet
 *   [setprofielen programma="rigready"] alles wat met RigReady getest is, en de sets waar nog een tester voor nodig is
 *
 * Laat geen persoonsgegevens zien: geen notitie (daar kan een roepnaam in staan), geen USB-kenmerk, geen
 * installaties. Sets zonder merk (door een gebruiker ingetypt, nog niet nagekeken) komen er niet in.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SETPROFIELEN_PLATFORM_NAAM = ['alle' => 'Alle', 'windows' => 'Windows', 'linux' => 'Linux', 'pi' => 'Raspberry Pi'];
/**
 * Programma's die op de website genoemd mogen worden. De naam komt uit een anonieme melding: wat hier niet in staat
 * (een nieuw programma, of onzin), komt niet op de openbare pagina.
 */
const SETPROFIELEN_BEKENDE_DOELEN = ['WSJT-X', 'JTDX', 'MSHV', 'WS', 'WSJT-Z', 'JS8Call', 'Fldigi', 'KOGGE Chat', 'MMSSTV',
    'YONIQ', 'QSSTV', 'AX25Chat'];
const SETPROFIELEN_AANSLUITING_NAAM = ['digirig' => 'DigiRig', 'geluidskaart' => 'USB-geluidskaart', 'anders' => 'PTT-kabel'];

add_action('init', function () {
    add_shortcode('setprofielen', 'setprofielen_shortcode');
});

/**
 * Een pagina met [setprofielen] niet laten cachen: de lijst moet meteen kloppen na goedkeuren in wp-admin.
 * Cache-Control: no-cache houdt ook de nginx-cache van Plesk tegen; DONOTCACHEPAGE en de LiteSpeed-actie de
 * bekende cacheplugins.
 */
add_action('template_redirect', function () {
    $post = get_queried_object();
    if (!($post instanceof WP_Post) || !has_shortcode((string) $post->post_content, 'setprofielen')) {
        return;
    }
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    do_action('litespeed_control_set_nocache', 'setprofielen: lijst moet actueel zijn');
    nocache_headers();
}, 0);

/** De rijen voor de lijst: [['set' => 'Icom IC-9700', 'tips' => ..., 'profielen' => [...]], ...], gesorteerd op merk/model. */
function setprofielen_lijst_gegevens(array $statussen, string $toepassing = 'packet'): array
{
    $db = setprofielen_db();
    $in = implode(',', array_fill(0, count($statussen), '%s'));
    $rijen = $db->get_results($db->prepare(
        'SELECT p.*, s.merk, s.model, s.tips, s.controles FROM ' . setprofielen_tabel('profielen') . ' p JOIN ' .
        setprofielen_tabel('sets') . " s ON s.id = p.set_id WHERE p.status IN ($in) AND p.toepassing = %s AND s.merk <> ''
        ORDER BY s.merk, s.model, FIELD(p.status, 'goedgekeurd', 'bevestigd', 'nieuw'), p.werkt DESC, p.id",
        ...array_merge($statussen, [$toepassing])
    ), ARRAY_A) ?: [];
    $sets = [];
    foreach ($rijen as $r) {
        $naam = trim($r['merk'] . ' ' . $r['model']);
        $sets[$naam] ??= ['set' => $naam, 'tips' => (string) $r['tips'],
            'controleren' => setprofielen_controle_regels((string) $r['controles']) !== [], 'profielen' => []];
        $sets[$naam]['profielen'][] = $r;
    }
    return array_values($sets);
}

/** 'CAT 115200 baud · PTT via CAT' of 'DigiRig · PTT via RTS'. */
function setprofielen_lijst_aansluiting(array $p): string
{
    $modem = $p['modem'] && $p['modem'] !== 'auto' ? ' · ' . $p['modem'] . ' baud packet' : '';
    if ((int) $p['cat_model'] === 0) {
        $wat = SETPROFIELEN_AANSLUITING_NAAM[$p['aansluiting']] ?? 'Zonder CAT';
        $ptt = $p['ptt_methode'] === 'VOX' ? 'VOX' : 'PTT via ' . $p['ptt_methode'];
        return "$wat · $ptt$modem";
    }
    $cat = 'CAT ' . number_format((int) $p['cat_baud'], 0, ',', '.') . ' baud' .
        ($p['cat_handshake'] === 'geen' ? ' (zonder handshake)' : '');
    $ptt = $p['ptt_methode'] === 'CAT' ? 'PTT via CAT' :
        'PTT via ' . $p['ptt_methode'] . ($p['ptt_letter'] ? ' op poort ' . $p['ptt_letter'] : '');
    return "$cat · $ptt$modem";
}

function setprofielen_lijst_status(string $status, string $gebruiker = 'Zoek mijn set'): string
{
    $uitleg = [
        'goedgekeurd' => ['Goedgekeurd', "Nagekeken door de beheerder; $gebruiker gebruikt dit"],
        'bevestigd' => ['Bevestigd', "Door minstens twee stations gemeld; $gebruiker gebruikt dit"],
        'nieuw' => ['Getest', 'Door één station gemeld; wacht op een tweede melding of goedkeuring'],
    ][$status] ?? [$status, ''];
    return '<span class="sp-status sp-' . esc_attr($status) . '" title="' . esc_attr($uitleg[1]) . '">' .
        esc_html($uitleg[0]) . '</span>';
}

const SETPROFIELEN_LIJST_STIJL = '<style>
.setprofielen-lijst table{width:100%;border-collapse:collapse;font-size:15px}
.setprofielen-lijst th,.setprofielen-lijst td{text-align:left;padding:8px 10px;border-bottom:1px solid #dde3ea;vertical-align:top}
.setprofielen-lijst th{background:#f4f6f8}
.setprofielen-lijst .sp-status{display:inline-block;padding:2px 8px;border-radius:10px;font-size:13px;white-space:nowrap}
.setprofielen-lijst .sp-goedgekeurd{background:#dff3e4;color:#14632b}
.setprofielen-lijst .sp-bevestigd{background:#e1ecf8;color:#1d4f91}
.setprofielen-lijst .sp-nieuw{background:#eef0f2;color:#4a5560}
.setprofielen-lijst .sp-gezocht{background:#fff1dc;color:#8a5300}
.setprofielen-lijst .sp-tips{font-size:13px;color:#4a5560;margin:4px 0 0;padding-left:18px}
.setprofielen-lijst .sp-klein{font-size:13px;color:#4a5560}
.setprofielen-lijst .sp-controle{display:inline-block;margin-top:4px;padding:2px 8px;border-radius:10px;font-size:13px;background:#fff1dc;color:#8a5300;white-space:nowrap}
@media (max-width:640px){.setprofielen-lijst thead{display:none}.setprofielen-lijst td{display:block;border:0;padding:2px 10px}
.setprofielen-lijst tr{display:block;border-bottom:1px solid #dde3ea;padding:6px 0}}
</style>';

/**
 * De gegevens voor programma="rigready": ['getest' => [set => profielen], 'gezocht' => [set => toepassingen]].
 * FT8 / data en SSTV komen altijd van RigReady. Packet meldt AX25Chat zelf (de API weigert dat van RigReady): dat telt mee
 * bij sets waarvan RigReady de menu's voor packet kent.
 * Een vooraf ingevuld profiel zonder melding telt pas mee als het goedgekeurd is.
 * Gezocht: sets waarvan RigReady de menu's kent (tabblad Menu's), maar die nog niemand met RigReady testte. Is alleen packet
 * getest, dan blijven FT8 / data en SSTV gezocht.
 */
function setprofielen_rigready_gegevens(array $statussen): array
{
    $db = setprofielen_db();
    $in = implode(',', array_fill(0, count($statussen), '%s'));
    $sets = setprofielen_tabel('sets');
    $menus = setprofielen_menus_alle();
    $getest = [];
    foreach ($db->get_results($db->prepare('SELECT p.*, s.merk, s.model FROM ' . setprofielen_tabel('profielen') .
        " p JOIN $sets s ON s.id = p.set_id WHERE p.status IN ($in) AND s.merk <> '' AND (p.werkt > 0 OR p.status = 'goedgekeurd')
        ORDER BY s.merk, s.model, FIELD(p.toepassing, 'ft8', 'sstv', 'packet'),
            FIELD(p.status, 'goedgekeurd', 'bevestigd', 'nieuw'), p.werkt DESC, p.id", ...$statussen), ARRAY_A) ?: [] as $p) {
        if ($p['toepassing'] === 'packet' && empty($menus[(int) $p['set_id']]['packet']['checks'])) {
            continue;
        }
        $getest[trim($p['merk'] . ' ' . $p['model'])][] = $p;
    }
    $gezocht = [];
    foreach ($db->get_results("SELECT id, merk, model FROM $sets WHERE merk <> '' ORDER BY merk, model", ARRAY_A) ?: [] as $s) {
        $naam = trim($s['merk'] . ' ' . $s['model']);
        $voor = array_keys(array_filter($menus[(int) $s['id']] ?? [], fn($m) => !empty($m['checks'])));
        $klaar = array_column($getest[$naam] ?? [], 'toepassing');
        $voor = array_diff($klaar, ['packet']) ? [] : array_diff($voor, $klaar);
        if ($voor) {
            $gezocht[$naam] = $voor;
        }
    }
    return ['getest' => $getest, 'gezocht' => $gezocht];
}

/** 'FT8 / data met JTDX, WSJT-X'; alleen bekende programmanamen. */
function setprofielen_lijst_doel(array $p, array $doelen): string
{
    if ($p['toepassing'] === 'packet') {
        return SETPROFIELEN_TOEPASSINGEN['packet'] . ' met AX25Chat';
    }
    $namen = array_intersect(explode(', ', $doelen[(int) $p['id']] ?? ''), SETPROFIELEN_BEKENDE_DOELEN);
    return SETPROFIELEN_TOEPASSINGEN[$p['toepassing']] . ($namen ? ' met ' . implode(', ', $namen) : '');
}

/** De lijst voor de RigReady-pagina. */
function setprofielen_lijst_rigready(array $statussen): string
{
    try {
        ['getest' => $getest, 'gezocht' => $gezocht] = setprofielen_rigready_gegevens($statussen);
        $doelen = setprofielen_doelen();
    } catch (Throwable $e) {
        return '<p>De lijst met sets is nu niet beschikbaar.</p>';
    }
    if (!$getest && !$gezocht) {
        return '<p>Nog geen geteste sets.</p>';
    }
    $uit = '<div class="setprofielen-lijst">' . SETPROFIELEN_LIJST_STIJL .
        '<table><thead><tr><th>Set</th><th>Voor</th><th>Computer</th><th>Aansluiting</th><th>Status</th></tr></thead><tbody>';
    foreach ($getest as $naam => $profielen) {
        foreach ($profielen as $i => $p) {
            $uit .= '<tr><td>' . ($i ? '' : '<b>' . esc_html($naam) . '</b>') . '</td><td>' .
                esc_html(setprofielen_lijst_doel($p, $doelen)) . '</td><td>' .
                esc_html(SETPROFIELEN_PLATFORM_NAAM[$p['platform']] ?? $p['platform']) . '</td><td>' .
                esc_html(setprofielen_lijst_aansluiting($p)) . '</td><td>' . setprofielen_lijst_status($p['status'], 'RigReady') .
                '</td></tr>';
        }
    }
    foreach ($gezocht as $naam => $voor) {
        $uit .= '<tr><td><b>' . esc_html($naam) . '</b></td><td>' .
            esc_html(implode(', ', array_map(fn($t) => SETPROFIELEN_TOEPASSINGEN[$t], $voor))) .
            '</td><td></td><td></td><td><span class="sp-status sp-gezocht">Tester gezocht</span></td></tr>';
    }
    return $uit . '</tbody></table><p class="sp-klein"><b>Goedgekeurd</b>: nagekeken door de beheerder. <b>Bevestigd</b>: door
minstens twee stations gemeld. <b>Getest</b>: door één station gemeld. <b>Tester gezocht</b>: RigReady kent de menu\'s van
deze set, maar er is nog geen melding dat het werkt.</p></div>';
}

function setprofielen_shortcode($atts): string
{
    $atts = shortcode_atts(['status' => 'getest', 'tips' => 'nee', 'toepassing' => 'packet', 'programma' => ''], $atts, 'setprofielen');
    $statussen = $atts['status'] === 'bevestigd' ? SETPROFIELEN_ZICHTBAAR : ['nieuw', 'bevestigd', 'goedgekeurd'];
    if (strtolower(trim((string) $atts['programma'])) === 'rigready') {
        return setprofielen_lijst_rigready($statussen);
    }
    $tips = in_array(strtolower((string) $atts['tips']), ['ja', '1', 'true'], true);
    // De controles en de tips bij een set gaan over packet: bij een andere toepassing niet laten zien.
    $toepassing = setprofielen_toepassing($atts['toepassing']) ?: 'packet';
    $packet = $toepassing === 'packet';
    $tips = $tips && $packet;
    try {
        $sets = setprofielen_lijst_gegevens($statussen, $toepassing);
    } catch (Throwable $e) {
        return '<p>De lijst met sets is nu niet beschikbaar.</p>';
    }
    if (!$sets) {
        return '<p>Nog geen geteste sets.</p>';
    }
    $aantal = array_sum(array_map(fn($s) => count($s['profielen']), $sets));
    $datum = (string) get_option('setprofielen_bijgewerkt', '');
    $uit = '<div class="setprofielen-lijst">' . SETPROFIELEN_LIJST_STIJL;
    $uit .= '<p class="sp-klein">' . esc_html(count($sets) . ' sets, ' . $aantal . ' ' . ($aantal === 1 ? 'profiel' : 'profielen')) .
        ($datum ? esc_html(', bijgewerkt ' . wp_date('j-n-Y', strtotime($datum))) : '') . '</p>';
    $uit .= '<table><thead><tr><th>Set</th><th>Aansluiting</th><th>Computer</th><th>Status</th><th>Meldingen</th></tr></thead><tbody>';
    foreach ($sets as $s) {
        $eerste = true;
        foreach ($s['profielen'] as $p) {
            $set = '';
            if ($eerste) {
                $set = '<b>' . esc_html($s['set']) . '</b>';
                if ($s['controleren'] && $packet) {
                    $set .= '<br><span class="sp-controle" title="' . esc_attr('AX25Chat leest de packet-instellingen uit het menu van deze set (via CAT) en meldt wat anders staat dan aangeraden') . '">✓ Set controleren</span>';
                }
                if ($tips && trim($s['tips']) !== '') {
                    $regels = array_filter(array_map('trim', explode("\n", $s['tips'])));
                    $set .= '<ul class="sp-tips">' . implode('', array_map(fn($t) => '<li>' . esc_html($t) . '</li>', $regels)) . '</ul>';
                }
            }
            $platform = (SETPROFIELEN_PLATFORM_NAAM[$p['platform']] ?? $p['platform']) .
                ($p['hamlib_min'] ? ' (Hamlib ' . $p['hamlib_min'] . ' of nieuwer)' : '');
            $meld = (int) $p['werkt'] || (int) $p['mislukt']
                ? (int) $p['werkt'] . ' werkt' . ((int) $p['mislukt'] ? ', ' . (int) $p['mislukt'] . ' niet' : '')
                : (['start' => 'vooraf ingevuld', 'beheer' => 'ingevuld door de beheerder'][$p['bron']] ?? '');
            $uit .= '<tr><td>' . $set . '</td><td>' . esc_html(setprofielen_lijst_aansluiting($p)) . '</td><td>' .
                esc_html($platform) . '</td><td>' . setprofielen_lijst_status($p['status']) . '</td><td class="sp-klein">' .
                esc_html($meld) . '</td></tr>';
            $eerste = false;
        }
    }
    $uit .= '</tbody></table><p class="sp-klein"><b>Goedgekeurd</b>: nagekeken door de beheerder. <b>Bevestigd</b>: door minstens
twee stations gemeld. Beide gebruikt Zoek mijn set meteen. <b>Getest</b>: door één station gemeld, wacht nog op een tweede
melding.' . ($packet ? ' <b>✓ Set controleren</b>: AX25Chat leest bij deze set de packet-instellingen uit het menu (via CAT) en
meldt wat anders staat dan aangeraden; hij verandert zelf niets.' : '') . '</p></div>';
    return $uit;
}
