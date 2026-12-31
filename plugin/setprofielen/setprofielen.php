<?php
/**
 * Plugin Name:       Setprofielen
 * Plugin URI:        https://github.com/ieddev/setprofielen
 * Description:       Gedeelde database met setprofielen voor "Zoek mijn set" in AX25Chat, RigReady, Noodnet en WeSC: werkende combinaties van Hamlib-model, snelheid, PTT en handshake per transceiver. Met API en beheerpagina.
 * Version:           0.26.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Gert de Haan (PD3PAM) en Claude.AI
 * License:           EUPL-1.2
 * License URI:       https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * Text Domain:       setprofielen
 * Update URI:        https://github.com/ieddev/setprofielen
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SETPROFIELEN_VERSIE', '0.26.0');
define('SETPROFIELEN_DB_VERSIE', 18);
define('SETPROFIELEN_MAP', __DIR__);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/regels.php';
require_once __DIR__ . '/includes/menus.php';
require_once __DIR__ . '/includes/startvulling.php';
require_once __DIR__ . '/includes/gebruik.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/probleem.php';
require_once __DIR__ . '/includes/beheer.php';
require_once __DIR__ . '/includes/menusbeheer.php';
require_once __DIR__ . '/includes/lijst.php';
require_once __DIR__ . '/includes/instellingen.php';
require_once __DIR__ . '/includes/deelnemers.php';
require_once __DIR__ . '/includes/bijwerken.php';

register_activation_hook(__FILE__, 'setprofielen_installeer');
add_action('plugins_loaded', 'setprofielen_bijwerken_db');
add_action('rest_api_init', 'setprofielen_rest_routes');
if (is_admin()) {
    add_action('admin_menu', 'setprofielen_menu');
    add_action('admin_init', 'setprofielen_beheer_acties');
}
