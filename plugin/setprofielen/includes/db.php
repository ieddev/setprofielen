<?php
/**
 * Database: tabellen, verbinding en installatie.
 *
 * Standaard staan de tabellen in de WordPress-database (met het voorvoegsel van WordPress, bijv. wp_setprofielen_sets).
 * Wil je ze in een eigen MySQL-database, zet dan in wp-config.php (boven "That's all, stop editing"):
 *
 *   define('SETPROFIELEN_DB_NAAM', 'naam_van_de_database');
 *   define('SETPROFIELEN_DB_GEBRUIKER', 'gebruiker');
 *   define('SETPROFIELEN_DB_WACHTWOORD', 'wachtwoord');
 *   define('SETPROFIELEN_DB_HOST', 'localhost');      // mag weg: dan dezelfde host als WordPress
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Gebruikt de plugin een eigen database (constanten in wp-config.php)? */
function setprofielen_eigen_db(): bool
{
    return defined('SETPROFIELEN_DB_NAAM') && SETPROFIELEN_DB_NAAM !== '';
}

/** De databaseverbinding: die van WordPress, of een eigen. */
function setprofielen_db(): wpdb
{
    global $wpdb;
    static $eigen = null;
    if (!setprofielen_eigen_db()) {
        return $wpdb;
    }
    if ($eigen === null) {
        $eigen = new wpdb(
            SETPROFIELEN_DB_GEBRUIKER,
            SETPROFIELEN_DB_WACHTWOORD,
            SETPROFIELEN_DB_NAAM,
            defined('SETPROFIELEN_DB_HOST') ? SETPROFIELEN_DB_HOST : DB_HOST
        );
        $eigen->set_prefix('');
    }
    return $eigen;
}

/** Volledige tabelnaam: setprofielen_tabel('sets') -> wp_setprofielen_sets (of setprofielen_sets in een eigen database). */
function setprofielen_tabel(string $naam): string
{
    $voor = setprofielen_eigen_db() ? '' : setprofielen_db()->prefix;
    return $voor . 'setprofielen_' . $naam;
}

/** Bij het activeren: tabellen maken en (als ze leeg zijn) vullen met de sets die AX25Chat al kent. */
function setprofielen_installeer(): void
{
    setprofielen_maak_tabellen();
    if (!(int) setprofielen_db()->get_var('SELECT COUNT(*) FROM ' . setprofielen_tabel('sets'))) {
        setprofielen_startvulling();
    } else {
        setprofielen_startvulling_aanvullen();       // nieuwe sets uit een nieuwere versie (bijv. sets zonder CAT)
    }
    setprofielen_civ_startvulling();
    setprofielen_menus_startvulling();
    add_option('setprofielen_drempel', 2);        // aantal verschillende installaties voor 'bevestigd'
    add_option('setprofielen_limiet', 20);        // meldingen per IP-adres per dag
    add_option('setprofielen_versie', 1);
    add_option('setprofielen_programmas', 'AX25Chat,RigReady,Noodnet,WeSC');
    add_option('setprofielen_mail', 1);              // mail naar het beheerdersadres bij een nieuw profiel
    update_option(setprofielen_db_versie_optie(), SETPROFIELEN_DB_VERSIE);
}

/** Per database een eigen versie: zet je later de constanten in wp-config.php, dan worden de tabellen daar vanzelf gemaakt. */
function setprofielen_db_versie_optie(): string
{
    return 'setprofielen_db_versie' . (setprofielen_eigen_db() ? '_' . substr(md5(SETPROFIELEN_DB_NAAM), 0, 8) : '');
}

/** Na het bijwerken van de plugin: tabellen bijwerken als het schema veranderd is. */
function setprofielen_bijwerken_db(): void
{
    if ((int) get_option(setprofielen_db_versie_optie(), 0) < SETPROFIELEN_DB_VERSIE) {
        setprofielen_installeer();
    }
}

