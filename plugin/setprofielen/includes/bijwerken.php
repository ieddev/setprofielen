<?php
/**
 * Zelf bijwerken via GitHub.
 *
 * WordPress zoekt updates standaard alleen op wordpress.org. Deze plugin staat daar niet, dus kijken we zelf naar de
 * nieuwste release op github.com/ieddev/setprofielen. Een nieuwere versie verschijnt dan in wp-admin bij Updates en
 * Plugins met de knop "Nu bijwerken", net als bij andere plugins. Automatische updates kunnen ook aan.
 *
 * Werking: de kop "Update URI: https://github.com/ieddev/setprofielen" in setprofielen.php laat WordPress (5.8+) bij
 * elke updatecontrole (2x per dag, of bij Dashboard → Updates → "Opnieuw controleren") het filter
 * update_plugins_github.com aanroepen. Daar geven we de nieuwste release terug met setprofielen.zip als pakket.
 * De zip bevat de map setprofielen/, dus de map blijft na het bijwerken dezelfde.
 */

if (!defined('ABSPATH')) {
    exit;
}

const SETPROFIELEN_GITHUB_REPO = 'ieddev/setprofielen';
const SETPROFIELEN_GITHUB_ZIP = 'setprofielen.zip';
const SETPROFIELEN_UPDATE_CACHE = 'setprofielen_github_release';

add_filter('update_plugins_github.com', 'setprofielen_update_info', 10, 4);
add_filter('plugins_api', 'setprofielen_plugin_details', 10, 3);
add_filter('upgrader_source_selection', 'setprofielen_mapnaam_houden', 10, 4);
add_action('upgrader_process_complete', 'setprofielen_update_cache_wissen', 10, 0);
add_action('load-update-core.php', 'setprofielen_update_cache_bij_controleren');

function setprofielen_basename(): string
{
    return plugin_basename(SETPROFIELEN_MAP . '/setprofielen.php');
}

/**
 * Nieuwste release van GitHub (6 uur bewaard; na een fout 1 uur niet opnieuw proberen).
 * Geeft ['versie', 'zip', 'url', 'tekst', 'datum'] of null.
 */
function setprofielen_github_release(): ?array
{
    $bewaard = get_site_transient(SETPROFIELEN_UPDATE_CACHE);
    if (is_array($bewaard)) {
        return empty($bewaard['versie']) ? null : $bewaard;
    }

    $antwoord = wp_remote_get(
        'https://api.github.com/repos/' . SETPROFIELEN_GITHUB_REPO . '/releases/latest',
        [
            'timeout' => 10,
            'headers' => [
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'Setprofielen-WordPress-plugin/' . SETPROFIELEN_VERSIE,
            ],
        ]
    );
    $release = null;
    if (!is_wp_error($antwoord) && wp_remote_retrieve_response_code($antwoord) === 200) {
        $json = json_decode(wp_remote_retrieve_body($antwoord), true);
        $versie = is_array($json) ? ltrim((string) ($json['tag_name'] ?? ''), 'vV') : '';
        $zip = '';
        foreach (($json['assets'] ?? []) as $bestand) {
            if (($bestand['name'] ?? '') === SETPROFIELEN_GITHUB_ZIP) {
                $zip = (string) $bestand['browser_download_url'];
            }
        }
        if ($versie !== '' && preg_match('/^\d+(\.\d+)*$/', $versie) && $zip !== '') {
            $release = [
                'versie' => $versie,
                'zip' => $zip,
                'url' => (string) ($json['html_url'] ?? 'https://github.com/' . SETPROFIELEN_GITHUB_REPO . '/releases'),
                'tekst' => (string) ($json['body'] ?? ''),
                'datum' => (string) ($json['published_at'] ?? ''),
            ];
        }
    }

    set_site_transient(
        SETPROFIELEN_UPDATE_CACHE,
        $release ?? ['versie' => null],
        $release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS
    );
    return $release;
}

