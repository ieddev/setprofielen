<?php
/**
 * De deelnemerslijst: zendamateurs die bij het delen zelf hun roepnaam invulden, en die er openbaar mee op de website willen.
 *
 *   [setprofielen_deelnemers]            de goedgekeurde roepnamen met hun sets
 *   [setprofielen_deelnemers taal="en"]  in het Engels, of in het Duits met taal="de"
 *
 * Niets komt vanzelf op de website: iedereen kan andermans roepnaam intypen, dus de beheerder keurt elke regel goed op
 * Setprofielen → Deelnemers. Daar kun je ook zelf iemand toevoegen of weghalen.
 * De tabel staat los van de meldingen en er staat geen installatienummer in: de meldingen zelf blijven zonder roepnaam.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SETPROFIELEN_DEELNEMER_STATUS = ['nieuw', 'goedgekeurd', 'afgekeurd'];
const SETPROFIELEN_DEELNEMERS_LEEG = [
    'nl' => 'Er staat nog niemand op de lijst.',
    'en' => 'There is nobody on the list yet.',
    'de' => 'Es steht noch niemand auf der Liste.',
];

/**
 * 'pd3pam/p' -> 'PD3PAM'; geen roepnaam -> ''. Zelfde regel als in RigReady (rr_report.py): 3 tot 10 letters en cijfers, met
 * minstens één letter en één cijfer. /P, /M, /MM, /AM, /A en /QRP vallen weg.
 */
function setprofielen_roepnaam($x): string
{
    $x = is_scalar($x) ? strtoupper(preg_replace('/\s+/', '', (string) $x) ?? '') : '';
    $x = preg_replace('~/(P|M|MM|AM|A|QRP)$~', '', $x) ?? '';
    return preg_match('/^(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{3,10}$/D', $x) ? $x : '';
}

/**
 * Zet een roepnaam met set op de lijst; staat hij er al, dan blijft dat zo, ook als hij afgekeurd is. Geeft de status terug.
 * Zelf toegevoegd door de beheerder ($status 'goedgekeurd') keurt een bestaande regel wel goed.
 */
function setprofielen_deelnemer_erbij(string $roepnaam, int $set_id, string $status = 'nieuw'): string
{
    $db = setprofielen_db();
    $td = setprofielen_tabel('deelnemers');
    $db->query($db->prepare("INSERT IGNORE INTO $td (roepnaam, set_id, status, datum) VALUES (%s, %d, %s, %s)",
        $roepnaam, $set_id, $status, setprofielen_nu()));
    $nieuw = (int) $db->rows_affected > 0;
    if ($status === 'goedgekeurd') {
        $db->update($td, ['status' => $status], ['roepnaam' => $roepnaam, 'set_id' => $set_id]);
        setprofielen_cache_legen();
        return $status;
    }
    if ($nieuw) {
        $set = setprofielen_setnamen()[$set_id] ?? '?';
        setprofielen_mail("Deelnemerslijst: $roepnaam", implode("\n", [
            "$roepnaam deelde een profiel en wil op de deelnemerslijst, met de $set.",
            '',
            'Hij komt pas op de website als je hem goedkeurt: Setprofielen → Deelnemers.',
            'Vertrouw je het niet, keur hem dan af. Het gedeelde profiel telt gewoon mee.',
        ]));
    }
    return (string) $db->get_var($db->prepare("SELECT status FROM $td WHERE roepnaam = %s AND set_id = %d", $roepnaam, $set_id));
}

// ------------------------------------------------------------------ website

add_action('init', function () {
    add_shortcode('setprofielen_deelnemers', 'setprofielen_deelnemers_shortcode');
});

/** De goedgekeurde deelnemers: ['PD3PAM' => ['Icom IC-7300', 'Icom IC-9700'], ...]. Een set zonder merk is nog niet nagekeken. */
function setprofielen_deelnemers(): array
{
    $uit = [];
    foreach (setprofielen_db()->get_results('SELECT d.roepnaam, s.merk, s.model FROM ' . setprofielen_tabel('deelnemers') . ' d LEFT JOIN '
        . setprofielen_tabel('sets') . " s ON s.id = d.set_id WHERE d.status = 'goedgekeurd' ORDER BY d.roepnaam, s.merk, s.model",
        ARRAY_A) ?: [] as $r) {
        $uit[$r['roepnaam']] ??= [];
        if ((string) $r['merk'] !== '') {
            $uit[$r['roepnaam']][] = trim($r['merk'] . ' ' . $r['model']);
        }
    }
    return $uit;
}

