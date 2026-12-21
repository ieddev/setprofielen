<?php
/**
 * POST /probleem: knop "Probleem melden" in AX25Chat (Status → Probleem melden).
 *
 * De gebruiker schrijft wat er misging; het programma stuurt dat met de laatste logregels als platte tekst. De server
 * mailt het meteen door naar het adres op Setprofielen → Instellingen (standaard het beheerdersadres van WordPress),
 * met de logboeken als bijlage, en bewaart niets. Zo hoeft de gebruiker geen mailprogramma te hebben.
 *
 * JSON:
 * {
 *   "installatie": "willekeurig nummer van deze installatie (8-64 tekens)",
 *   "programma": "AX25Chat", "versie": "win-v0.76", "platform": "windows",
 *   "roepnaam": "PD3PAM",                       (mag leeg)
 *   "contact": "iemand@voorbeeld.nl",           (mag leeg; wordt Reply-To van de mail)
 *   "omschrijving": "wat er misging",           (5-4000 tekens)
 *   "bijlage": "samenvatting + logboeken"       (platte tekst, hoogstens 300 kB)
 * }
 *
 * Limieten: de daglimiet per IP-adres van de meldingen (als hash, zie api.php) en hoogstens
 * SETPROFIELEN_PROBLEEM_PER_DAG probleemmeldingen per dag in totaal, tegen misbruik van de mail.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SETPROFIELEN_PROBLEEM_PER_DAG = 40;
const SETPROFIELEN_PROBLEEM_MAX_BIJLAGE = 300000;

/** Naar wie de probleemmeldingen gaan: het adres op Instellingen, anders het beheerdersadres. */
function setprofielen_probleem_aan(): string
{
    $aan = (string) get_option('setprofielen_probleem_aan', '');
    return is_email($aan) ? $aan : (string) get_option('admin_email');
}

/** Platte tekst netjes maken: geen stuurtekens behalve tab en regeleinde, geldige UTF-8. */
function setprofielen_platte_tekst($x, int $max): string
{
    $x = is_string($x) ? $x : '';
    $x = mb_convert_encoding($x, 'UTF-8', 'UTF-8');
    $x = preg_replace('/[^\P{C}\t\n]/u', '', str_replace("\r\n", "\n", $x)) ?? '';
    return mb_substr($x, 0, $max);
}

function setprofielen_api_probleem(WP_REST_Request $req): WP_REST_Response
{
    $in = $req->get_json_params();
    if (!is_array($in)) {
        return setprofielen_fout('Stuur JSON.');
    }
    $inst = (string) ($in['installatie'] ?? '');
    if (!preg_match('/^[A-Za-z0-9\-]{8,64}$/', $inst)) {
        return setprofielen_fout('installatie ontbreekt of is ongeldig.');
    }
    $programma = (string) ($in['programma'] ?? '');
    if (!in_array($programma, setprofielen_programmas(), true)) {
        return setprofielen_fout('programma moet ' . implode(' of ', setprofielen_programmas()) . ' zijn.');
    }
    $omschrijving = trim(setprofielen_platte_tekst($in['omschrijving'] ?? '', 4001));
    if (mb_strlen($omschrijving) < 5 || mb_strlen($omschrijving) > 4000) {
        return setprofielen_fout('Schrijf kort wat er misging (5 tot 4000 tekens).');
    }
    $contact = trim((string) ($in['contact'] ?? ''));
    if ($contact !== '' && !is_email($contact)) {
        return setprofielen_fout('Dat e-mailadres klopt niet.');
    }
    $bijlage = is_string($in['bijlage'] ?? null) ? $in['bijlage'] : '';
    if (strlen($bijlage) > SETPROFIELEN_PROBLEEM_MAX_BIJLAGE) {
        return setprofielen_fout('De logboeken zijn te groot (meer dan 300 kB).', 413);
    }
    $bijlage = setprofielen_platte_tekst($bijlage, SETPROFIELEN_PROBLEEM_MAX_BIJLAGE);
    $roepnaam = strtoupper((string) ($in['roepnaam'] ?? ''));
    $roepnaam = preg_match('/^[A-Z0-9\/]{3,10}(-\d{1,2})?$/', $roepnaam) ? $roepnaam : '';
    $versie = setprofielen_schoon_tekst($in['versie'] ?? '', 30);
    $platform = strtolower((string) ($in['platform'] ?? ''));
    $platform = in_array($platform, ['pi', 'linux', 'windows'], true) ? $platform : '';

    if (!setprofielen_limiet_ok()) {
        return setprofielen_fout('Te veel meldingen vandaag vanaf dit adres. Probeer het morgen opnieuw, of mail zelf.', 429);
    }
    $teller = 'setprofielen_probleem_' . gmdate('Ymd');
    $aantal = (int) get_transient($teller);
    if ($aantal >= SETPROFIELEN_PROBLEEM_PER_DAG) {
        return setprofielen_fout('De server neemt vandaag geen meldingen meer aan. Mail zelf, of probeer het morgen.', 429);
    }
    set_transient($teller, $aantal + 1, DAY_IN_SECONDS);

    $wie = $roepnaam ?: 'onbekend';
    // Kort onderwerp: alleen wie en welke versie; de beschrijving staat in de mail zelf
    $onderwerp = "[$programma] Probleem van $wie" . ($versie ? " ($versie)" : '');
    $tekst = implode("\n", [
        "Probleemmelding uit $programma (knop Probleem melden).",
        '',
        "Roepnaam: $wie",
        'Versie: ' . ($versie ?: '-') . ' · ' . ($platform ?: '-'),
        'Antwoorden naar: ' . ($contact ?: '(geen adres opgegeven)'),
        "Installatie: $inst",
        '',
        'Wat ging er mis:',
        $omschrijving,
        '',
        $bijlage !== '' ? 'De logboeken staan in de bijlage.' : 'Er zijn geen logboeken meegestuurd.',
    ]);
    $koppen = ['Content-Type: text/plain; charset=UTF-8'];
    if ($contact !== '') {
        $koppen[] = 'Reply-To: ' . $contact;
    }
    $bijlagen = [];
    $map = '';
    if ($bijlage !== '') {
        $map = trailingslashit(get_temp_dir()) . 'setprofielen-' . wp_generate_password(12, false);
        if (wp_mkdir_p($map)) {
            $pad = $map . '/' . strtolower($programma) . '-probleem-' . ($roepnaam ? sanitize_file_name($roepnaam) . '-' : '')
                . gmdate('Ymd-His') . '.txt';
            if (file_put_contents($pad, $bijlage) !== false) {
                $bijlagen[] = $pad;
            }
        }
        if (!$bijlagen) {                            // geen tijdelijke map: dan de logboeken in de mail zelf
            $tekst .= "\n\n" . $bijlage;
        }
    }
    $gelukt = wp_mail(setprofielen_probleem_aan(), $onderwerp, $tekst, $koppen, $bijlagen);
    foreach ($bijlagen as $pad) {
        @unlink($pad);
    }
    if ($map !== '') {
        @rmdir($map);
    }
    if (!$gelukt) {
        return setprofielen_fout('De server kon de mail niet versturen. Sla de melding op als bestand en mail zelf.', 502);
    }
    return new WP_REST_Response(['ok' => true, 'uitleg' => 'Dank je, je melding is verstuurd naar de maker.'
        . ($contact !== '' ? " Je krijgt antwoord op $contact." : '')]);
}
