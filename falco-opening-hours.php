<?php
/**
 * Plugin Name:       Falco Opening Hours
 * Plugin URI:        https://id.falcolab.net/app.html
 * Description:       Opening hours with "Open now", more time slots, holidays and special days, more locations, closure bar and Google structured data. Live preview, block and shortcode. Free, 5 languages.
 * Version:           1.0.3
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Falconet
 * Author URI:        https://www.falconet.it/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       falco-opening-hours
 * Domain Path:       /languages
 *
 * @package FalcoOpeningHours
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FALCOOH_VERSION', '1.0.3' );
define( 'FALCOOH_FILE', __FILE__ );
define( 'FALCOOH_DIR', plugin_dir_path( __FILE__ ) );
define( 'FALCOOH_URL', plugin_dir_url( __FILE__ ) );
define( 'FALCOOH_SLUG', 'falco-opening-hours' );
define( 'FALCOOH_NAME', 'Falco Opening Hours' );

require_once FALCOOH_DIR . 'includes/kit.php';
require_once FALCOOH_DIR . 'includes/plugin.php';

/**
 * Translations shipped inside the plugin (languages folder): it, fr, es, de.
 */
function falcooh_load_textdomain() {
	load_plugin_textdomain( 'falco-opening-hours', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- translations are bundled in the plugin, they must work before the plugin is on translate.wordpress.org.
}
add_action( 'init', 'falcooh_load_textdomain', 1 );

/**
 * Default settings on activation (nothing is overwritten if it already exists).
 */
function falcooh_activate() {
	if ( false === get_option( 'falcooh_settings', false ) ) {
		add_option( 'falcooh_settings', falcooh_default_settings(), '', true );
		set_transient( 'falcooh_open_wizard', 1, 60 );
	}
	if ( function_exists( 'falcooh_on_activate' ) ) {
		falcooh_on_activate();
	}
}
register_activation_hook( __FILE__, 'falcooh_activate' );