function setprofielen_deelnemers_shortcode($atts): string
{
    $taal = strtolower(trim((string) shortcode_atts(['taal' => 'nl'], $atts, 'setprofielen_deelnemers')['taal']));
    $taal = isset(SETPROFIELEN_DEELNEMERS_LEEG[$taal]) ? $taal : 'nl';
    $lijst = setprofielen_deelnemers();
    if (!$lijst) {
        return '<p>' . esc_html(SETPROFIELEN_DEELNEMERS_LEEG[$taal]) . '</p>';
    }
    $uit = '<style>
.setprofielen-deelnemers{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px}
.setprofielen-deelnemers li{margin:0;padding:12px 14px;border:1px solid #dde3ea;border-radius:10px;background:#f4f6f8}
.setprofielen-deelnemers b{display:block;font-size:19px;color:#1d4f91}
.setprofielen-deelnemers span{display:block;font-size:14px;color:#4a5560}
</style><ul class="setprofielen-deelnemers">';
    foreach ($lijst as $roepnaam => $sets) {
        $uit .= '<li><b>' . esc_html((string) $roepnaam) . '</b>'
            . implode('', array_map(fn($s) => '<span>' . esc_html($s) . '</span>', $sets)) . '</li>';
    }
    return $uit . '</ul>';
}

// ------------------------------------------------------------------ wp-admin

/** Hoeveel er op goedkeuring wachten. */
function setprofielen_deelnemers_nieuw(): int
{
    return (int) setprofielen_db()->get_var('SELECT COUNT(*) FROM ' . setprofielen_tabel('deelnemers') . " WHERE status = 'nieuw'");
}

/** De knoppen op het tabblad; de rechten en de nonce zijn al nagekeken in setprofielen_beheer_acties. */
function setprofielen_deelnemers_actie(string $actie, int $id): void
{
    $db = setprofielen_db();
    $td = setprofielen_tabel('deelnemers');
    $terug = ['tab' => 'deelnemers'];
    if ($actie === 'deelnemer_erbij') {
        $roepnaam = setprofielen_roepnaam(wp_unslash($_POST['roepnaam'] ?? ''));
        $set_id = (int) ($_POST['set_id'] ?? 0);
        if ($roepnaam === '') {
            setprofielen_terug($terug, 'Niet toegevoegd: dat lijkt geen roepnaam.');
        }
        if (!isset(setprofielen_setnamen()[$set_id])) {
            setprofielen_terug($terug, 'Niet toegevoegd: kies een set.');
        }
        setprofielen_deelnemer_erbij($roepnaam, $set_id, 'goedgekeurd');
        setprofielen_terug($terug, "$roepnaam staat op de lijst.");
    }
    $roepnaam = (string) $db->get_var($db->prepare("SELECT roepnaam FROM $td WHERE id = %d", $id));
    if ($actie === 'deelnemer_weg') {
        $db->delete($td, ['id' => $id]);
        $wat = 'verwijderd';
    } else {
        $wat = sanitize_key($_GET['status'] ?? '');
        if (!in_array($wat, SETPROFIELEN_DEELNEMER_STATUS, true)) {
            setprofielen_terug($terug, 'Onbekende status.');
        }
        $db->update($td, ['status' => $wat], ['id' => $id]);
    }
    setprofielen_cache_legen();
    setprofielen_terug($terug, "$roepnaam: $wat.");
}

function setprofielen_tab_deelnemers(): void
{
    $namen = setprofielen_setnamen();
    $rijen = setprofielen_db()->get_results('SELECT * FROM ' . setprofielen_tabel('deelnemers')
        . " ORDER BY FIELD(status, 'nieuw', 'goedgekeurd', 'afgekeurd'), roepnaam, id", ARRAY_A) ?: [];
    echo '<p class="description">Wie bij het delen in RigReady een roepnaam invult, wil openbaar op de website. Alleen '
        . '<strong>goedgekeurd</strong> komt daar te staan, met de shortcode <code>[setprofielen_deelnemers]</code>. Iedereen kan andermans '
        . 'roepnaam intypen: kijk hem na (bijvoorbeeld op qrz.com) voordat je hem goedkeurt. Wil iemand eraf, klik dan op Verwijderen.</p>';
    echo '<form method="post" action="' . esc_url(setprofielen_url(['tab' => 'deelnemers'])) . '" style="margin:1em 0">';
    wp_nonce_field('setprofielen_deelnemer_erbij');
    echo '<input type="hidden" name="sp_actie" value="deelnemer_erbij"><label>Zelf toevoegen: <input name="roepnaam" size="12" maxlength="14" '
        . 'placeholder="Roepnaam" required></label> <label>met set ' . setprofielen_select('set_id', ['' => 'Kies een set'] + $namen, '')
        . '</label> <button class="button">Toevoegen</button> <span class="description">Alleen als diegene dat goedvindt; dit staat meteen op de website.</span></form>';
    echo '<table class="widefat striped"><thead><tr><th>Roepnaam</th><th>Set</th><th>Status</th><th>Datum (UTC)</th><th></th></tr></thead><tbody>';
    if (!$rijen) {
        echo '<tr><td colspan="5">Nog geen deelnemers.</td></tr>';
    }
    foreach ($rijen as $r) {
        $knoppen = [];
        foreach (['goedgekeurd' => 'Goedkeuren', 'afgekeurd' => 'Afkeuren'] as $status => $label) {
            if ($r['status'] !== $status) {
                $knoppen[] = sprintf('<a href="%s">%s</a>', esc_url(setprofielen_actie_url('deelnemer_status',
                    ['tab' => 'deelnemers', 'id' => $r['id'], 'status' => $status])), $label);
            }
        }
        $knoppen[] = sprintf('<a href="%s" onclick="return confirm(\'%s verwijderen?\')" style="color:#b32d2e">Verwijderen</a>',
            esc_url(setprofielen_actie_url('deelnemer_weg', ['tab' => 'deelnemers', 'id' => $r['id']])), esc_attr($r['roepnaam']));
        printf('<tr%s><td><strong>%s</strong> <a href="%s" target="_blank" rel="noopener noreferrer">qrz.com</a></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
            $r['status'] === 'nieuw' ? ' style="background:#fcf9e8"' : '', esc_html($r['roepnaam']),
            esc_url('https://www.qrz.com/db/' . rawurlencode($r['roepnaam'])), esc_html($namen[(int) $r['set_id']] ?? '?'),
            esc_html($r['status']), esc_html($r['datum']), implode(' · ', $knoppen));
    }
    echo '</tbody></table>';
}