function setprofielen_maak_tabellen(): void
{
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $db = setprofielen_db();
    $tekenset = $db->get_charset_collate();
    $s = setprofielen_tabel('sets');
    $u = setprofielen_tabel('usb');
    $p = setprofielen_tabel('profielen');
    $m = setprofielen_tabel('meldingen');
    $l = setprofielen_tabel('limiet');
    $g = setprofielen_tabel('gebruik');
    $i = setprofielen_tabel('installaties');
    $b = setprofielen_tabel('bezoek');
    $n = setprofielen_tabel('menus');
    $d = setprofielen_tabel('deelnemers');
    $sql = [
        "CREATE TABLE $s (
  id int unsigned NOT NULL AUTO_INCREMENT,
  merk varchar(40) NOT NULL DEFAULT '',
  model varchar(60) NOT NULL DEFAULT '',
  hamlib_model int unsigned NOT NULL DEFAULT 0,
  yaesu_id varchar(40) NOT NULL DEFAULT '',
  civ_adres varchar(2) NOT NULL DEFAULT '',
  alleen_hf tinyint(1) NOT NULL DEFAULT 0,
  geen_hf tinyint(1) NOT NULL DEFAULT 0,
  tips text NOT NULL,
  controles text NOT NULL,
  bijgewerkt datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY hamlib_model (hamlib_model)
) $tekenset;",
        "CREATE TABLE $u (
  id int unsigned NOT NULL AUTO_INCREMENT,
  set_id int unsigned NOT NULL DEFAULT 0,
  vid_pid char(9) NOT NULL DEFAULT '',
  naam varchar(60) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY vid_pid (vid_pid),
  KEY set_id (set_id)
) $tekenset;",
        "CREATE TABLE $p (
  id int unsigned NOT NULL AUTO_INCREMENT,
  set_id int unsigned NOT NULL DEFAULT 0,
  sleutel char(40) NOT NULL DEFAULT '',
  toepassing varchar(10) NOT NULL DEFAULT 'packet',
  platform varchar(10) NOT NULL DEFAULT 'alle',
  cat_model int unsigned NOT NULL DEFAULT 0,
  cat_baud int unsigned NOT NULL DEFAULT 0,
  cat_handshake varchar(8) NOT NULL DEFAULT '',
  ptt_methode varchar(4) NOT NULL DEFAULT 'CAT',
  ptt_letter varchar(1) NOT NULL DEFAULT '',
  cat_mode varchar(8) NOT NULL DEFAULT '',
  modem varchar(5) NOT NULL DEFAULT '',
  txdelay_ms smallint unsigned NOT NULL DEFAULT 0,
  geluid varchar(60) NOT NULL DEFAULT '',
  aansluiting varchar(12) NOT NULL DEFAULT '',
  hamlib_min varchar(12) NOT NULL DEFAULT '',
  status varchar(12) NOT NULL DEFAULT 'nieuw',
  werkt int unsigned NOT NULL DEFAULT 0,
  mislukt int unsigned NOT NULL DEFAULT 0,
  bron varchar(10) NOT NULL DEFAULT 'melding',
  notitie varchar(255) NOT NULL DEFAULT '',
  aangemaakt datetime NOT NULL,
  bijgewerkt datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY sleutel (sleutel),
  KEY set_id (set_id),
  KEY status (status)
) $tekenset;",
        "CREATE TABLE $m (
  id int unsigned NOT NULL AUTO_INCREMENT,
  profiel_id int unsigned NOT NULL DEFAULT 0,
  installatie char(64) NOT NULL DEFAULT '',
  programma varchar(20) NOT NULL DEFAULT '',
  versie varchar(30) NOT NULL DEFAULT '',
  platform varchar(10) NOT NULL DEFAULT '',
  hamlib varchar(12) NOT NULL DEFAULT '',
  usb varchar(255) NOT NULL DEFAULT '',
  yaesu_id varchar(4) NOT NULL DEFAULT '',
  uitkomst varchar(8) NOT NULL DEFAULT '',
  doel varchar(120) NOT NULL DEFAULT '',
  firmware varchar(20) NOT NULL DEFAULT '',
  menus text NULL,
  datum datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY een_stem (profiel_id,installatie),
  KEY datum (datum)
) $tekenset;",
        "CREATE TABLE $l (
  ip char(64) NOT NULL DEFAULT '',
  dag date NOT NULL,
  aantal int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (ip,dag)
) $tekenset;",
        "CREATE TABLE $g (
  dag date NOT NULL,
  programma varchar(20) NOT NULL DEFAULT '',
  opgehaald int unsigned NOT NULL DEFAULT 0,
  ongewijzigd int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (dag,programma)
) $tekenset;",
        "CREATE TABLE $i (
  id char(64) NOT NULL DEFAULT '',
  programma varchar(20) NOT NULL DEFAULT '',
  versie varchar(30) NOT NULL DEFAULT '',
  platform varchar(10) NOT NULL DEFAULT '',
  eerste date NOT NULL,
  laatste date NOT NULL,
  PRIMARY KEY  (id),
  KEY eerste (eerste),
  KEY laatste (laatste)
) $tekenset;",
        "CREATE TABLE $b (
  dag date NOT NULL,
  id char(64) NOT NULL DEFAULT '',
  PRIMARY KEY  (dag,id)
) $tekenset;",
        "CREATE TABLE $n (
  id int unsigned NOT NULL AUTO_INCREMENT,
  set_id int unsigned NOT NULL DEFAULT 0,
  toepassing varchar(10) NOT NULL DEFAULT '',
  gegevens longtext NOT NULL,
  start varchar(40) NOT NULL DEFAULT '',
  bijgewerkt datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY set_toepassing (set_id,toepassing)
) $tekenset;",
        "CREATE TABLE $d (
  id int unsigned NOT NULL AUTO_INCREMENT,
  roepnaam varchar(10) NOT NULL DEFAULT '',
  set_id int unsigned NOT NULL DEFAULT 0,
  status varchar(12) NOT NULL DEFAULT 'nieuw',
  datum datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY roepnaam_set (roepnaam,set_id)
) $tekenset;",
    ];
    // dbDelta werkt altijd met de globale $wpdb: bij een eigen database die even omwisselen.
    $wp = $wpdb;
    $wpdb = $db;
    try {
        dbDelta($sql);
    } finally {
        $wpdb = $wp;
    }
}

