<?php
/**
 * Shortcode [setprofielen]: de geteste sets met hun status, voor een openbare pagina op de website.
 *
 *   [setprofielen]                    alle geteste profielen (nieuw, bevestigd, goedgekeurd); afgekeurd nooit
 *   [setprofielen status="bevestigd"] alleen wat Zoek mijn set ook gebruikt (bevestigd en goedgekeurd)
 *   [setprofielen tips="ja"]          met de menu-instellingen per set
 *   [setprofielen toepassing="ft8"]   de sets die met FT8 getest zijn (RigReady); zonder toepassing: packet
 *   [setprofielen programma="rigready"] alles wat met RigReady getest is, en de sets waar nog een tester voor nodig is
 *   [setprofielen taal="en"]          de lijst in het Engels, of in het Duits met taal="de"; werkt ook bij programma="rigready"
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

/** Teksten van de lijsten (AX25Chat en RigReady) in het Engels en Duits, met de Nederlandse tekst als sleutel. */
const SETPROFIELEN_LIJST_VERTALING = [
    'en' => [
        'Alle' => 'All', 'USB-geluidskaart' => 'USB sound card', 'PTT-kabel' => 'PTT cable', 'Zonder CAT' => 'Without CAT',
        '(zonder handshake)' => '(no handshake)', 'PTT via' => 'PTT via', 'op poort' => 'on port', 'met' => 'with',
        'Goedgekeurd' => 'Approved', 'Bevestigd' => 'Confirmed', 'Getest' => 'Tested', 'Tester gezocht' => 'Tester wanted',
        'Nagekeken door de beheerder; RigReady gebruikt dit' => 'Checked by the maintainer; RigReady uses this',
        'Door minstens twee stations gemeld; RigReady gebruikt dit' => 'Reported by at least two stations; RigReady uses this',
        'Door één station gemeld; wacht op een tweede melding of goedkeuring' => 'Reported by one station; waiting for a second report or approval',
        'Set' => 'Transceiver', 'Voor' => 'For', 'Computer' => 'Computer', 'Aansluiting' => 'Connection', 'Status' => 'Status',
        'De lijst met sets is nu niet beschikbaar.' => 'The list of transceivers is not available right now.',
        'Nog geen geteste sets.' => 'No tested transceivers yet.',
        'nagekeken door de beheerder.' => 'checked by the maintainer.',
        'door minstens twee stations gemeld.' => 'reported by at least two stations.',
        'door één station gemeld.' => 'reported by one station.',
        "RigReady kent de menu's van deze set, maar er is nog geen melding dat het werkt." =>
            'RigReady knows the menus of this transceiver, but nobody has reported yet that it works.',
        'Bedankt voor de test!' => 'Thank you for testing!',
        'Heb jij deze set? Test nog eens met de nieuwste versie' => 'Do you have this transceiver? Test again with the latest version',
        'Test nog eens' => 'Test again',
        'het werkt, maar de menustanden zijn nog niet gemeld. De nieuwste RigReady leest ze uit. Klik na de test op Delen, dan weten we of ze kloppen.' =>
            'it works, but the menu settings have not been reported yet. The latest RigReady reads them. Click Share after the test, so we know whether they are right.',
        // alleen in de lijst van AX25Chat
        'Nagekeken door de beheerder; Zoek mijn set gebruikt dit' =>
            'Checked by the maintainer; Find my transceiver uses this',
        'Door minstens twee stations gemeld; Zoek mijn set gebruikt dit' =>
            'Reported by at least two stations; Find my transceiver uses this',
        'sets' => 'transceivers',
        'profiel' => 'profile',
        'profielen' => 'profiles',
        'bijgewerkt' => 'updated',
        'Meldingen' => 'Reports',
        'of nieuwer' => 'or newer',
        'werkt' => 'successful',
        'niet' => 'not',
        'vooraf ingevuld' => 'pre-filled',
        'ingevuld door de beheerder' => 'entered by the maintainer',
        'Set controleren' => 'Check transceiver',
        'AX25Chat leest de packet-instellingen uit het menu van deze set (via CAT) en meldt wat anders staat dan aangeraden' =>
            'AX25Chat reads the packet settings from the menu of this transceiver (via CAT) and reports what differs from the recommended settings',
        'Beide gebruikt Zoek mijn set meteen.' => 'Find my transceiver uses both right away.',
        'door één station gemeld, wacht nog op een tweede melding.' =>
            'reported by one station, still waiting for a second report.',
        'AX25Chat leest bij deze set de packet-instellingen uit het menu (via CAT) en meldt wat anders staat dan aangeraden; hij verandert zelf niets.' =>
            'AX25Chat reads the packet settings from the menu of this transceiver (via CAT) and reports what differs from the recommended settings; it does not change anything itself.',
    ],
    'de' => [
        'Alle' => 'Alle', 'USB-geluidskaart' => 'USB-Soundkarte', 'PTT-kabel' => 'PTT-Kabel', 'Zonder CAT' => 'Ohne CAT',
        '(zonder handshake)' => '(ohne Handshake)', 'PTT via' => 'PTT über', 'op poort' => 'an Port', 'met' => 'mit',
        'Goedgekeurd' => 'Freigegeben', 'Bevestigd' => 'Bestätigt', 'Getest' => 'Getestet', 'Tester gezocht' => 'Tester gesucht',
        'Nagekeken door de beheerder; RigReady gebruikt dit' => 'Vom Betreuer geprüft; RigReady benutzt das',
        'Door minstens twee stations gemeld; RigReady gebruikt dit' => 'Von mindestens zwei Stationen gemeldet; RigReady benutzt das',
        'Door één station gemeld; wacht op een tweede melding of goedkeuring' => 'Von einer Station gemeldet; wartet auf eine zweite Meldung oder Freigabe',
        'Set' => 'Funkgerät', 'Voor' => 'Für', 'Computer' => 'Computer', 'Aansluiting' => 'Anschluss', 'Status' => 'Status',
        'De lijst met sets is nu niet beschikbaar.' => 'Die Liste der Funkgeräte ist gerade nicht verfügbar.',
        'Nog geen geteste sets.' => 'Noch keine getesteten Funkgeräte.',
        'nagekeken door de beheerder.' => 'vom Betreuer geprüft.',
        'door minstens twee stations gemeld.' => 'von mindestens zwei Stationen gemeldet.',
        'door één station gemeld.' => 'von einer Station gemeldet.',
        "RigReady kent de menu's van deze set, maar er is nog geen melding dat het werkt." =>
            'RigReady kennt die Menüs dieses Funkgeräts, aber es hat noch niemand gemeldet, dass es funktioniert.',
        'Bedankt voor de test!' => 'Danke für den Test!',
        'Heb jij deze set? Test nog eens met de nieuwste versie' => 'Hast du dieses Funkgerät? Teste noch einmal mit der neuesten Version',
        'Test nog eens' => 'Noch einmal testen',
        'het werkt, maar de menustanden zijn nog niet gemeld. De nieuwste RigReady leest ze uit. Klik na de test op Delen, dan weten we of ze kloppen.' =>
            'es funktioniert, aber die Menüeinstellungen wurden noch nicht gemeldet. Das neueste RigReady liest sie aus. Klicke nach dem Test auf Teilen, dann wissen wir, ob sie stimmen.',
        // alleen in de lijst van AX25Chat
        'Nagekeken door de beheerder; Zoek mijn set gebruikt dit' =>
            'Vom Betreuer geprüft; Mein Funkgerät suchen benutzt das',
        'Door minstens twee stations gemeld; Zoek mijn set gebruikt dit' =>
            'Von mindestens zwei Stationen gemeldet; Mein Funkgerät suchen benutzt das',
        'sets' => 'Funkgeräte',
        'profiel' => 'Profil',
        'profielen' => 'Profile',
        'bijgewerkt' => 'Stand',
        'Meldingen' => 'Meldungen',
        'of nieuwer' => 'oder neuer',
        'werkt' => 'erfolgreich',
        'niet' => 'nicht',
        'vooraf ingevuld' => 'vorab eingetragen',
        'ingevuld door de beheerder' => 'vom Betreuer eingetragen',
        'Set controleren' => 'Funkgerät prüfen',
        'AX25Chat leest de packet-instellingen uit het menu van deze set (via CAT) en meldt wat anders staat dan aangeraden' =>
            'AX25Chat liest die Packet-Einstellungen aus dem Menü dieses Funkgeräts (über CAT) und meldet, was von der Empfehlung abweicht',
        'Beide gebruikt Zoek mijn set meteen.' => 'Beides benutzt Mein Funkgerät suchen sofort.',
        'door één station gemeld, wacht nog op een tweede melding.' =>
            'von einer Station gemeldet, wartet noch auf eine zweite Meldung.',
        'AX25Chat leest bij deze set de packet-instellingen uit het menu (via CAT) en meldt wat anders staat dan aangeraden; hij verandert zelf niets.' =>
            'AX25Chat liest bei diesem Funkgerät die Packet-Einstellungen aus dem Menü (über CAT) und meldet, was von der Empfehlung abweicht; es ändert selbst nichts.',
    ],
];

