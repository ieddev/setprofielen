<?php
/**
 * Gebruik tellen (anoniem) en de mail bij een nieuw profiel.
 *
 * Programma's sturen bij het ophalen van de lijst deze koppen mee (allemaal mogen ze ontbreken):
 *   X-Setprofielen-Programma: AX25Chat/win-v0.33      (programma/versie)
 *   X-Setprofielen-Platform:  windows                  (pi, linux, windows)
 *   X-Setprofielen-Installatie: <willekeurig nummer>   (dat het programma één keer maakt; geen roepnaam)
 *
 * Opgeslagen: per dag en programma hoe vaak er opgehaald werd; per installatie alleen een versleuteld nummer met
 * programma, versie, platform en de eerste en laatste dag. Geen IP-adres, geen roepnaam. Wie welke dag ophaalde
 * (voor het aantal stations per dag) wordt na 90 dagen gewist.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** [programma, versie] uit de kop X-Setprofielen-Programma (of de User-Agent van AX25Chat). */
function setprofielen_vrager(WP_REST_Request $req): array
{
    $kop = (string) ($req->get_header('x_setprofielen_programma') ?: $req->get_header('user_agent'));
    if (!preg_match('/^([A-Za-z0-9_\-]{2,20})(?:[\/ ]([\w.\-]{1,30}))?/', $kop, $m)) {
        return ['', ''];
    }
    $programma = '';
    foreach (setprofielen_programmas() as $p) {
        if (strcasecmp($p, $m[1]) === 0 || stripos($m[1], $p . '-') === 0) {
            $programma = $p;
        }
    }
    return [$programma ?: 'anders', $programma ? ($m[2] ?? '') : ''];
}

