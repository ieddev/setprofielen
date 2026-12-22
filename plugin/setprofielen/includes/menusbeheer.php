<?php
/**
 * wp-admin → Setprofielen → Menu's: per set en toepassing de menu's die RigReady laat zien en controleert (zie menus.php).
 */

if (!defined('ABSPATH')) {
    exit;
}

function setprofielen_tab_menus(): void
{
    $set_id = (int) ($_GET['set'] ?? 0);
    $toepassing = setprofielen_toepassing($_GET['toepassing'] ?? 'ft8');
    if ($set_id && $toepassing) {
        setprofielen_form_menus($set_id, $toepassing);
        return;
    }
    $menus = setprofielen_menus_alle();
    echo '<p>Wat RigReady per set en per toepassing laat zien en controleert. Klik op een vakje om het te bekijken of te '
        . 'wijzigen. RigReady haalt een wijziging op bij de volgende keer zoeken; er is geen nieuwe versie voor nodig.</p>'
        . '<p class="description"><strong>Nagekeken</strong>: iemand vergeleek de waarde die de computer leest met het scherm van een echte '
        . 'set. De rest komt uit de handleiding, en dat staat er in RigReady ook bij. Bij FT8 horen de menu\'s voor geluid '
        . 'via DATA-USB; bij SSTV en Packet alleen wat er voor FM bij komt. De controles van AX25Chat staan bij '
        . '<a href="' . esc_url(setprofielen_url(['tab' => 'sets'])) . '">Sets</a>.</p>';
    echo '<table class="widefat striped"><thead><tr><th>Set</th>';
    $kolommen = ['ft8', 'sstv', 'packet'];
    foreach ($kolommen as $t) {
        echo '<th>' . esc_html(SETPROFIELEN_TOEPASSINGEN[$t]) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach (setprofielen_setnamen() as $id => $naam) {
        echo '<tr><td>' . esc_html($naam) . '</td>';
        foreach ($kolommen as $t) {
            $checks = $menus[$id][$t]['checks'] ?? [];
            $lezen = array_filter($checks, fn($c) => isset($c['command']));
            $echt = count(array_filter($lezen, fn($c) => !empty($c['verified'])));
            $tekst = !$checks ? 'toevoegen' : count($checks) . (count($checks) === 1 ? ' menu' : ' menu\'s')
                . ($lezen ? ", $echt nagekeken" : ', zelf kijken');
            printf('<td><a href="%s"%s>%s</a></td>', esc_url(setprofielen_url(['tab' => 'menus', 'set' => $id, 'toepassing' => $t])),
                $checks ? '' : ' style="color:#787c82"', esc_html($tekst));
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
}

/** Waarden als regels '1=USB'. */
function setprofielen_waarden_tekst($waarden): string
{
    $uit = [];
    foreach ((array) $waarden as $k => $v) {
        $uit[] = "$k=$v";
    }
    return implode("\n", $uit);
}

function setprofielen_goed_tekst(array $c): string
{
    return isset($c['range']) ? implode('-', $c['range']) : (isset($c['good']) ? implode(',', $c['good']) : ($c['wanted'] ?? ''));
}

/** De ingevulde velden van één menu naar de vorm van menus.php. Leeg blok: null (overslaan). */
function setprofielen_menu_uit_formulier(array $in): ?array
{
    $teksten = array_map(fn($x) => trim((string) $x), array_filter($in, 'is_scalar'));
    if (!empty($in['weg']) || trim(implode('', array_diff_key($teksten, ['verified' => 1]))) === ''
        && trim(implode('', array_map('strval', (array) ($in['why'] ?? [])))) === '') {
        return null;
    }
    $c = ['command' => $teksten['command'] ?? '', 'name' => $teksten['name'] ?? '', 'path' => $teksten['path'] ?? '',
        'firmware' => $teksten['firmware'] ?? '', 'verified' => !empty($in['verified']), 'why' => $in['why'] ?? [],
        'from_hz' => (int) round((float) str_replace(',', '.', $teksten['from_mhz'] ?? '') * 1000000)];
    $goed = $teksten['good'] ?? '';
    if ($c['command'] === '') {
        return $c + ['wanted' => $goed];
    }
    foreach (preg_split('/\R/', $teksten['values'] ?? '', -1, PREG_SPLIT_NO_EMPTY) as $regel) {
        [$k, $v] = array_pad(array_map('trim', explode('=', $regel, 2)), 2, '');
        $c['values'][$k] = $v;
    }
    $goed = str_replace([' ', '%'], '', $goed);
    if (preg_match('/^(\d+)-(\d+)$/', $goed, $m)) {
        $c['range'] = [(int) $m[1], (int) $m[2]];
    } elseif (preg_match('/^\d+(,\d+)*$/', $goed)) {
        $c['good'] = array_map('intval', explode(',', $goed));
    } elseif ($goed !== '') {
        $c['name'] = $c['name'] ?: '?';
        $c['good_fout'] = $goed;
    }
    return $c;
}

/** Het formulier verwerken; roept setprofielen_terug aan (en stopt dus). */
function setprofielen_menus_opslaan(): void
{
    $in = wp_unslash($_POST);
    $set_id = (int) ($in['set'] ?? 0);
    $toepassing = setprofielen_toepassing($in['toepassing'] ?? '');
    $namen = setprofielen_setnamen();
    if (!isset($namen[$set_id]) || !$toepassing) {
        setprofielen_terug(['tab' => 'menus'], 'Niet opgeslagen: deze set of toepassing bestaat niet.');
    }
    $checks = array_values(array_filter(array_map('setprofielen_menu_uit_formulier',
        array_filter(is_array($in['m'] ?? null) ? $in['m'] : [], 'is_array'))));
    $fouten = array_map(fn($c) => "{$c['name']}: goed is een getal (1), een keuze (1,2) of een bereik (20-80)",
        array_filter($checks, fn($c) => isset($c['good_fout'])));
    [$gegevens, $meer] = setprofielen_menus_schoon(['checks' => $checks, 'note' => $in['note'] ?? []]);
    $fouten = array_merge(array_values($fouten), $meer);
    $terug = ['tab' => 'menus', 'set' => $set_id, 'toepassing' => $toepassing];
    if ($fouten) {
        // Wat er ingevuld was een uur bewaren, zodat er niets overgetypt hoeft te worden.
        set_transient('setprofielen_menus_' . get_current_user_id(), ['waar' => "$set_id/$toepassing", 'checks' => $checks,
            'note' => $in['note'] ?? []], HOUR_IN_SECONDS);
        setprofielen_terug($terug + ['concept' => 1], 'Nog niet opgeslagen: ' . implode(' · ', array_slice($fouten, 0, 5)));
    }
    if (!setprofielen_menus_bewaar($set_id, $toepassing, $gegevens)) {
        setprofielen_terug($terug, 'Niet opgeslagen: de database gaf een fout.');
    }
    delete_transient('setprofielen_menus_' . get_current_user_id());
    setprofielen_versie_omhoog();
    setprofielen_terug(['tab' => 'menus'], "Menu's van {$namen[$set_id]} voor " . SETPROFIELEN_TOEPASSINGEN[$toepassing] . ' opgeslagen.');
}

function setprofielen_form_menus(int $set_id, string $toepassing): void
{
    $namen = setprofielen_setnamen();
    if (!isset($namen[$set_id])) {
        echo '<p>Deze set bestaat niet meer.</p>';
        return;
    }
    $gegevens = setprofielen_menus_alle()[$set_id][$toepassing] ?? ['checks' => []];
    $concept = get_transient('setprofielen_menus_' . get_current_user_id());
    if (!empty($_GET['concept']) && is_array($concept) && $concept['waar'] === "$set_id/$toepassing") {
        $gegevens = $concept;
    }
    echo '<h2>' . esc_html($namen[$set_id] . ', ' . SETPROFIELEN_TOEPASSINGEN[$toepassing]) . '</h2>';
    echo '<p class="description">Laat <strong>Opdracht</strong> leeg als de computer het menu niet kan uitlezen; vul dan bij '
        . '<strong>Goed</strong> in wat er op de set moet staan. RigReady leest alleen en verandert niets in de set. In de uitleg wordt '
        . '<code>{program}</code> de naam van het programma, zoals WSJT-X.</p>';
    echo '<style>.sp-menu{background:#fff;border:1px solid #c3c4c7;padding:8px 14px 12px;margin:0 0 14px;max-width:1100px}'
        . '.sp-menu summary{cursor:pointer;font-weight:600;padding:4px 0}.sp-rij{display:flex;flex-wrap:wrap;gap:10px 14px;margin:8px 0}'
        . '.sp-rij label{display:block;flex:1 1 150px}.sp-rij input[type=text],.sp-rij textarea{width:100%;display:block}</style>';
    echo '<form method="post" action="' . esc_url(setprofielen_url(['tab' => 'menus'])) . '">';
    wp_nonce_field('setprofielen_menus_opslaan');
    printf('<input type="hidden" name="sp_actie" value="menus_opslaan"><input type="hidden" name="set" value="%d">'
        . '<input type="hidden" name="toepassing" value="%s">', $set_id, esc_attr($toepassing));
    $checks = array_merge($gegevens['checks'], [[], [], []]);          // drie lege om toe te voegen
    foreach ($checks as $i => $c) {
        $veld = fn(string $naam, string $label, string $waarde, string $tip = '') => '<label>' . $label
            . sprintf('<input type="text" name="m[%d][%s]" value="%s" placeholder="%s"></label>', $i, $naam, esc_attr($waarde), esc_attr($tip));
        $titel = $c ? ($c['name'] ?? '') . (isset($c['command']) && $c['command'] !== '' ? (empty($c['verified']) ? ' (uit de handleiding)' : ' (nagekeken)') : ' (zelf kijken)') : 'Menu toevoegen';
        echo '<details class="sp-menu"' . (!empty($_GET['concept']) && $c ? ' open' : '') . '><summary>' . esc_html($titel) . '</summary><div class="sp-rij">'
            . $veld('name', 'Naam, zoals op de set', $c['name'] ?? '', '070 DATA IN SELECT')
            . $veld('command', 'Opdracht', $c['command'] ?? '', 'EX070 of 1A050116')
            . $veld('good', 'Goed', (string) ($c['good_fout'] ?? setprofielen_goed_tekst($c)), '1 of 1,2 of 20-80')
            . '</div><div class="sp-rij">'
            . $veld('path', 'Waar te vinden (mag leeg)', $c['path'] ?? '', 'MENU > SET > Connectors')
            . $veld('from_mhz', 'Alleen vanaf MHz (mag leeg)', !empty($c['from_hz']) ? (string) ($c['from_hz'] / 1000000) : '', '28')
            . $veld('firmware', 'Vanaf firmware (mag leeg)', $c['firmware'] ?? '', '1.40')
            . '</div><div class="sp-rij"><label>Waarden, één per regel<textarea rows="4" name="m[' . $i . '][values]" placeholder="0=MIC&#10;1=REAR">'
            . esc_textarea(setprofielen_waarden_tekst($c['values'] ?? [])) . '</textarea></label>';
        foreach (SETPROFIELEN_TALEN as $taal => $naam) {
            printf('<label style="flex-basis:220px">Uitleg %s<textarea rows="4" name="m[%d][why][%s]">%s</textarea></label>', esc_html($naam), $i,
                $taal, esc_textarea((string) ($c['why'][$taal] ?? '')));
        }
        printf('</div><label><input type="checkbox" name="m[%d][verified]" value="1"%s> Nagekeken op een echte set</label>', $i,
            checked(!empty($c['verified']), true, false));
        if ($c) {
            printf(' &nbsp; <label><input type="checkbox" name="m[%d][weg]" value="1"> Dit menu weghalen</label>', $i);
        }
        echo '</details>';
    }
    echo '<div class="sp-menu"><strong>Opmerking bij deze set (mag leeg)</strong><div class="sp-rij">';
    foreach (SETPROFIELEN_TALEN as $taal => $naam) {
        printf('<label style="flex-basis:220px">%s<textarea rows="3" name="note[%s]">%s</textarea></label>', esc_html($naam), $taal,
            esc_textarea((string) ($gegevens['note'][$taal] ?? '')));
    }
    echo '</div></div>';
    submit_button('Opslaan');
    echo '<a href="' . esc_url(setprofielen_url(['tab' => 'menus'])) . '">Terug</a></form>';
}