/** Het kopje Downloaden op de RigReady-pagina, per taal: daar gaat de link 'Test nog eens' heen. */
const SETPROFIELEN_LIJST_DOWNLOAD = ['nl' => '#downloaden', 'en' => '#download', 'de' => '#herunterladen'];

/** De tekst in de gevraagde taal; Nederlands, of als er geen vertaling is, blijft hij zoals hij is. */
function setprofielen_lijst_t(string $tekst, string $taal): string
{
    return SETPROFIELEN_LIJST_VERTALING[$taal][$tekst] ?? $tekst;
}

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
    $tekst = $post instanceof WP_Post ? (string) $post->post_content : '';
    if (!array_filter(['setprofielen', 'setprofielen_deelnemers', 'setprofielen_instellingen'], fn($s) => has_shortcode($tekst, $s))) {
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
function setprofielen_lijst_aansluiting(array $p, string $taal = 'nl'): string
{
    $modem = $p['modem'] && $p['modem'] !== 'auto' ? ' · ' . $p['modem'] . ' baud packet' : '';
    $via = setprofielen_lijst_t('PTT via', $taal) . ' ';
    if ((int) $p['cat_model'] === 0) {
        $wat = setprofielen_lijst_t(SETPROFIELEN_AANSLUITING_NAAM[$p['aansluiting']] ?? 'Zonder CAT', $taal);
        $ptt = $p['ptt_methode'] === 'VOX' ? 'VOX' : $via . $p['ptt_methode'];
        return "$wat · $ptt$modem";
    }
    $cat = 'CAT ' . number_format((int) $p['cat_baud'], 0, '', $taal === 'en' ? ',' : '.') . ' baud' .
        ($p['cat_handshake'] === 'geen' ? ' ' . setprofielen_lijst_t('(zonder handshake)', $taal) : '');
    $ptt = $p['ptt_methode'] === 'CAT' ? $via . 'CAT' :
        $via . $p['ptt_methode'] . ($p['ptt_letter'] ? ' ' . setprofielen_lijst_t('op poort', $taal) . ' ' . $p['ptt_letter'] : '');
    return "$cat · $ptt$modem";
}

function setprofielen_lijst_status(string $status, string $gebruiker = 'Zoek mijn set', string $taal = 'nl'): string
{
    $uitleg = [
        'goedgekeurd' => ['Goedgekeurd', "Nagekeken door de beheerder; $gebruiker gebruikt dit"],
        'bevestigd' => ['Bevestigd', "Door minstens twee stations gemeld; $gebruiker gebruikt dit"],
        'nieuw' => ['Getest', 'Door één station gemeld; wacht op een tweede melding of goedkeuring'],
    ][$status] ?? [$status, ''];
    return '<span class="sp-status sp-' . esc_attr($status) . '" title="' . esc_attr(setprofielen_lijst_t($uitleg[1], $taal)) . '">' .
        esc_html(setprofielen_lijst_t($uitleg[0], $taal)) . '</span>';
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
.setprofielen-lijst .sp-nogeens{display:block;margin-top:4px;font-size:13px;color:#4a5560}
.setprofielen-lijst .sp-klein{font-size:13px;color:#4a5560}
.setprofielen-lijst .sp-controle{display:inline-block;margin-top:4px;padding:2px 8px;border-radius:10px;font-size:13px;background:#fff1dc;color:#8a5300;white-space:nowrap}
@media (max-width:640px){.setprofielen-lijst thead{display:none}.setprofielen-lijst td{display:block;border:0;padding:2px 10px}
.setprofielen-lijst tr{display:block;border-bottom:1px solid #dde3ea;padding:6px 0}}
</style>';

/**
 * Van welke profielen de menustanden nog niet door een echte set bevestigd zijn: [profiel-id, ...]. Dat zijn profielen waarvan een
 * station meldde dat ze werken, van een set waarvan RigReady menu's kan uitlezen, terwijl geen enkele melding voor die set en
 * toepassing zo'n menustand bevat. Zijn alle menu's al nagekeken (verified), dan hoeft het niet.
 */
function setprofielen_menus_onbevestigd(array $profielen, array $menus): array
{
    $db = setprofielen_db();
    $gemeld = [];
    foreach ($db->get_results('SELECT p.set_id, p.toepassing, m.menus FROM ' . setprofielen_tabel('meldingen') . ' m JOIN ' .
        setprofielen_tabel('profielen') . " p ON p.id = m.profiel_id WHERE m.uitkomst = 'werkt' AND m.menus <> ''", ARRAY_A) ?: [] as $m) {
        $gemeld[$m['set_id'] . $m['toepassing']][] = $m['menus'];
    }
    $uit = [];
    foreach ($profielen as $p) {
        $t = $p['toepassing'];
        $van_set = $menus[(int) $p['set_id']] ?? [];
        $checks = array_filter(array_merge($van_set[$t]['checks'] ?? [], $t === 'sstv' ? $van_set['ft8']['checks'] ?? [] : []),
            fn($c) => !empty($c['command']));
        if ($t === 'packet' || !(int) $p['werkt'] || !array_filter($checks, fn($c) => empty($c['verified']))) {
            continue;
        }
        preg_match_all('/([0-9A-Z]+)=/', implode(', ', $gemeld[$p['set_id'] . $t] ?? []), $m);
        if (!array_intersect($m[1], array_column($checks, 'command'))) {
            $uit[] = (int) $p['id'];
        }
    }
    return $uit;
}

/**
 * De gegevens voor programma="rigready": ['getest' => [set => profielen], 'gezocht' => [set => toepassingen],
 * 'nog_eens' => [profiel-id, ...]] (hoogstens één profiel per set, zie setprofielen_menus_onbevestigd).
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
    $nog_eens = array_filter(array_map(fn($profielen) => setprofielen_menus_onbevestigd($profielen, $menus)[0] ?? 0, $getest));
    return ['getest' => $getest, 'gezocht' => $gezocht, 'nog_eens' => array_values($nog_eens)];
}

/** 'FT8 / data met JTDX, WSJT-X'; alleen bekende programmanamen. */
function setprofielen_lijst_doel(array $p, array $doelen, string $taal = 'nl'): string
{
    $met = ' ' . setprofielen_lijst_t('met', $taal) . ' ';
    if ($p['toepassing'] === 'packet') {
        return SETPROFIELEN_TOEPASSINGEN['packet'] . $met . 'AX25Chat';
    }
    $namen = array_intersect(explode(', ', $doelen[(int) $p['id']] ?? ''), SETPROFIELEN_BEKENDE_DOELEN);
    return SETPROFIELEN_TOEPASSINGEN[$p['toepassing']] . ($namen ? $met . implode(', ', $namen) : '');
}

/** De lijst voor de RigReady-pagina, in het Nederlands, Engels (en) of Duits (de). */
function setprofielen_lijst_rigready(array $statussen, string $taal = 'nl'): string
{
    $t = fn(string $tekst): string => esc_html(setprofielen_lijst_t($tekst, $taal));
    try {
        ['getest' => $getest, 'gezocht' => $gezocht, 'nog_eens' => $nog_eens] = setprofielen_rigready_gegevens($statussen);
        $doelen = setprofielen_doelen();
    } catch (Throwable $e) {
        return '<p>' . $t('De lijst met sets is nu niet beschikbaar.') . '</p>';
    }
    if (!$getest && !$gezocht) {
        return '<p>' . $t('Nog geen geteste sets.') . '</p>';
    }
    $koppen = array_map(fn($k) => '<th>' . $t($k) . '</th>', ['Set', 'Voor', 'Computer', 'Aansluiting', 'Status']);
    $uit = '<div class="setprofielen-lijst">' . SETPROFIELEN_LIJST_STIJL .
        '<table><thead><tr>' . implode('', $koppen) . '</tr></thead><tbody>';
    $vraag = '<span class="sp-nogeens">' . $t('Bedankt voor de test!') . ' <a href="' .
        esc_attr(SETPROFIELEN_LIJST_DOWNLOAD[$taal] ?? SETPROFIELEN_LIJST_DOWNLOAD['nl']) . '">' .
        $t('Heb jij deze set? Test nog eens met de nieuwste versie') . '</a></span>';
    foreach ($getest as $naam => $profielen) {
        foreach ($profielen as $i => $p) {
            $uit .= '<tr><td>' . ($i ? '' : '<b>' . esc_html($naam) . '</b>') . '</td><td>' .
                esc_html(setprofielen_lijst_doel($p, $doelen, $taal)) . '</td><td>' .
                $t(SETPROFIELEN_PLATFORM_NAAM[$p['platform']] ?? $p['platform']) . '</td><td>' .
                esc_html(setprofielen_lijst_aansluiting($p, $taal)) . '</td><td>' .
                setprofielen_lijst_status($p['status'], 'RigReady', $taal) .
                (in_array((int) $p['id'], $nog_eens, true) ? $vraag : '') . '</td></tr>';
        }
    }
    foreach ($gezocht as $naam => $voor) {
        $uit .= '<tr><td><b>' . esc_html($naam) . '</b></td><td>' .
            esc_html(implode(', ', array_map(fn($v) => SETPROFIELEN_TOEPASSINGEN[$v], $voor))) .
            '</td><td></td><td></td><td><span class="sp-status sp-gezocht">' . $t('Tester gezocht') . '</span></td></tr>';
    }
    $uitleg = [];
    foreach (['Goedgekeurd' => 'nagekeken door de beheerder.', 'Bevestigd' => 'door minstens twee stations gemeld.',
        'Getest' => 'door één station gemeld.']
        + ($nog_eens ? ['Test nog eens' => 'het werkt, maar de menustanden zijn nog niet gemeld. De nieuwste RigReady leest ze uit. Klik na de test op Delen, dan weten we of ze kloppen.'] : [])
        + ['Tester gezocht' => "RigReady kent de menu's van deze set, maar er is nog geen melding dat het werkt."] as $status => $wat) {
        $uitleg[] = '<b>' . $t($status) . '</b>: ' . $t($wat);
    }
    return $uit . '</tbody></table><p class="sp-klein">' . implode(' ', $uitleg) . '</p></div>';
}

/** De dag waarop de lijst voor het laatst veranderde, zoals men hem in die taal schrijft. */
function setprofielen_lijst_datum(string $datum, string $taal): string
{
    return wp_date(['en' => 'Y-m-d', 'de' => 'j.n.Y'][$taal] ?? 'j-n-Y', strtotime($datum));
}

function setprofielen_shortcode($atts): string
{
    $atts = shortcode_atts(['status' => 'getest', 'tips' => 'nee', 'toepassing' => 'packet', 'programma' => '', 'taal' => 'nl'], $atts, 'setprofielen');
    $statussen = $atts['status'] === 'bevestigd' ? SETPROFIELEN_ZICHTBAAR : ['nieuw', 'bevestigd', 'goedgekeurd'];
    $taal = strtolower(trim((string) $atts['taal']));
    $t = fn(string $tekst): string => esc_html(setprofielen_lijst_t($tekst, $taal));
    if (strtolower(trim((string) $atts['programma'])) === 'rigready') {
        return setprofielen_lijst_rigready($statussen, $taal);
    }
    $tips = in_array(strtolower((string) $atts['tips']), ['ja', '1', 'true'], true);
    // De controles en de tips bij een set gaan over packet: bij een andere toepassing niet laten zien.
    $toepassing = setprofielen_toepassing($atts['toepassing']) ?: 'packet';
    $packet = $toepassing === 'packet';
    // De tips staan alleen in het Nederlands in de database.
    $tips = $tips && $packet && !isset(SETPROFIELEN_LIJST_VERTALING[$taal]);
    try {
        $sets = setprofielen_lijst_gegevens($statussen, $toepassing);
    } catch (Throwable $e) {
        return '<p>' . $t('De lijst met sets is nu niet beschikbaar.') . '</p>';
    }
    if (!$sets) {
        return '<p>' . $t('Nog geen geteste sets.') . '</p>';
    }
    $aantal = array_sum(array_map(fn($s) => count($s['profielen']), $sets));
    $datum = (string) get_option('setprofielen_bijgewerkt', '');
    $uit = '<div class="setprofielen-lijst">' . SETPROFIELEN_LIJST_STIJL;
    $uit .= '<p class="sp-klein">' . count($sets) . ' ' . $t('sets') . ', ' . $aantal . ' ' . $t($aantal === 1 ? 'profiel' : 'profielen') .
        ($datum ? ', ' . $t('bijgewerkt') . ' ' . esc_html(setprofielen_lijst_datum($datum, $taal)) : '') . '</p>';
    $koppen = array_map(fn($k) => '<th>' . $t($k) . '</th>', ['Set', 'Aansluiting', 'Computer', 'Status', 'Meldingen']);
    $uit .= '<table><thead><tr>' . implode('', $koppen) . '</tr></thead><tbody>';
    foreach ($sets as $s) {
        $eerste = true;
        foreach ($s['profielen'] as $p) {
            $set = '';
            if ($eerste) {
                $set = '<b>' . esc_html($s['set']) . '</b>';
                if ($s['controleren'] && $packet) {
                    $set .= '<br><span class="sp-controle" title="' . esc_attr(setprofielen_lijst_t('AX25Chat leest de packet-instellingen uit het menu van deze set (via CAT) en meldt wat anders staat dan aangeraden', $taal)) . '">✓ ' . $t('Set controleren') . '</span>';
                }
                if ($tips && trim($s['tips']) !== '') {
                    $regels = array_filter(array_map('trim', explode("\n", $s['tips'])));
                    $set .= '<ul class="sp-tips">' . implode('', array_map(fn($r) => '<li>' . esc_html($r) . '</li>', $regels)) . '</ul>';
                }
            }
            $platform = $t(SETPROFIELEN_PLATFORM_NAAM[$p['platform']] ?? $p['platform']) .
                ($p['hamlib_min'] ? esc_html(' (Hamlib ' . $p['hamlib_min'] . ' ') . $t('of nieuwer') . ')' : '');
            $meld = (int) $p['werkt'] || (int) $p['mislukt']
                ? (int) $p['werkt'] . ' ' . $t('werkt') . ((int) $p['mislukt'] ? ', ' . (int) $p['mislukt'] . ' ' . $t('niet') : '')
                : $t(['start' => 'vooraf ingevuld', 'beheer' => 'ingevuld door de beheerder'][$p['bron']] ?? '');
            $uit .= '<tr><td>' . $set . '</td><td>' . esc_html(setprofielen_lijst_aansluiting($p, $taal)) . '</td><td>' .
                $platform . '</td><td>' . setprofielen_lijst_status($p['status'], 'Zoek mijn set', $taal) . '</td><td class="sp-klein">' .
                $meld . '</td></tr>';
            $eerste = false;
        }
    }
    $uitleg = ['<b>' . $t('Goedgekeurd') . '</b>: ' . $t('nagekeken door de beheerder.'),
        '<b>' . $t('Bevestigd') . '</b>: ' . $t('door minstens twee stations gemeld.'), $t('Beide gebruikt Zoek mijn set meteen.'),
        '<b>' . $t('Getest') . '</b>: ' . $t('door één station gemeld, wacht nog op een tweede melding.')];
    if ($packet) {
        $uitleg[] = '<b>✓ ' . $t('Set controleren') . '</b>: ' . $t('AX25Chat leest bij deze set de packet-instellingen uit het menu (via CAT) en meldt wat anders staat dan aangeraden; hij verandert zelf niets.');
    }
    return $uit . '</tbody></table><p class="sp-klein">' . implode(' ', $uitleg) . '</p></div>';
}
