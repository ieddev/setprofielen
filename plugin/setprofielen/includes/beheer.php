<?php
/**
 * Beheerpagina in wp-admin: menu "Setprofielen".
 * Tabbladen: Profielen, Sets, Menu's (menusbeheer.php), Meldingen, Deelnemers (deelnemers.php), Importeren/exporteren, Instellingen.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SETPROFIELEN_PAGINA = 'setprofielen';

function setprofielen_menu(): void
{
    $nieuw = (int) setprofielen_db()->get_var('SELECT COUNT(*) FROM ' . setprofielen_tabel('profielen') .
        " WHERE status = 'nieuw'") + setprofielen_deelnemers_nieuw();
    $bolletje = $nieuw ? ' <span class="awaiting-mod">' . $nieuw . '</span>' : '';
    add_menu_page('Setprofielen', 'Setprofielen' . $bolletje, 'manage_options', SETPROFIELEN_PAGINA,
        'setprofielen_pagina', 'dashicons-database', 81);
}

function setprofielen_url(array $args = []): string
{
    return add_query_arg(array_merge(['page' => SETPROFIELEN_PAGINA], $args), admin_url('admin.php'));
}

function setprofielen_actie_url(string $actie, array $args = []): string
{
    return wp_nonce_url(setprofielen_url(array_merge(['sp_actie' => $actie], $args)), 'setprofielen_' . $actie);
}

function setprofielen_terug(array $args, string $melding): void
{
    wp_safe_redirect(setprofielen_url(array_merge($args, ['sp_melding' => rawurlencode($melding)])));
    exit;
}

/** Alle acties (knoppen en formulieren) komen hier langs, vóór de pagina getoond wordt. */
function setprofielen_beheer_acties(): void
{
    if (($_GET['page'] ?? '') !== SETPROFIELEN_PAGINA) {
        return;
    }
    $actie = sanitize_key($_REQUEST['sp_actie'] ?? '');
    if ($actie === '') {
        return;
    }
    if (!current_user_can('manage_options')) {
        wp_die('Geen toegang.');
    }
    check_admin_referer('setprofielen_' . $actie);
    $db = setprofielen_db();
    $tp = setprofielen_tabel('profielen');
    $ts = setprofielen_tabel('sets');
    $id = (int) ($_REQUEST['id'] ?? 0);
    $tab = sanitize_key($_REQUEST['tab'] ?? 'profielen');

    switch ($actie) {
        case 'status':
            $status = sanitize_key($_GET['status'] ?? '');
            if (in_array($status, SETPROFIELEN_STATUS, true)) {
                $db->update($tp, ['status' => $status, 'bijgewerkt' => setprofielen_nu()], ['id' => $id]);
                setprofielen_versie_omhoog();
            }
            setprofielen_terug(['tab' => 'profielen'], "Profiel $id: $status.");
        case 'profiel_weg':
            $db->delete($tp, ['id' => $id]);
            $db->delete(setprofielen_tabel('meldingen'), ['profiel_id' => $id]);
            setprofielen_versie_omhoog();
            setprofielen_terug(['tab' => 'profielen'], "Profiel $id verwijderd.");
        case 'profiel_opslaan':
            $in = wp_unslash($_POST);
            [$p, $fout] = setprofielen_controleer_profiel($in);
            $terug = ['tab' => 'profielen', 'bewerk' => $id ?: 'nieuw'] + (empty($in['kopie']) ? [] : ['kopie' => (int) $in['kopie']]);
            if (!$p) {
                setprofielen_terug($terug, 'Niet opgeslagen: ' . $fout);
            }
            if ($p['toepassing'] !== 'packet') {
                // Modem en TXDELAY zijn van packet. RigReady meldt ze niet: zo past een melding bij dit profiel.
                $p = array_merge($p, ['modem' => '', 'txdelay_ms' => 0]);
            }
            $set_id = (int) ($in['set_id'] ?? 0);
            $status = in_array($in['status'] ?? '', SETPROFIELEN_STATUS, true) ? $in['status'] : 'goedgekeurd';
            $rij = array_merge($p, ['set_id' => $set_id, 'sleutel' => setprofielen_sleutel($set_id, $p),
                'status' => $status, 'notitie' => sanitize_text_field($in['notitie'] ?? ''),
                'bijgewerkt' => setprofielen_nu()]);
            $dubbel = (int) $db->get_var($db->prepare("SELECT id FROM $tp WHERE sleutel = %s AND id <> %d",
                $rij['sleutel'], $id));
            if ($dubbel) {
                setprofielen_terug($terug, "Niet opgeslagen: precies dit profiel bestaat al (nummer $dubbel). Pas eerst iets aan, bijv. Voor.");
            }
            if ($id) {
                $db->update($tp, $rij, ['id' => $id]);
            } else {
                $db->insert($tp, array_merge($rij, ['bron' => 'beheer', 'aangemaakt' => setprofielen_nu()]));
                $id = (int) $db->insert_id;
            }
            setprofielen_versie_omhoog();
            setprofielen_terug(['tab' => 'profielen'], "Profiel $id opgeslagen.");
        case 'set_opslaan':
            $in = wp_unslash($_POST);
            $rij = [
                'merk' => sanitize_text_field($in['merk'] ?? ''),
                'model' => sanitize_text_field($in['model'] ?? ''),
                'hamlib_model' => (int) ($in['hamlib_model'] ?? 0),
                'yaesu_id' => implode(',', array_filter(array_map('trim', explode(',', (string) ($in['yaesu_id'] ?? ''))),
                    fn($x) => (bool) preg_match('/^\d{4}$/', $x))),
                'civ_adres' => preg_match('/^[0-9a-f]{2}$/i', trim((string) ($in['civ_adres'] ?? ''))) ? strtoupper(trim($in['civ_adres'])) : '',
                'alleen_hf' => empty($in['alleen_hf']) ? 0 : 1,
                'geen_hf' => empty($in['geen_hf']) ? 0 : 1,
                'tips' => sanitize_textarea_field($in['tips'] ?? ''),
                'controles' => setprofielen_schoon_controles((string) ($in['controles'] ?? '')),
                'bijgewerkt' => setprofielen_nu(),
            ];
            if ($rij['model'] === '') {
                setprofielen_terug(['tab' => 'sets', 'bewerk' => $id ?: 'nieuw'], 'Niet opgeslagen: vul het model in.');
            }
            if ($id) {
                $db->update($ts, $rij, ['id' => $id]);
            } else {
                $db->insert($ts, $rij);
                $id = (int) $db->insert_id;
            }
            $tu = setprofielen_tabel('usb');
            $db->delete($tu, ['set_id' => $id]);
            foreach (preg_split('/\R/', (string) ($in['usb'] ?? '')) as $regel) {
                if (preg_match('/^\s*([0-9a-f]{4}:[0-9a-f]{4})\s*(.*)$/i', $regel, $m)) {
                    $db->insert($tu, ['set_id' => $id, 'vid_pid' => strtolower($m[1]),
                        'naam' => sanitize_text_field(mb_substr($m[2], 0, 60))]);
                }
            }
            setprofielen_versie_omhoog();
            setprofielen_terug(['tab' => 'sets'], "Set {$rij['merk']} {$rij['model']} opgeslagen.");
        case 'set_weg':
            $aantal = (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM $tp WHERE set_id = %d", $id));
            if ($aantal) {
                setprofielen_terug(['tab' => 'sets'], "Niet verwijderd: deze set heeft nog $aantal profiel(en).");
            }
            $db->delete($ts, ['id' => $id]);
            $db->delete(setprofielen_tabel('usb'), ['set_id' => $id]);
            $db->delete(setprofielen_tabel('menus'), ['set_id' => $id]);
            $db->delete(setprofielen_tabel('deelnemers'), ['set_id' => $id]);
            setprofielen_versie_omhoog();
            setprofielen_terug(['tab' => 'sets'], "Set $id verwijderd.");
        case 'deelnemer_erbij':
        case 'deelnemer_status':
        case 'deelnemer_weg':
            setprofielen_deelnemers_actie($actie, $id);
            break;
        case 'menus_opslaan':
            setprofielen_menus_opslaan();
            break;
        case 'exporteer':
            nocache_headers();
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="setprofielen-' . gmdate('Y-m-d') . '.json"');
            echo wp_json_encode(setprofielen_alles(['nieuw', 'bevestigd', 'goedgekeurd'], true),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        case 'importeer':
            [$sets, $profielen, $fouten, $menus] = setprofielen_importeer((string) wp_unslash($_POST['json'] ?? ''));
            $tekst = "Geïmporteerd: $sets nieuwe set(s), $profielen nieuwe profiel(en), menu's van $menus set(s) of toepassing(en).";
            if ($fouten) {
                $tekst .= ' Overgeslagen: ' . implode(' · ', array_slice($fouten, 0, 5));
            }
            setprofielen_terug(['tab' => 'import'], $tekst);
        case 'instellingen':
            update_option('setprofielen_drempel', max(1, min(10, (int) ($_POST['drempel'] ?? 2))));
            update_option('setprofielen_limiet', max(1, min(1000, (int) ($_POST['limiet'] ?? 20))));
            update_option('setprofielen_mail', empty($_POST['mail']) ? 0 : 1);
            $aan = sanitize_email(wp_unslash($_POST['probleem_aan'] ?? ''));
            update_option('setprofielen_probleem_aan', is_email($aan) ? $aan : '');
            update_option('setprofielen_programmas', sanitize_text_field(wp_unslash($_POST['programmas'] ?? 'AX25Chat,RigReady,Noodnet,WeSC')));
            setprofielen_terug(['tab' => 'instellingen'], 'Instellingen opgeslagen.');
    }
}

/**
 * Importeren: hetzelfde formaat als /alle en de export ({"sets": [{merk, model, hamlib_model, ..., profielen: [...]}]}),
 * of één set zo'n object. Sets worden herkend aan hun Hamlib-model; bestaande profielen worden overgeslagen.
 * Een profiel zonder status wordt 'goedgekeurd' (de beheerder importeert het zelf). Menu's ("menus": {"ft8": {"checks": [...]}})
 * vervangen wat er voor die set en toepassing stond.
 */
function setprofielen_importeer(string $json): array
{
    $data = json_decode($json, true);
    if (!is_array($data)) {
        return [0, 0, ['geen geldige JSON'], 0];
    }
    $lijst = isset($data['sets']) ? $data['sets'] : (isset($data['model']) ? [$data] : $data);
    $db = setprofielen_db();
    $ts = setprofielen_tabel('sets');
    $tp = setprofielen_tabel('profielen');
    $nieuwe_sets = $nieuwe_prof = $menus = 0;
    $fouten = [];
    foreach ((array) $lijst as $s) {
        if (!is_array($s) || empty($s['model'])) {
            $fouten[] = 'set zonder model';
            continue;
        }
        $hamlib = (int) ($s['hamlib_model'] ?? 0);
        $set_id = $hamlib ? (int) $db->get_var($db->prepare("SELECT id FROM $ts WHERE hamlib_model = %d ORDER BY id LIMIT 1",
            $hamlib)) : (int) $db->get_var($db->prepare("SELECT id FROM $ts WHERE merk = %s AND model = %s ORDER BY id LIMIT 1",
            sanitize_text_field($s['merk'] ?? ''), sanitize_text_field($s['model'])));   // set zonder CAT: op naam
        if (!$set_id) {
            $yid = is_array($s['yaesu_id'] ?? null) ? implode(',', $s['yaesu_id']) : (string) ($s['yaesu_id'] ?? '');
            $db->insert($ts, [
                'merk' => sanitize_text_field($s['merk'] ?? ''), 'model' => sanitize_text_field($s['model']),
                'hamlib_model' => $hamlib, 'yaesu_id' => preg_replace('/[^\d,]/', '', $yid),
                'civ_adres' => preg_match('/^[0-9a-f]{2}$/i', (string) ($s['civ_adres'] ?? '')) ? strtoupper($s['civ_adres']) : '',
                'alleen_hf' => empty($s['alleen_hf']) ? 0 : 1, 'geen_hf' => empty($s['geen_hf']) ? 0 : 1,
                'tips' => sanitize_textarea_field($s['tips'] ?? ''),
                'controles' => setprofielen_schoon_controles((string) ($s['controles'] ?? '')), 'bijgewerkt' => setprofielen_nu(),
            ]);
            $set_id = (int) $db->insert_id;
            $nieuwe_sets++;
            foreach ((array) ($s['usb'] ?? []) as $u) {
                if (is_array($u) && preg_match('/^[0-9a-f]{4}:[0-9a-f]{4}$/i', (string) ($u['vid_pid'] ?? ''))) {
                    $db->insert(setprofielen_tabel('usb'), ['set_id' => $set_id, 'vid_pid' => strtolower($u['vid_pid']),
                        'naam' => sanitize_text_field($u['naam'] ?? '')]);
                }
            }
        }
        foreach (array_merge((array) ($s['profielen'] ?? []), (array) ($s['profielen_toepassing'] ?? [])) as $in) {
            [$p, $fout] = is_array($in) ? setprofielen_controleer_profiel($in) : [null, 'geen profiel'];
            if (!$p) {
                $fouten[] = "{$s['model']}: $fout";
                continue;
            }
            $sleutel = setprofielen_sleutel($set_id, $p);
            if ($db->get_var($db->prepare("SELECT id FROM $tp WHERE sleutel = %s", $sleutel))) {
                continue;
            }
            $status = in_array($in['status'] ?? '', SETPROFIELEN_STATUS, true) ? $in['status'] : 'goedgekeurd';
            $db->insert($tp, array_merge($p, ['set_id' => $set_id, 'sleutel' => $sleutel, 'status' => $status,
                'bron' => 'beheer', 'notitie' => sanitize_text_field($in['notitie'] ?? ''),
                'aangemaakt' => setprofielen_nu(), 'bijgewerkt' => setprofielen_nu()]));
            $nieuwe_prof++;
        }
        foreach ((array) ($s['menus'] ?? []) as $naam => $in) {
            $toepassing = is_string($naam) && $naam !== '' ? setprofielen_toepassing($naam) : '';
            [$gegevens, $fout] = $toepassing && is_array($in) ? setprofielen_menus_schoon($in) : [null, ["onbekende toepassing $naam"]];
            if (!$gegevens) {
                $fouten[] = "{$s['model']}: " . implode(', ', $fout);
            } elseif (setprofielen_menus_bewaar($set_id, $toepassing, $gegevens)) {
                $menus++;
            }
        }
    }
    if ($nieuwe_sets || $nieuwe_prof || $menus) {
        setprofielen_versie_omhoog();
    }
    return [$nieuwe_sets, $nieuwe_prof, $fouten, $menus];
}

function setprofielen_pagina(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $tab = sanitize_key($_GET['tab'] ?? 'profielen');
    $tabs = ['profielen' => 'Profielen', 'sets' => 'Sets', 'menus' => "Menu's", 'meldingen' => 'Meldingen', 'deelnemers' => 'Deelnemers', 'gebruik' => 'Gebruik',
        'import' => 'Importeren / exporteren', 'instellingen' => 'Instellingen'];
    echo '<div class="wrap"><h1>Setprofielen</h1>';
    echo '<p>Werkende instellingen per transceiver voor <em>Zoek mijn set</em> in AX25Chat, RigReady, Noodnet en WeSC. Versie van de lijst: <strong>'
        . (int) get_option('setprofielen_versie', 1) . '</strong>.</p>';
    if (!empty($_GET['sp_melding'])) {
        echo '<div class="notice notice-info is-dismissible"><p>' . esc_html(wp_unslash(rawurldecode($_GET['sp_melding'])))
            . '</p></div>';
    }
    echo '<nav class="nav-tab-wrapper">';
    foreach ($tabs as $k => $naam) {
        printf('<a class="nav-tab%s" href="%s">%s</a>', $k === $tab ? ' nav-tab-active' : '',
            esc_url(setprofielen_url(['tab' => $k])), esc_html($naam));
    }
    echo '</nav><div style="margin-top:1em">';
    match ($tab) {
        'sets' => setprofielen_tab_sets(),
        'menus' => setprofielen_tab_menus(),
        'meldingen' => setprofielen_tab_meldingen(),
        'deelnemers' => setprofielen_tab_deelnemers(),
        'gebruik' => setprofielen_tab_gebruik(),
        'import' => setprofielen_tab_import(),
        'instellingen' => setprofielen_tab_instellingen(),
        default => setprofielen_tab_profielen(),
    };
    echo '</div></div>';
}

function setprofielen_setnamen(): array
{
    $uit = [];
    foreach (setprofielen_db()->get_results('SELECT id, merk, model, hamlib_model FROM ' . setprofielen_tabel('sets') .
        ' ORDER BY merk, model', ARRAY_A) ?: [] as $s) {
        $uit[(int) $s['id']] = trim(($s['merk'] ?: '(nog geen merk)') . ' ' . $s['model']);
    }
    return $uit;
}

/** Met welke programma's een profiel volgens de meldingen werkte: [profiel_id => 'KOGGE Chat, WSJT-X']. */
function setprofielen_doelen(): array
{
    $uit = [];
    foreach (setprofielen_db()->get_results('SELECT profiel_id, doel FROM ' . setprofielen_tabel('meldingen')
        . " WHERE uitkomst = 'werkt' AND doel <> ''", ARRAY_A) ?: [] as $r) {
        $uit[(int) $r['profiel_id']] = array_merge($uit[(int) $r['profiel_id']] ?? [], explode(', ', $r['doel']));
    }
    return array_map(function (array $namen): string {
        $namen = array_unique($namen);
        natcasesort($namen);
        return implode(', ', $namen);
    }, $uit);
}

function setprofielen_tab_profielen(): void
{
    $db = setprofielen_db();
    $bewerk = $_GET['bewerk'] ?? '';
    if ($bewerk !== '') {
        setprofielen_form_profiel($bewerk === 'nieuw' ? 0 : (int) $bewerk, (int) ($_GET['kopie'] ?? 0));
        return;
    }
    $filter = sanitize_key($_GET['status'] ?? '');
    $waar = in_array($filter, SETPROFIELEN_STATUS, true) ? $db->prepare('WHERE p.status = %s', $filter)
        : "WHERE p.status <> 'afgekeurd'";
    [$sorteer, $richting] = setprofielen_sortering();
    $rijen = $db->get_results('SELECT p.* FROM ' . setprofielen_tabel('profielen') . ' p LEFT JOIN '
        . setprofielen_tabel('sets') . " s ON s.id = p.set_id $waar ORDER BY "
        . setprofielen_order_by($sorteer, $richting), ARRAY_A) ?: [];
    $namen = setprofielen_setnamen();
    $kop = fn(string $label, string $kolom = '') => setprofielen_kolomkop($label, $kolom, $sorteer, $richting, $filter);
    echo '<p><a class="button button-primary" href="' . esc_url(setprofielen_url(['bewerk' => 'nieuw'])) . '">Profiel toevoegen</a> ';
    echo 'Toon: ';
    foreach (['' => 'alles behalve afgekeurd'] + array_combine(SETPROFIELEN_STATUS, SETPROFIELEN_STATUS) as $k => $naam) {
        printf('<a href="%s"%s>%s</a> &nbsp;', esc_url(setprofielen_url(['status' => $k, 'sorteer' => $sorteer, 'richting' => $richting])),
            $k === $filter ? ' style="font-weight:bold"' : '', esc_html($naam));
    }
    echo '</p><p class="description">De programma\'s krijgen alleen <strong>bevestigd</strong> en <strong>goedgekeurd</strong>. '
        . 'Een nieuw profiel wordt vanzelf bevestigd na ' . (int) get_option('setprofielen_drempel', 2)
        . ' geslaagde meldingen van verschillende installaties.</p>';
    echo '<style>.sp-grens td{border-top:2px solid #8c8f94}</style>';
    echo '<table class="widefat striped"><thead><tr>' . $kop('#', 'id') . $kop('Set', 'set') . $kop('Voor') . $kop('Platform', 'platform')
        . $kop('Hamlib-model', 'hamlib') . $kop('Baud') . $kop('Handshake') . $kop('PTT') . $kop('Mode / modem') . $kop('Geluid')
        . $kop('Hamlib vanaf') . $kop('Status', 'status') . $kop('Werkt / mislukt', 'werkt') . $kop('Notitie') . $kop('')
        . '</tr></thead><tbody>';
    if (!$rijen) {
        echo '<tr><td colspan="15">Geen profielen.</td></tr>';
    }
    $vorige_set = null;
    $doelen = setprofielen_doelen();
    foreach ($rijen as $r) {
        // Gesorteerd op set: een lijntje tussen de sets, zodat de profielen van één set als groep te zien zijn.
        $grens = $sorteer === 'set' && $vorige_set !== null && $vorige_set !== (int) $r['set_id'];
        $vorige_set = (int) $r['set_id'];
        $twijfel = (int) $r['mislukt'] >= 3 && (int) $r['mislukt'] > (int) $r['werkt'];
        $letop = setprofielen_geluid_letop($r);
        $knoppen = [];
        foreach (['goedgekeurd' => 'Goedkeuren', 'afgekeurd' => 'Afkeuren'] as $st => $label) {
            if ($r['status'] !== $st) {
                $knoppen[] = sprintf('<a href="%s">%s</a>', esc_url(setprofielen_actie_url('status',
                    ['id' => $r['id'], 'status' => $st])), $label);
            }
        }
        $knoppen[] = sprintf('<a href="%s">Bewerken</a>', esc_url(setprofielen_url(['bewerk' => $r['id']])));
        $knoppen[] = sprintf('<a href="%s">Kopiëren</a>', esc_url(setprofielen_url(['bewerk' => 'nieuw', 'kopie' => $r['id']])));
        $knoppen[] = sprintf('<a href="%s" onclick="return confirm(\'Profiel %d verwijderen?\')" style="color:#b32d2e">Verwijderen</a>',
            esc_url(setprofielen_actie_url('profiel_weg', ['id' => $r['id']])), (int) $r['id']);
        printf('<tr%s><td>%d</td><td>%s</td><td>%s%s</td><td>%s</td><td>%s</td><td>%d</td><td>%s</td><td>%s</td><td>%s</td>'
            . '<td>%s%s</td><td>%s</td><td><strong>%s</strong>%s</td><td>%d / %d</td><td>%s</td><td>%s</td></tr>',
            setprofielen_rijstijl($twijfel ? 'background:#fcf0f1' : ($letop ? 'background:#fcf9e8' : ''), $grens), (int) $r['id'], esc_html($namen[(int) $r['set_id']] ?? '?'),
            esc_html(SETPROFIELEN_TOEPASSINGEN[$r['toepassing']] ?? $r['toepassing']),
            isset($doelen[(int) $r['id']]) ? '<br><small>' . esc_html($doelen[(int) $r['id']]) . '</small>' : '', esc_html($r['platform']), (int) $r['cat_model'] ?: esc_html('geen CAT: ' . $r['aansluiting']), (int) $r['cat_baud'],
            esc_html($r['cat_handshake'] ?: 'standaard'), esc_html($r['ptt_methode'] . ($r['ptt_letter'] ? ' poort ' . $r['ptt_letter'] : '')),
            esc_html(trim(($r['cat_mode'] ?: 'auto') . ' / ' . ($r['modem'] ?: 'auto'))), esc_html($r['geluid']),
            $letop ? '<br><em style="color:#996800">' . esc_html($letop) . '</em>' : '', esc_html($r['hamlib_min']), esc_html($r['status']), $twijfel ? '<br><em>vaak mislukt</em>' : '',
            (int) $r['werkt'], (int) $r['mislukt'], esc_html($r['notitie'] . ($r['bron'] !== 'beheer' ? " ({$r['bron']})" : '')),
            implode(' · ', $knoppen));
    }
    echo '</tbody></table>';
}

/** Kolommen waarop de lijst Profielen gesorteerd kan worden (sleutel in ?sorteer=). Standaard: op set. */
const SETPROFIELEN_SORTEER = ['set', 'id', 'platform', 'hamlib', 'status', 'werkt'];

function setprofielen_sortering(): array
{
    $sorteer = sanitize_key($_GET['sorteer'] ?? 'set');
    if (!in_array($sorteer, SETPROFIELEN_SORTEER, true)) {
        $sorteer = 'set';
    }
    $richting = strtolower((string) ($_GET['richting'] ?? '')) === 'desc' ? 'desc' : 'asc';
    return [$sorteer, $richting];
}

/** ORDER BY voor de lijst Profielen (p = profielen, s = sets). Alleen vaste stukken SQL, niets uit de URL. */
function setprofielen_order_by(string $sorteer, string $richting): string
{
    $r = $richting === 'desc' ? 'DESC' : 'ASC';
    $set = "s.merk = '' $r, s.merk $r, s.model $r, p.set_id $r";
    $status = "FIELD(p.status, 'nieuw', 'bevestigd', 'goedgekeurd', 'afgekeurd') $r";
    return match ($sorteer) {
        'id' => "p.id $r",
        'platform' => "p.platform $r, $set, p.id",
        'hamlib' => "p.cat_model $r, $set, p.id",
        'status' => "$status, $set, p.id",
        'werkt' => "p.werkt $r, p.mislukt " . ($r === 'ASC' ? 'DESC' : 'ASC') . ", $set, p.id",
        default => "$set, p.toepassing, p.platform, $status, p.id",
    };
}

/** Kolomkop; met $kolom is hij klikbaar (nog een keer klikken = andersom), in de opmaak van WordPress zelf. */
function setprofielen_kolomkop(string $label, string $kolom, string $sorteer, string $richting, string $filter): string
{
    if ($kolom === '') {
        return '<th>' . esc_html($label) . '</th>';
    }
    $actief = $kolom === $sorteer;
    $nieuw = $actief && $richting === 'asc' ? 'desc' : 'asc';
    $args = ['sorteer' => $kolom, 'richting' => $nieuw];
    if ($filter !== '') {
        $args['status'] = $filter;
    }
    $klasse = $actief ? "sorted $richting" : 'sortable desc';
    return sprintf('<th class="manage-column %s" aria-sort="%s"><a href="%s"><span>%s</span><span class="sorting-indicators">'
        . '<span class="sorting-indicator asc" aria-hidden="true"></span><span class="sorting-indicator desc" aria-hidden="true">'
        . '</span></span></a></th>', esc_attr($klasse), $actief ? ($richting === 'asc' ? 'ascending' : 'descending') : 'none',
        esc_url(setprofielen_url($args)), esc_html($label));
}

function setprofielen_rijstijl(string $stijl, bool $grens): string
{
    return ($grens ? ' class="sp-grens"' : '') . ($stijl !== '' ? ' style="' . $stijl . '"' : '');
}

function setprofielen_select(string $naam, array $keuzes, $huidig): string
{
    $h = '<select name="' . esc_attr($naam) . '">';
    foreach ($keuzes as $k => $v) {
        $h .= sprintf('<option value="%s"%s>%s</option>', esc_attr((string) $k), selected((string) $k, (string) $huidig, false),
            esc_html((string) $v));
    }
    return $h . '</select>';
}

/** Het formulier voor een profiel. Met $kopie: een nieuw profiel, vooraf ingevuld met de gegevens van dat profiel. */
function setprofielen_form_profiel(int $id, int $kopie = 0): void
{
    $db = setprofielen_db();
    $kopie = $id ? 0 : $kopie;
    $r = $id || $kopie ? $db->get_row($db->prepare('SELECT * FROM ' . setprofielen_tabel('profielen') . ' WHERE id = %d',
        $id ?: $kopie), ARRAY_A) : null;
    if ($kopie && $r) {
        // De notitie en de status horen bij de test van het andere profiel.
        $r = array_merge($r, ['status' => 'goedgekeurd', 'notitie' => '']);
    }
    $kopie = $r ? $kopie : 0;
    $r = $r ?: ['set_id' => 0, 'toepassing' => 'packet', 'platform' => 'alle', 'cat_model' => '', 'cat_baud' => 38400, 'cat_handshake' => '',
        'ptt_methode' => 'CAT', 'ptt_letter' => '', 'cat_mode' => '', 'modem' => '', 'txdelay_ms' => 0, 'geluid' => '',
        'hamlib_min' => '', 'status' => 'goedgekeurd', 'notitie' => ''];
    $tw = fn(array $l) => array_combine($l, array_map(fn($x) => $x === '' ? '(automatisch)' : $x, $l));
    echo '<h2>' . ($id ? "Profiel $id bewerken" : ($kopie ? "Kopie van profiel $kopie" : 'Profiel toevoegen')) . '</h2>';
    if ($kopie) {
        echo '<p class="description">Pas aan wat anders is, bijvoorbeeld <strong>Voor</strong>, en klik op Opslaan. '
            . "Profiel $kopie zelf verandert niet.</p>";
    }
    echo '<form method="post" action="' . esc_url(setprofielen_url()) . '">';
    wp_nonce_field('setprofielen_profiel_opslaan');
    echo '<input type="hidden" name="sp_actie" value="profiel_opslaan"><input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="kopie" value="' . $kopie . '">';
    echo '<table class="form-table">';
    $regels = [
        ['Set', setprofielen_select('set_id', setprofielen_setnamen(), $r['set_id'])],
        ['Voor', setprofielen_select('toepassing', SETPROFIELEN_TOEPASSINGEN, $r['toepassing'])
            . ' <span class="description">AX25Chat gebruikt alleen Packet</span>'],
        ['Platform', setprofielen_select('platform', array_combine(SETPROFIELEN_PLATFORMS, SETPROFIELEN_PLATFORMS), $r['platform'])
            . ' <span class="description">linux geldt ook voor de Pi</span>'],
        ['Hamlib-model', '<input name="cat_model" type="number" min="0" required value="' . esc_attr($r['cat_model']) . '">'
            . ' <span class="description">het nummer uit <code>rigctl -l</code>, bijv. 1035; 0 bij een set zonder CAT</span>'],
        ['Aansluiting', setprofielen_select('aansluiting', ['' => 'De set zelf (met CAT)', 'digirig' => 'DigiRig',
            'geluidskaart' => 'Losse USB-geluidskaart (VOX)', 'anders' => 'Andere interface'], $r['aansluiting'] ?? '')
            . ' <span class="description">alleen bij een set zonder CAT (Hamlib-model 0)</span>'],
        ['CAT-snelheid', setprofielen_select('cat_baud', array_combine(SETPROFIELEN_BAUD, SETPROFIELEN_BAUD), $r['cat_baud'])],
        ['Handshake', setprofielen_select('cat_handshake', ['' => 'Standaard van het model', 'geen' => 'Geen handshake, RTS aan'],
            $r['cat_handshake'])],
        ['PTT', setprofielen_select('ptt_methode', array_combine(SETPROFIELEN_PTT, SETPROFIELEN_PTT), $r['ptt_methode'])
            . ' poort ' . setprofielen_select('ptt_letter', ['' => '-', 'A' => 'A', 'B' => 'B'], $r['ptt_letter'])
            . ' <span class="description">poort alleen bij RTS/DTR op een set met twee USB-poorten</span>'],
        ['Mode', setprofielen_select('cat_mode', $tw(SETPROFIELEN_MODE), $r['cat_mode'])],
        ['Modem (baud)', setprofielen_select('modem', $tw(SETPROFIELEN_MODEM), $r['modem'])
            . ' <span class="description">alleen bij Packet, net als TXDELAY</span>'],
        ['TXDELAY (ms)', '<input name="txdelay_ms" type="number" min="0" max="2000" value="' . esc_attr($r['txdelay_ms']) . '">'
            . ' <span class="description">0 = standaard van het programma</span>'],
        ['Geluidskaart', '<input name="geluid" class="regular-text" value="' . esc_attr($r['geluid']) . '">'
            . ' <span class="description">een stukje van de naam, bijv. USB Audio CODEC</span>'
            . (setprofielen_geluid_letop($r) ? '<p style="color:#996800"><strong>' . esc_html(ucfirst(setprofielen_geluid_letop($r)))
                . '.</strong> Zo\'n profiel wordt niet vanzelf bevestigd: keur het zelf goed als het klopt.</p>' : '')],
        ['Hamlib vanaf', '<input name="hamlib_min" value="' . esc_attr($r['hamlib_min']) . '" placeholder="bijv. 4.7">'],
        ['Status', setprofielen_select('status', array_combine(SETPROFIELEN_STATUS, SETPROFIELEN_STATUS), $r['status'])],
        ['Notitie', '<input name="notitie" class="large-text" value="' . esc_attr($r['notitie']) . '">'
            . '<p class="description">Voor jezelf en in de API, bijv. wie het getest heeft. Geen roepnamen van anderen zonder hun ok.</p>'],
    ];
    foreach ($regels as [$label, $veld]) {
        echo "<tr><th>$label</th><td>$veld</td></tr>";
    }
    echo '</table>';
    submit_button('Opslaan');
    echo '<a href="' . esc_url(setprofielen_url()) . '">Terug</a></form>';
}

function setprofielen_tab_sets(): void
{
    $db = setprofielen_db();
    $bewerk = $_GET['bewerk'] ?? '';
    if ($bewerk !== '') {
        setprofielen_form_set($bewerk === 'nieuw' ? 0 : (int) $bewerk);
        return;
    }
    $sets = $db->get_results('SELECT s.*, (SELECT COUNT(*) FROM ' . setprofielen_tabel('profielen') . ' p WHERE p.set_id = s.id) AS n
        FROM ' . setprofielen_tabel('sets') . " s ORDER BY s.merk = '', s.merk, s.model", ARRAY_A) ?: [];
    $usb = $db->get_results('SELECT * FROM ' . setprofielen_tabel('usb'), ARRAY_A) ?: [];
    echo '<p><a class="button button-primary" href="' . esc_url(setprofielen_url(['tab' => 'sets', 'bewerk' => 'nieuw']))
        . '">Set toevoegen</a></p>';
    echo '<p class="description">Een set zonder merk is automatisch gemaakt uit een melding met een onbekend Hamlib-model: '
        . 'geef hem een merk en naam.</p>';
    echo '<table class="widefat striped"><thead><tr><th>Merk</th><th>Model</th><th>Hamlib</th><th>Yaesu-ID</th><th>Banden</th>'
        . '<th>USB</th><th>Tips</th><th>Controles</th><th>Profielen</th><th></th></tr></thead><tbody>';
    foreach ($sets as $s) {
        $u = array_map(fn($x) => trim($x['vid_pid'] . ' ' . $x['naam']), array_filter($usb, fn($x) => (int) $x['set_id'] === (int) $s['id']));
        $banden = $s['alleen_hf'] ? 'alleen HF/6 m' : ($s['geen_hf'] ? 'geen HF' : 'alle');
        printf('<tr><td>%s</td><td>%s</td><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%d</td>'
            . '<td><a href="%s">Bewerken</a>%s</td></tr>',
            esc_html($s['merk'] ?: '—'), esc_html($s['model']), (int) $s['hamlib_model'], esc_html($s['yaesu_id']),
            $banden, esc_html(implode(', ', $u)), $s['tips'] !== '' ? 'ja' : '',
            trim((string) ($s['controles'] ?? '')) !== '' ? count(setprofielen_controle_regels($s['controles'])) : '', (int) $s['n'],
            esc_url(setprofielen_url(['tab' => 'sets', 'bewerk' => $s['id']])),
            (int) $s['n'] ? '' : sprintf(' · <a href="%s" onclick="return confirm(\'Set verwijderen?\')" style="color:#b32d2e">Verwijderen</a>',
                esc_url(setprofielen_actie_url('set_weg', ['id' => $s['id']]))));
    }
    echo '</tbody></table>';
}

function setprofielen_form_set(int $id): void
{
    $db = setprofielen_db();
    $s = $id ? $db->get_row($db->prepare('SELECT * FROM ' . setprofielen_tabel('sets') . ' WHERE id = %d', $id), ARRAY_A) : null;
    $s = $s ?: ['merk' => '', 'model' => '', 'hamlib_model' => '', 'yaesu_id' => '', 'civ_adres' => '', 'alleen_hf' => 0, 'geen_hf' => 0, 'tips' => '', 'controles' => ''];
    $usb = $id ? $db->get_results($db->prepare('SELECT * FROM ' . setprofielen_tabel('usb') . ' WHERE set_id = %d', $id), ARRAY_A) : [];
    echo '<h2>' . ($id ? 'Set bewerken' : 'Set toevoegen') . '</h2>';
    echo '<form method="post" action="' . esc_url(setprofielen_url(['tab' => 'sets'])) . '">';
    wp_nonce_field('setprofielen_set_opslaan');
    echo '<input type="hidden" name="sp_actie" value="set_opslaan"><input type="hidden" name="id" value="' . $id . '">';
    echo '<table class="form-table">';
    $regels = [
        ['Merk', '<input name="merk" value="' . esc_attr($s['merk']) . '">'],
        ['Model', '<input name="model" required value="' . esc_attr($s['model']) . '">'],
        ['Hamlib-model', '<input name="hamlib_model" type="number" value="' . esc_attr($s['hamlib_model']) . '">'],
        ['Yaesu-ID', '<input name="yaesu_id" value="' . esc_attr($s['yaesu_id']) . '" placeholder="bijv. 0570,0670">'
            . ' <span class="description">antwoord op de CAT-opdracht ID; (meerdere met komma)</span>'],
        ['CI-V-adres', '<input name="civ_adres" size="4" maxlength="2" pattern="[0-9A-Fa-f]{2}" value="' . esc_attr($s['civ_adres'])
            . '" placeholder="A2"> <span class="description">alleen Icom: standaard van de fabriek, zonder h</span>'],
        ['Banden', '<label><input type="checkbox" name="alleen_hf" value="1"' . checked($s['alleen_hf'], 1, false)
            . '> alleen HF en 6 m (geen 2 m)</label><br><label><input type="checkbox" name="geen_hf" value="1"'
            . checked($s['geen_hf'], 1, false) . '> geen HF (alleen 2 m / 70 cm)</label>'],
        ['USB-kenmerken', '<textarea name="usb" rows="3" class="large-text code">' . esc_textarea(implode("\n",
            array_map(fn($u) => trim($u['vid_pid'] . ' ' . $u['naam']), $usb))) . '</textarea>'
            . '<p class="description">Eén per regel: VID:PID en eventueel een stukje van de naam dat in de USB-naam moet staan. '
            . 'Bijv. <code>10c4:ea60 IC-9700</code> (Icom) of <code>10c4:ea70</code> (CP2105 van Yaesu, past op elke set ermee).</p>'],
        ['Tips', '<textarea name="tips" rows="6" class="large-text">' . esc_textarea($s['tips']) . '</textarea>'
            . '<p class="description">Menu-instellingen op de set. AX25Chat laat ze zien bij het voorstel van Zoek mijn set (Noodnet en WeSC straks ook).</p>'],
        ['Controles', '<textarea name="controles" rows="8" class="large-text code">' . esc_textarea($s['controles'] ?? '') . '</textarea>'
            . '<p class="description">Menu-instellingen die AX25Chat via CAT uitleest en controleert (alleen lezen, de set wordt niet veranderd). '
            . 'Eén per regel: <code>opdracht | naam | goed | waarden | als | uitleg</code>, bijv. '
            . '<code>EX075 | FM OUT LEVEL | 55-70 | | mode=FM | Menu 075 FM OUT LEVEL op 55 tot 70.</code> '
            . 'Zie BEHEER.md op GitHub voor de uitleg.</p>'],
    ];
    foreach ($regels as [$label, $veld]) {
        echo "<tr><th>$label</th><td>$veld</td></tr>";
    }
    echo '</table>';
    submit_button('Opslaan');
    echo '<a href="' . esc_url(setprofielen_url(['tab' => 'sets'])) . '">Terug</a></form>';
}

function setprofielen_tab_meldingen(): void
{
    $db = setprofielen_db();
    $rijen = $db->get_results('SELECT m.*, p.set_id, p.toepassing, p.cat_mode FROM ' . setprofielen_tabel('meldingen') . ' m LEFT JOIN '
        . setprofielen_tabel('profielen') . ' p ON p.id = m.profiel_id ORDER BY m.datum DESC, m.id DESC LIMIT 200', ARRAY_A) ?: [];
    $menus = setprofielen_menus_alle();
    $namen = setprofielen_setnamen();
    echo '<p class="description">De laatste 200 meldingen. Er staat geen roepnaam of IP-adres in; "station" is een '
        . 'versleuteld nummer van de installatie, zodat te zien is of meldingen van hetzelfde station komen.</p>'
        . '<p class="description">Een <strong style="color:#996800">oranje</strong> menu staat anders dan het advies dat nu bij '
        . 'Menu\'s staat. Eén afwijking zegt weinig. Wijken meerdere stations op dezelfde manier af, kijk dan of het advies wel klopt.</p>';
    echo '<table class="widefat striped"><thead><tr><th>Datum (UTC)</th><th>Profiel</th><th>Set</th><th>Uitkomst</th><th>Programma</th>'
        . '<th>Platform</th><th>Hamlib</th><th>USB</th><th>Yaesu-ID</th><th>Station</th><th>Menu\'s</th></tr></thead><tbody>';
    if (!$rijen) {
        echo '<tr><td colspan="11">Nog geen meldingen.</td></tr>';
    }
    foreach ($rijen as $r) {
        printf('<tr><td>%s</td><td><a href="%s">%d</a></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td>'
            . '<td>%s</td><td><code>%s</code></td><td>%s</td></tr>',
            esc_html($r['datum']), esc_url(setprofielen_url(['bewerk' => $r['profiel_id']])), (int) $r['profiel_id'],
            esc_html($namen[(int) $r['set_id']] ?? '?'), esc_html($r['uitkomst']), esc_html($r['programma'] . ' ' . $r['versie'] . ($r['doel'] !== '' ? ' (' . $r['doel'] . ')' : '')), esc_html($r['platform']),
            esc_html($r['hamlib']), esc_html($r['usb']), esc_html($r['yaesu_id']), esc_html(substr($r['installatie'], 0, 8)),
            ($r['firmware'] !== '' ? esc_html("firmware {$r['firmware']}") . '<br>' : '')
                . setprofielen_menus_cel((string) $r['menus'], $menus, (int) $r['set_id'], (string) $r['toepassing'],
                    (string) $r['cat_mode']));
    }
    echo '</tbody></table>';
}

/** De menustanden van een melding, één per regel; wat afwijkt van het advies staat bovenaan in oranje. */
function setprofielen_menus_cel(string $gemeld, array $menus, int $set_id, string $toepassing, string $mode = ''): string
{
    $af = $rest = [];
    foreach (setprofielen_menus_beoordeel($gemeld, $menus, $set_id, $toepassing, $mode) as $b) {
        if ($b['wijkt_af']) {
            $af[] = '<strong style="color:#996800">' . esc_html(setprofielen_menu_afwijking($b)) . '</strong>';
        } else {
            $rest[] = esc_html($b['telt_niet'] ? setprofielen_menu_afwijking($b) : "{$b['naam']}: {$b['waarde']}");
        }
    }
    return implode('<br>', array_merge($af, $rest));
}

function setprofielen_tab_import(): void
{
    echo '<h2>Exporteren</h2><p>Alle sets, menu\'s en profielen (behalve afgekeurde) als JSON. Het formaat is dat van '
        . '<code>/alle</code>, met wat niet voor packet is in eigen velden. Gebruik dit als reservekopie, of als momentopname voor een release van AX25Chat, Noodnet of WeSC.</p>';
    echo '<p><a class="button" href="' . esc_url(setprofielen_actie_url('exporteer')) . '">JSON downloaden</a></p>';
    echo '<h2>Importeren</h2><p>Plak JSON in hetzelfde formaat (bijvoorbeeld een profiel dat Claude uit een zoeklog maakte). '
        . 'Sets worden herkend aan hun Hamlib-model; een profiel dat al bestaat wordt overgeslagen. '
        . 'Menu\'s vervangen wat er voor die set en toepassing stond. Een profiel zonder status '
        . 'wordt <strong>goedgekeurd</strong>.</p>';
    echo '<form method="post" action="' . esc_url(setprofielen_url(['tab' => 'import'])) . '">';
    wp_nonce_field('setprofielen_importeer');
    echo '<input type="hidden" name="sp_actie" value="importeer">';
    echo '<textarea name="json" rows="14" class="large-text code" placeholder=\'{"sets": [{"merk": "Yaesu", "model": "FTDX3000", '
        . '"hamlib_model": 1037, "profielen": [{"platform": "windows", "cat_model": 1037, "cat_baud": 38400, "ptt_methode": "CAT"}]}]}\'></textarea>';
    submit_button('Importeren');
    echo '</form>';
}

function setprofielen_tab_instellingen(): void
{
    $api = rest_url(SETPROFIELEN_NS . '/');
    echo '<form method="post" action="' . esc_url(setprofielen_url(['tab' => 'instellingen'])) . '">';
    wp_nonce_field('setprofielen_instellingen');
    echo '<input type="hidden" name="sp_actie" value="instellingen"><table class="form-table">';
    echo '<tr><th>Bevestigd na</th><td><input name="drempel" type="number" min="1" max="10" value="'
        . (int) get_option('setprofielen_drempel', 2) . '"> geslaagde meldingen van verschillende installaties</td></tr>';
    echo '<tr><th>Daglimiet</th><td><input name="limiet" type="number" min="1" max="1000" value="'
        . (int) get_option('setprofielen_limiet', 20) . '"> meldingen per IP-adres per dag</td></tr>';
    echo '<tr><th>Mail</th><td><label><input type="checkbox" name="mail" value="1"' . checked(get_option('setprofielen_mail', 1), 1, false)
        . '> Mail naar ' . esc_html(get_option('admin_email')) . ' bij een nieuw profiel</label>'
        . '<p class="description">Het beheerdersadres van WordPress (Instellingen → Algemeen).</p></td></tr>';
    echo '<tr><th>Probleemmeldingen naar</th><td><input name="probleem_aan" type="email" class="regular-text" value="'
        . esc_attr((string) get_option('setprofielen_probleem_aan', '')) . '" placeholder="' . esc_attr(get_option('admin_email'))
        . '"><p class="description">Knop <i>Probleem melden</i> in AX25Chat: de beschrijving en de logboeken (bijlage) '
        . 'komen op dit adres binnen. Leeg = het beheerdersadres. Er wordt niets bewaard.</p></td></tr>';
    echo '<tr><th>Programma\'s</th><td><input name="programmas" class="regular-text" value="'
        . esc_attr(implode(',', setprofielen_programmas())) . '"><p class="description">Welke programma\'s meldingen mogen '
        . 'sturen (veld <code>programma</code>), met komma\'s ertussen.</p></td></tr>';
    echo '</table>';
    submit_button('Opslaan');
    echo '</form><h2>Adressen van de API</h2><ul>';
    foreach (['alle', 'toepassingen', 'sets', 'profielen?usb=10c4:ea70&platform=windows', 'melding (POST)', 'probleem (POST)'] as $pad) {
        $url = $api . preg_replace('/ \(POST\)$/', '', $pad);
        printf('<li><code>%s</code>%s</li>', esc_html($api . $pad),
            str_ends_with($pad, '(POST)') ? '' : ' · <a href="' . esc_url($url) . '" target="_blank">openen</a>');
    }
    echo '</ul><p>Database: <strong>' . (setprofielen_eigen_db() ? 'eigen database (' . esc_html(SETPROFIELEN_DB_NAAM) . ')'
        : 'de database van WordPress') . '</strong>, tabellen <code>' . esc_html(setprofielen_tabel('…')) . '</code>.</p>';
}