/** Eén keer ophalen tellen. $ongewijzigd: antwoord was 304 (lijst al bij). */
function setprofielen_tel(WP_REST_Request $req, bool $ongewijzigd): void
{
    $db = setprofielen_db();
    [$programma, $versie] = setprofielen_vrager($req);
    $dag = current_time('Y-m-d');
    $kolom = $ongewijzigd ? 'ongewijzigd' : 'opgehaald';
    $db->query($db->prepare('INSERT INTO ' . setprofielen_tabel('gebruik') . " (dag, programma, $kolom) VALUES (%s, %s, 1)
        ON DUPLICATE KEY UPDATE $kolom = $kolom + 1", $dag, $programma));
    $inst = (string) $req->get_header('x_setprofielen_installatie');
    if (!preg_match('/^[A-Za-z0-9\-]{8,64}$/', $inst)) {
        return;
    }
    $id = hash('sha256', $inst . '|' . wp_salt('auth'));
    $platform = strtolower((string) $req->get_header('x_setprofielen_platform'));
    $platform = in_array($platform, ['pi', 'linux', 'windows'], true) ? $platform : '';
    $db->query($db->prepare('INSERT INTO ' . setprofielen_tabel('installaties') . ' (id, programma, versie, platform, eerste, laatste)
        VALUES (%s, %s, %s, %s, %s, %s) ON DUPLICATE KEY UPDATE programma = VALUES(programma), versie = VALUES(versie),
        platform = VALUES(platform), laatste = VALUES(laatste)', $id, $programma, $versie, $platform, $dag, $dag));
    $db->query($db->prepare('INSERT IGNORE INTO ' . setprofielen_tabel('bezoek') . ' (dag, id) VALUES (%s, %s)', $dag, $id));
    if (wp_rand(1, 50) === 1) {
        $db->query($db->prepare('DELETE FROM ' . setprofielen_tabel('bezoek') . ' WHERE dag < %s',
            gmdate('Y-m-d', strtotime('-90 days'))));
    }
}

/**
 * Mail naar het beheerdersadres van WordPress (aan/uit op Instellingen). Hij gaat pas weg na het antwoord aan het programma: een
 * mailserver doet er soms vele seconden over, en dan dacht RigReady dat het delen mislukt was terwijl de melding wel binnen was.
 */
function setprofielen_mail(string $onderwerp, string $tekst): void
{
    if (!get_option('setprofielen_mail', 1)) {
        return;
    }
    $aan = (string) get_option('admin_email');
    if ($aan === '') {
        return;
    }
    setprofielen_mail_rij([$aan, '[Setprofielen] ' . $onderwerp, $tekst . "\n\nBekijken: " .
        admin_url('admin.php?page=setprofielen') . "\nDeze mail uitzetten: Setprofielen → Instellingen."]);
}

/** Zet een mail in de wachtrij van dit verzoek; zonder mail: geef de wachtrij en maak hem leeg. */
function setprofielen_mail_rij(?array $mail = null): array
{
    static $rij = [];
    if ($mail) {
        $rij[] = $mail;
        return $rij;
    }
    [$uit, $rij] = [$rij, []];
    return $uit;
}

/**
 * Aan het eind van het verzoek. Kan de server het antwoord al afronden (PHP-FPM, LiteSpeed), dan gaat de mail daarna meteen weg.
 * Anders doet WP-Cron het, in een eigen verzoek. Staat WP-Cron uit, dan toch nu: liever een traag antwoord dan geen mail.
 */
function setprofielen_mails_versturen(): void
{
    $rij = setprofielen_mail_rij();
    if (!$rij) {
        return;
    }
    $afgerond = PHP_SAPI === 'cli' || wp_doing_cron();
    foreach (['fastcgi_finish_request', 'litespeed_finish_request'] as $f) {
        if (!$afgerond && function_exists($f)) {
            $f();
            $afgerond = true;
        }
    }
    $cron = !$afgerond && !(defined('DISABLE_WP_CRON') && DISABLE_WP_CRON);
    foreach ($rij as $mail) {
        if (!$cron || wp_schedule_single_event(time(), 'setprofielen_mail_later', $mail) !== true) {
            wp_mail(...$mail);
        }
    }
    if ($cron) {
        spawn_cron();
    }
}
add_action('shutdown', 'setprofielen_mails_versturen');
add_action('setprofielen_mail_later', 'wp_mail', 10, 3);

/** Mail bij een nieuw profiel uit een melding. */
function setprofielen_mail_nieuw(int $pid): void
{
    $db = setprofielen_db();
    $p = $db->get_row($db->prepare('SELECT p.*, s.merk, s.model FROM ' . setprofielen_tabel('profielen') . ' p LEFT JOIN '
        . setprofielen_tabel('sets') . ' s ON s.id = p.set_id WHERE p.id = %d', $pid), ARRAY_A);
    if (!$p) {
        return;
    }
    $set = trim(($p['merk'] ?: '(nieuwe set)') . ' ' . $p['model']);
    $m = $db->get_row($db->prepare('SELECT programma, versie, hamlib, usb, yaesu_id, doel, firmware, menus FROM ' . setprofielen_tabel('meldingen')
        . ' WHERE profiel_id = %d ORDER BY id LIMIT 1', $pid), ARRAY_A) ?: [];
    $letop = setprofielen_geluid_letop($p);
    $standen = setprofielen_menus_beoordeel((string) ($m['menus'] ?? ''), setprofielen_menus_alle(), (int) $p['set_id'],
        $p['toepassing'], (string) $p['cat_mode']);
    setprofielen_mail("Nieuw profiel: $set" . ($letop ? ' (let op: geluidskaart)' : ''), implode("\n", [
        "Er is een nieuw profiel binnengekomen (nummer $pid, status nieuw).",
        '',
        ...($letop ? [ucfirst($letop) . ": {$p['geluid']}. Het wordt niet vanzelf bevestigd; goedkeuren of afkeuren doe je zelf.", ''] : []),
        "Set:        $set",
        'Voor:       ' . SETPROFIELEN_TOEPASSINGEN[$p['toepassing']] . (!empty($m['doel']) ? " met {$m['doel']}" : ''),
        "Platform:   {$p['platform']}",
        (int) $p['cat_model'] ? "Hamlib:     model {$p['cat_model']}, {$p['cat_baud']} baud" . ($p['cat_handshake'] ? ', zonder handshake' : '')
            : "Aansluiting: {$p['aansluiting']} (geen CAT), TXDELAY {$p['txdelay_ms']} ms",
        "PTT:        {$p['ptt_methode']}" . ($p['ptt_letter'] ? " poort {$p['ptt_letter']}" : ''),
        "Geluid:     {$p['geluid']}",
        'Mode/modem: ' . ($p['cat_mode'] ?: 'auto') . ' / ' . ($p['modem'] ?: 'auto'),
        'Van:        ' . trim(($m['programma'] ?? '') . ' ' . ($m['versie'] ?? '')) . ', Hamlib ' . ($m['hamlib'] ?? '?'),
        'USB:        ' . ($m['usb'] ?? '') . (!empty($m['yaesu_id']) ? " (ID{$m['yaesu_id']})" : ''),
        ...(!empty($m['firmware']) ? ["Firmware:   {$m['firmware']}"] : []),
        ...(!empty($m['menus']) ? ["Menu's:     {$m['menus']}"] : []),
        ...array_map(fn($b) => ($b['wijkt_af'] ? 'Wijkt af:   ' : 'Telt niet:  ') . setprofielen_menu_afwijking($b),
            array_values(array_filter($standen, fn($b) => $b['wijkt_af'] || $b['telt_niet']))),
        '',
        $letop ? 'Klopt de geluidskaart toch (of maakt het niet uit), keur het profiel dan zelf goed.'
        : 'Je hoeft niets te doen: na ' . (int) get_option('setprofielen_drempel', 2) . ' stations wordt het vanzelf bevestigd. '
        . 'Vertrouw je het niet, keur het dan af.',
    ]));
}

/** Tabblad Gebruik in wp-admin. */
function setprofielen_tab_gebruik(): void
{
    $db = setprofielen_db();
    $tg = setprofielen_tabel('gebruik');
    $ti = setprofielen_tabel('installaties');
    $tb = setprofielen_tabel('bezoek');
    $vanaf = gmdate('Y-m-d', strtotime('-30 days'));
    $totaal = (int) $db->get_var("SELECT COUNT(*) FROM $ti");
    $actief = (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM $ti WHERE laatste >= %s", $vanaf));
    $nieuw = (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM $ti WHERE eerste >= %s", $vanaf));
    echo '<p class="description">Anoniem geteld: geen IP-adres en geen roepnaam. Een installatie is een willekeurig nummer '
        . 'dat het programma één keer maakt.</p>';
    printf('<p><strong>%d</strong> installaties in totaal · <strong>%d</strong> actief in de laatste 30 dagen · '
        . '<strong>%d</strong> nieuw in de laatste 30 dagen</p>', $totaal, $actief, $nieuw);
    $per = $db->get_results("SELECT programma, platform, COUNT(*) AS n FROM $ti GROUP BY programma, platform ORDER BY n DESC", ARRAY_A) ?: [];
    if ($per) {
        echo '<h2>Per programma</h2><table class="widefat striped" style="max-width:520px"><thead><tr><th>Programma</th>'
            . '<th>Platform</th><th>Installaties</th></tr></thead><tbody>';
        foreach ($per as $r) {
            printf('<tr><td>%s</td><td>%s</td><td>%d</td></tr>', esc_html($r['programma'] ?: '?'), esc_html($r['platform'] ?: '?'),
                (int) $r['n']);
        }
        echo '</tbody></table>';
    }
    $dagen = $db->get_results($db->prepare("SELECT dag, SUM(opgehaald) AS op, SUM(ongewijzigd) AS ow FROM $tg
        WHERE dag >= %s GROUP BY dag ORDER BY dag DESC", $vanaf), ARRAY_A) ?: [];
    echo '<h2>Laatste 30 dagen</h2><table class="widefat striped" style="max-width:720px"><thead><tr><th>Dag</th>'
        . '<th>Lijst opgehaald</th><th>Al bij (niets nieuw)</th><th>Stations</th><th>Nieuwe stations</th></tr></thead><tbody>';
    if (!$dagen) {
        echo '<tr><td colspan="5">Nog niet opgehaald.</td></tr>';
    }
    foreach ($dagen as $d) {
        $stations = (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM $tb WHERE dag = %s", $d['dag']));
        $nieuwe = (int) $db->get_var($db->prepare("SELECT COUNT(*) FROM $ti WHERE eerste = %s", $d['dag']));
        printf('<tr><td>%s</td><td>%d</td><td>%d</td><td>%d</td><td>%d</td></tr>', esc_html($d['dag']), (int) $d['op'],
            (int) $d['ow'], $stations, $nieuwe);
    }
    echo '</tbody></table>';
}