/** Filter update_plugins_github.com: vertel WordPress welke versie er op GitHub staat. */
function setprofielen_update_info($update, $plugin_data, $plugin_file, $locales)
{
    if ($plugin_file !== setprofielen_basename()) {
        return $update;     // een andere plugin die ook via github.com bijwerkt
    }
    $release = setprofielen_github_release();
    if (!$release) {
        return $update;
    }
    return [
        'id' => 'https://github.com/' . SETPROFIELEN_GITHUB_REPO,
        'slug' => 'setprofielen',
        'version' => $release['versie'],
        'url' => 'https://github.com/' . SETPROFIELEN_GITHUB_REPO,
        'package' => $release['zip'],
        'requires_php' => '8.1',
    ];
}

/** Venster "Details bekijken" / "Versie x bekijken" in wp-admin. */
function setprofielen_plugin_details($resultaat, $actie, $args)
{
    if ($actie !== 'plugin_information' || ($args->slug ?? '') !== 'setprofielen') {
        return $resultaat;
    }
    $release = setprofielen_github_release();
    $versie = $release['versie'] ?? SETPROFIELEN_VERSIE;
    $wijzigingen = $release
        ? '<h4>' . esc_html($versie) . '</h4>' . wpautop(esc_html($release['tekst']))
            . '<p><a href="' . esc_url($release['url']) . '" target="_blank" rel="noopener">Release op GitHub</a></p>'
        : '<p><a href="https://github.com/' . SETPROFIELEN_GITHUB_REPO . '/releases" target="_blank" rel="noopener">Releases op GitHub</a></p>';

    return (object) [
        'name' => 'Setprofielen',
        'slug' => 'setprofielen',
        'version' => $versie,
        'author' => 'Gert de Haan (PD3PAM) en Claude.AI',
        'homepage' => 'https://github.com/' . SETPROFIELEN_GITHUB_REPO,
        'requires' => '6.4',
        'requires_php' => '8.1',
        'last_updated' => $release['datum'] ?? '',
        'download_link' => $release['zip'] ?? '',
        'sections' => [
            'description' => '<p>Gedeelde database met setprofielen voor "Zoek mijn set" in AX25Chat, Noodnet en WeSC.</p>',
            'changelog' => $wijzigingen,
        ],
    ];
}

/**
 * Zorg dat de map na het bijwerken "setprofielen" blijft heten, ook als een zip een andere mapnaam heeft
 * (bijvoorbeeld een zip die GitHub zelf van de broncode maakt: setprofielen-0.8.0/).
 */
function setprofielen_mapnaam_houden($bron, $externe_bron, $upgrader, $extra = [])
{
    global $wp_filesystem;
    if (is_wp_error($bron) || ($extra['plugin'] ?? '') !== setprofielen_basename()) {
        return $bron;
    }
    $bron = trailingslashit($bron);
    if (!file_exists($bron . 'setprofielen.php') && file_exists($bron . 'plugin/setprofielen/setprofielen.php')) {
        $bron = trailingslashit($bron . 'plugin/setprofielen');
    }
    $gewenst = trailingslashit(trailingslashit($externe_bron) . dirname(setprofielen_basename()));
    if ($bron === $gewenst) {
        return $bron;
    }
    if ($wp_filesystem && $wp_filesystem->move($bron, $gewenst, true)) {
        return $gewenst;
    }
    return new WP_Error('setprofielen_map', 'Kon de map van de nieuwe versie niet hernoemen naar setprofielen.');
}

function setprofielen_update_cache_wissen(): void
{
    delete_site_transient(SETPROFIELEN_UPDATE_CACHE);
}

/** Dashboard → Updates → "Opnieuw controleren" kijkt meteen opnieuw op GitHub. */
function setprofielen_update_cache_bij_controleren(): void
{
    if (!empty($_GET['force-check'])) {
        setprofielen_update_cache_wissen();
    }
}
