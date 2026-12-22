<?php
/**
 * Shortcode [setprofielen]: de geteste sets met hun status, voor een openbare pagina op de website.
 *
 *   [setprofielen]                    alle geteste profielen (nieuw, bevestigd, goedgekeurd); afgekeurd nooit
 *   [setprofielen status="bevestigd"] alleen wat Zoek mijn set ook gebruikt (bevestigd en goedgekeurd)
 *   [setprofielen tips="ja"]          met de menu-instellingen per set
 *   [setprofielen toepassing="ft8"]   de sets die met FT8 getest zijn (RigReady); zonder toepassing: packet
 *
 * Laat geen persoonsgegevens zien: geen notitie (daar kan een roepnaam in staan), geen USB-kenmerk, geen
 * installaties. Sets zonder merk (door een gebruiker ingetypt, nog niet nagekeken) komen er niet in.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SETPROFIELEN_PLATFORM_NAAM = ['alle' => 'Alle', 'windows' => 'Windows', 'linux' => 'Linux', 'pi' => 'Raspberry Pi'];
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

function setprofielen_lijst_status(string $status): string
{
    $uitleg = [
        'goedgekeurd' => ['Goedgekeurd', 'Nagekeken door de beheerder; Zoek mijn set gebruikt dit'],
        'bevestigd' => ['Bevestigd', 'Door minstens twee stations gemeld; Zoek mijn set gebruikt dit'],
        'nieuw' => ['Getest', 'Door één station gemeld; wacht op een tweede melding of goedkeuring'],
    ][$status] ?? [$status, ''];
    return '<span class="sp-status sp-' . esc_attr($status) . '" title="' . esc_attr($uitleg[1]) . '">' .
        esc_html($uitleg[0]) . '</span>';
}

function setprofielen_shortcode($atts): string
{
    $atts = shortcode_atts(['status' => 'getest', 'tips' => 'nee', 'toepassing' => 'packet'], $atts, 'setprofielen');
    $statussen = $atts['status'] === 'bevestigd' ? SETPROFIELEN_ZICHTBAAR : ['nieuw', 'bevestigd', 'goedgekeurd'];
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
    $uit = '<div class="setprofielen-lijst"><style>
.setprofielen-lijst table{width:100%;border-collapse:collapse;font-size:15px}
.setprofielen-lijst th,.setprofielen-lijst td{text-align:left;padding:8px 10px;border-bottom:1px solid #dde3ea;vertical-align:top}
.setprofielen-lijst th{background:#f4f6f8}
.setprofielen-lijst .sp-status{display:inline-block;padding:2px 8px;border-radius:10px;font-size:13px;white-space:nowrap}
.setprofielen-lijst .sp-goedgekeurd{background:#dff3e4;color:#14632b}
.setprofielen-lijst .sp-bevestigd{background:#e1ecf8;color:#1d4f91}
.setprofielen-lijst .sp-nieuw{background:#eef0f2;color:#4a5560}
.setprofielen-lijst .sp-tips{font-size:13px;color:#4a5560;margin:4px 0 0;padding-left:18px}
.setprofielen-lijst .sp-klein{font-size:13px;color:#4a5560}
.setprofielen-lijst .sp-controle{display:inline-block;margin-top:4px;padding:2px 8px;border-radius:10px;font-size:13px;background:#fff1dc;color:#8a5300;white-space:nowrap}
@media (max-width:640px){.setprofielen-lijst thead{display:none}.setprofielen-lijst td{display:block;border:0;padding:2px 10px}
.setprofielen-lijst tr{display:block;border-bottom:1px solid #dde3ea;padding:6px 0}}
</style>';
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
