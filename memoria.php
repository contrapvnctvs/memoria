<?php
/**
 * Plugin Name:       Memoria
 * Plugin URI:        https://github.com/contrapvnctvs/memoria
 * Description:       Necrologi online per onoranze funebri: scheda con foto e dati del funerale, elenco, "Lascia un fiore", messaggi di condoglianze moderati (Turnstile e approvazione via email), modulo rapido da telefono con WhatsApp e QR code. Aspetto, testi e funzioni si impostano da Necrologi › Impostazioni, con anteprima dal vivo.
 * Version:           1.20.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Gaetano
 * License:           GPL-2.0-or-later
 * Text Domain:       memoria
 * Update URI:        https://github.com/contrapvnctvs/memoria
 */

defined( 'ABSPATH' ) || exit;

define( 'MEMORIA_VERSION', '1.20.1' );
define( 'MEMORIA_FILE', __FILE__ );
define( 'MEMORIA_DIR', plugin_dir_path( __FILE__ ) );
define( 'MEMORIA_URL', plugin_dir_url( __FILE__ ) );
define( 'MEMORIA_CPT', 'necrologio' );
define( 'MEMORIA_META', '_ntsdm_' ); // prefisso dei campi, compatibile con i necrologi già creati

if ( ! defined( 'MEMORIA_REPO' ) ) {
	define( 'MEMORIA_REPO', 'https://github.com/contrapvnctvs/memoria/' );
}

require_once MEMORIA_DIR . 'includes/color.php';
require_once MEMORIA_DIR . 'includes/settings.php';
require_once MEMORIA_DIR . 'includes/helpers.php';
require_once MEMORIA_DIR . 'includes/mail.php';
require_once MEMORIA_DIR . 'includes/cpt.php';
require_once MEMORIA_DIR . 'includes/assets.php';
require_once MEMORIA_DIR . 'includes/render.php';
require_once MEMORIA_DIR . 'includes/fiori.php';
require_once MEMORIA_DIR . 'includes/condoglianze.php';
require_once MEMORIA_DIR . 'includes/rapido.php';
require_once MEMORIA_DIR . 'includes/legami.php';
require_once MEMORIA_DIR . 'includes/seo.php';
require_once MEMORIA_DIR . 'includes/stampa.php';
require_once MEMORIA_DIR . 'includes/manifesto.php';
if ( is_admin() ) {
	require_once MEMORIA_DIR . 'includes/admin.php';
	require_once MEMORIA_DIR . 'includes/importa.php';
}

register_activation_hook( __FILE__, 'memoria_activate' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

function memoria_activate() {
	if ( false === get_option( 'memoria_settings' ) ) {
		add_option( 'memoria_settings', memoria_defaults(), '', true );
	}
	memoria_register_cpt();
	flush_rewrite_rules( false );
}

/*
 * Aggiornamenti da GitHub: ogni release con l'allegato memoria.zip compare
 * in Bacheca › Aggiornamenti. Disattivabile con
 * define( 'MEMORIA_DISABLE_UPDATES', true ) in wp-config.php.
 */
if ( ! ( defined( 'MEMORIA_DISABLE_UPDATES' ) && MEMORIA_DISABLE_UPDATES ) && is_readable( MEMORIA_DIR . 'vendor/plugin-update-checker/load-v6p0.php' ) ) {
	require_once MEMORIA_DIR . 'vendor/plugin-update-checker/load-v6p0.php';
	$memoria_updater = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker( MEMORIA_REPO, __FILE__, 'memoria' );
	$memoria_updater->getVcsApi()->enableReleaseAssets( '/memoria\.zip($|[?&#])/i' );
	if ( defined( 'MEMORIA_GITHUB_TOKEN' ) && MEMORIA_GITHUB_TOKEN ) {
		$memoria_updater->setAuthentication( MEMORIA_GITHUB_TOKEN );
	}
}