/** Na elke wijziging die de API-uitvoer verandert: versienummer omhoog (de programma's halen de lijst dan opnieuw op). */
function setprofielen_versie_omhoog(): void
{
    update_option('setprofielen_versie', (int) get_option('setprofielen_versie', 1) + 1);
    update_option('setprofielen_bijgewerkt', gmdate('Y-m-d\TH:i:s\Z'));
    setprofielen_cache_legen();
}

/**
 * Paginacache van bekende cacheplugins legen, zodat de pagina met [setprofielen] meteen de nieuwe stand toont.
 * (De pagina zelf vraagt ook om niet gecachet te worden, zie lijst.php; dit is voor caches die dat negeren.)
 */
function setprofielen_cache_legen(): void
{
    if (function_exists('wp_cache_clear_cache')) {        // WP Super Cache
        wp_cache_clear_cache();
    }
    if (function_exists('w3tc_flush_all')) {               // W3 Total Cache
        w3tc_flush_all();
    }
    if (function_exists('rocket_clean_domain')) {          // WP Rocket
        rocket_clean_domain();
    }
    do_action('litespeed_purge_all');                      // LiteSpeed Cache
    do_action('breeze_clear_all_cache');                   // Breeze
}

function setprofielen_nu(): string
{
    return current_time('mysql', true);
}
