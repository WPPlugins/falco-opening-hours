<?php
/**
 * Falco kit: admin page, safe saving and "Falco apps" box.
 * Shared by every Falco plugin (each copy has its own prefix, so two Falco plugins never clash).
 *
 * @package FalcoOpeningHours
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings with defaults.
 *
 * @return array
 */
function falcooh_settings() {
	$saved = get_option( 'falcooh_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), falcooh_default_settings() );
}

/**
 * The settings are read on every page: they are loaded with the other options of WordPress (autoload),
 * not with a query of their own. Sites made with older versions are moved once.
 */
function falcooh_settings_autoload() {
	if ( false === get_option( 'falcooh_settings', false ) || array_key_exists( 'falcooh_settings', wp_load_alloptions() ) ) {
		return;
	}
	if ( function_exists( 'wp_set_option_autoload' ) ) {
		wp_set_option_autoload( 'falcooh_settings', true );
	} else {
		$v = get_option( 'falcooh_settings' );
		delete_option( 'falcooh_settings' );
		add_option( 'falcooh_settings', $v, '', 'yes' );
	}
}
add_action( 'admin_init', 'falcooh_settings_autoload' );

/**
 * Hook suffix of the plugin page.
 *
 * @return string
 */
function falcooh_page_hook() {
	return isset( $GLOBALS['falco_hooks'][ FALCOOH_SLUG ] ) ? $GLOBALS['falco_hooks'][ FALCOOH_SLUG ] : 'falco_page_' . FALCOOH_SLUG;
}

/**
 * Every Falco plugin signs in here: the "Falco" menu lists them all.
 */
$GLOBALS['falco_plugins'][ FALCOOH_SLUG ] = array( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- shared on purpose by all Falco plugins (one Falco menu).
	'name'    => FALCOOH_NAME,
	'tagline' => 'falcooh_tagline',
	'version' => FALCOOH_VERSION,
);

/**
 * Address of the plugin page.
 *
 * @param array $args Extra query args.
 * @return string
 */
function falcooh_page_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => FALCOOH_SLUG ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Menu on the left: one "Falco" entry for all the Falco plugins, each plugin is a line under it.
 */
function falcooh_admin_menu() {
	if ( empty( $GLOBALS['admin_page_hooks']['falco'] ) ) {
		add_menu_page( 'Falco', 'Falco', 'manage_options', 'falco', 'falcooh_render_hub', falcooh_menu_icon(), 81 );
		add_submenu_page( 'falco', __( 'All Falco plugins', 'falco-opening-hours' ), __( 'All Falco plugins', 'falco-opening-hours' ), 'manage_options', 'falco', 'falcooh_render_hub' );
	}
	$GLOBALS['falco_hooks'][ FALCOOH_SLUG ] = add_submenu_page( 'falco', FALCOOH_NAME, FALCOOH_NAME, 'manage_options', FALCOOH_SLUG, 'falcooh_render_page' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- shared on purpose by all Falco plugins (one Falco menu).
}
add_action( 'admin_menu', 'falcooh_admin_menu' );

/**
 * The "Falco" page: the Falco plugins installed on this site.
 */
function falcooh_render_hub() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$list = isset( $GLOBALS['falco_plugins'] ) ? (array) $GLOBALS['falco_plugins'] : array();
	ksort( $list );
	echo '<div class="wrap fk"><div class="fk-head"><span class="fk-logo" aria-hidden="true">' . falcooh_logo_svg() . '</span><div><h1>Falco</h1><p class="fk-sub">' . esc_html__( 'Your Falco plugins: free, complete, in your language.', 'falco-opening-hours' ) . '</p></div></div><div class="fk-hub">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG written in this file.
	foreach ( $list as $slug => $p ) {
		$tag = is_callable( $p['tagline'] ) ? call_user_func( $p['tagline'] ) : '';
		echo '<a class="fk-card fk-hub-item" href="' . esc_url( add_query_arg( 'page', $slug, admin_url( 'admin.php' ) ) ) . '"><b>' . esc_html( $p['name'] ) . '</b><small>' . esc_html( $tag ) . '</small><span class="fk-hub-v">' . esc_html( $p['version'] ) . '</span></a>';
	}
	echo '</div>';
	falcooh_render_apps();
	echo '</div>';
}

/**
 * Styles of the "Falco" page.
 *
 * @param string $hook Page.
 */
function falcooh_hub_assets( $hook ) {
	if ( 'toplevel_page_falco' !== $hook || wp_style_is( 'falco-hub', 'enqueued' ) ) {
		return;
	}
	wp_enqueue_style( 'falco-hub', FALCOOH_URL . 'assets/admin.css', array(), FALCOOH_VERSION );
	wp_enqueue_script( 'falco-hub', FALCOOH_URL . 'assets/admin.js', array(), FALCOOH_VERSION, true );
	wp_add_inline_script(
		'falco-hub',
		'window.falcoohAdmin = ' . wp_json_encode(
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'falcooh_apps' ),
				'hide'  => 'falcooh_hide_apps',
			)
		) . ';',
		'before'
	);
}
add_action( 'admin_enqueue_scripts', 'falcooh_hub_assets', 20 );

/**
 * "Settings" link in the plugin list.
 *
 * @param array $links Links.
 * @return array
 */
function falcooh_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( falcooh_page_url() ) . '">' . esc_html__( 'Settings', 'falco-opening-hours' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( FALCOOH_FILE ), 'falcooh_action_links' );

/**
 * CSS and JS only on the plugin page.
 *
 * @param string $hook Current admin page.
 */
function falcooh_admin_assets( $hook ) {
	if ( falcooh_page_hook() !== $hook ) {
		return;
	}
	wp_enqueue_style( 'falco-opening-hours-admin', FALCOOH_URL . 'assets/admin.css', array(), FALCOOH_VERSION );
	wp_enqueue_script( 'falco-opening-hours-admin', FALCOOH_URL . 'assets/admin.js', array(), FALCOOH_VERSION, true );
	wp_add_inline_script(
		'falco-opening-hours-admin',
		'window.falcoohAdmin = ' . wp_json_encode(
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'falcooh_apps' ),
				'hide'  => 'falcooh_hide_apps',
			)
		) . ';',
		'before'
	);
	if ( function_exists( 'falcooh_admin_assets_extra' ) ) {
		falcooh_admin_assets_extra();
	}
}
add_action( 'admin_enqueue_scripts', 'falcooh_admin_assets' );

/**
 * Save the plugin settings (form posted to admin-post.php).
 */
function falcooh_handle_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'falco-opening-hours' ), 403 );
	}
	check_admin_referer( 'falcooh_save', 'falcooh_nonce' );
	$current = falcooh_settings();
	$clean   = falcooh_sanitize_settings( wp_unslash( $_POST ), $current ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is sanitized one by one in falcooh_sanitize_settings().
	$clean['network'] = $current['network'];
	update_option( 'falcooh_settings', $clean, true );
	wp_safe_redirect( falcooh_page_url( array( 'falcooh_msg' => 'saved' ) ) );
	exit;
}
add_action( 'admin_post_falcooh_save', 'falcooh_handle_save' );

/**
 * Close the "Falco apps" box (remembered for this user).
 */
function falcooh_hide_apps() {
	check_ajax_referer( 'falcooh_apps', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$show = isset( $_POST['show'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['show'] ) );
	if ( $show ) {
		delete_user_meta( get_current_user_id(), 'falcooh_apps_hidden' );
	} else {
		update_user_meta( get_current_user_id(), 'falcooh_apps_hidden', 1 );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_falcooh_hide_apps', 'falcooh_hide_apps' );

/**
 * Suggested text for the site privacy policy.
 */
function falcooh_privacy() {
	if ( is_admin() && function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content( FALCOOH_NAME, wp_kses_post( falcooh_privacy_text() ) );
	}
}
add_action( 'admin_init', 'falcooh_privacy' );

/**
 * Message after saving.
 */
function falcooh_render_message() {
	$msg = isset( $_GET['falcooh_msg'] ) ? sanitize_key( wp_unslash( $_GET['falcooh_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks which message to show.
	$texts = array(
		'saved'       => __( 'Settings saved.', 'falco-opening-hours' ),
		'import_ok'   => __( 'Settings imported.', 'falco-opening-hours' ),
		'import_ko'   => __( 'This file is not a settings file of this plugin.', 'falco-opening-hours' ),
	);
	if ( function_exists( 'falcooh_extra_messages' ) ) {
		$texts = array_merge( $texts, falcooh_extra_messages() );
	}
	if ( isset( $texts[ $msg ] ) ) {
		echo '<div class="fk-ok" role="status">' . esc_html( $texts[ $msg ] ) . '</div>';
	}
}

/**
 * The plugin page: header, plugin cards (or the first-start guide), Falco apps.
 */
function falcooh_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$wizard = isset( $_GET['wizard'] ) && function_exists( 'falcooh_render_wizard' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen to show.
	echo '<div class="wrap fk">';
	echo '<div class="fk-head"><span class="fk-logo" aria-hidden="true">' . falcooh_logo_svg() . '</span><div><h1>' . esc_html( FALCOOH_NAME ) . ' <span>' . esc_html( FALCOOH_VERSION ) . '</span></h1>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG written in this file.
	echo '<p class="fk-sub">' . esc_html( falcooh_tagline() ) . '</p></div></div>';
	falcooh_render_message();
	if ( $wizard ) {
		echo '<div class="fk-card fk-wizard">';
		falcooh_render_wizard();
		echo '<p class="fk-skip"><a href="' . esc_url( falcooh_page_url() ) . '">' . esc_html__( 'Skip the guide', 'falco-opening-hours' ) . '</a></p></div>';
		echo '</div>';
		return;
	}
	falcooh_render_content();
	falcooh_render_apps();
	echo '</div>';
}

/**
 * After activation, open the first-start guide once (not on bulk activation).
 */
function falcooh_maybe_open_wizard() {
	if ( ! get_transient( 'falcooh_open_wizard' ) ) {
		return;
	}
	delete_transient( 'falcooh_open_wizard' );
	if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_options' ) || ! function_exists( 'falcooh_render_wizard' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WordPress own flag for bulk activation.
		return;
	}
	wp_safe_redirect( falcooh_page_url( array( 'wizard' => 1 ) ) );
	exit;
}
add_action( 'admin_init', 'falcooh_maybe_open_wizard' );

/**
 * Tabs of the plugin page.
 *
 * @param array  $tabs    key => label.
 * @param string $current Current key.
 */
function falcooh_tabs( $tabs, $current ) {
	echo '<nav class="fk-tabs" aria-label="' . esc_attr( FALCOOH_NAME ) . '">';
	foreach ( $tabs as $key => $label ) {
		echo '<a href="' . esc_url( falcooh_page_url( array( 'tab' => $key ) ) ) . '"' . ( $key === $current ? ' class="on" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}
	echo '</nav>';
}

/**
 * Current tab from the address.
 *
 * @param array  $tabs    key => label.
 * @param string $default Default key.
 * @return string
 */
function falcooh_current_tab( $tabs, $default ) {
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : $default; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the tab to show.
	return isset( $tabs[ $tab ] ) ? $tab : $default;
}

/**
 * Settings that never leave the site with "Export settings" and are never changed by "Import settings"
 * (secrets such as passwords: on another site they could not be read anyway).
 *
 * @return array
 */
function falcooh_private_keys() {
	$keys = array( 'network' );
	if ( function_exists( 'falcooh_secret_keys' ) ) {
		$keys = array_merge( $keys, falcooh_secret_keys() );
	}
	return $keys;
}

/**
 * Options copied by "Export settings".
 *
 * @return array
 */
function falcooh_transfer_keys() {
	$keys = array( 'falcooh_settings' );
	if ( function_exists( 'falcooh_transfer_extra' ) ) {
		$keys = array_merge( $keys, falcooh_transfer_extra() );
	}
	return $keys;
}

/**
 * Download the settings as a JSON file.
 */
function falcooh_handle_export() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'falco-opening-hours' ), 403 );
	}
	check_admin_referer( 'falcooh_export', 'falcooh_nonce' );
	$data = array(
		'plugin'  => FALCOOH_SLUG,
		'version' => FALCOOH_VERSION,
		'options' => array(),
	);
	foreach ( falcooh_transfer_keys() as $key ) {
		$data['options'][ $key ] = get_option( $key );
	}
	foreach ( falcooh_private_keys() as $k ) {
		unset( $data['options']['falcooh_settings'][ $k ] );
	}
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=' . FALCOOH_SLUG . '-settings-' . gmdate( 'Y-m-d' ) . '.json' );
	echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}
add_action( 'admin_post_falcooh_export', 'falcooh_handle_export' );

/**
 * Load settings from a JSON file made by "Export settings".
 */
function falcooh_handle_import() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'falco-opening-hours' ), 403 );
	}
	check_admin_referer( 'falcooh_import', 'falcooh_nonce' );
	$msg = 'import_ko';
	if ( isset( $_FILES['falcooh_file']['tmp_name'], $_FILES['falcooh_file']['size'] ) && is_uploaded_file( sanitize_text_field( $_FILES['falcooh_file']['tmp_name'] ) ) && (int) $_FILES['falcooh_file']['size'] < 2 * MB_IN_BYTES ) {
		$data = json_decode( (string) file_get_contents( sanitize_text_field( $_FILES['falcooh_file']['tmp_name'] ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local uploaded file.
		if ( is_array( $data ) && isset( $data['plugin'], $data['options'] ) && FALCOOH_SLUG === $data['plugin'] && is_array( $data['options'] ) ) {
			foreach ( falcooh_transfer_keys() as $key ) {
				if ( ! isset( $data['options'][ $key ] ) ) {
					continue;
				}
				if ( 'falcooh_settings' === $key ) {
					$clean = falcooh_import_settings( $data['options'][ $key ] );
				} elseif ( function_exists( 'falcooh_import_option' ) ) {
					$clean = falcooh_import_option( $key, $data['options'][ $key ] );
				} else {
					$clean = null;
				}
				if ( null !== $clean ) {
					update_option( $key, $clean, 'falcooh_settings' === $key );
				}
			}
			$msg = 'import_ok';
		}
	}
	wp_safe_redirect( falcooh_page_url( array( 'falcooh_msg' => $msg ) ) );
	exit;
}
add_action( 'admin_post_falcooh_import', 'falcooh_handle_import' );

/**
 * Imported settings: only known keys, checked like the settings form; private keys (network, secrets) kept.
 *
 * @param mixed $in Imported value.
 * @return array
 */
function falcooh_import_settings( $in ) {
	$current = falcooh_settings();
	if ( ! is_array( $in ) ) {
		return $current;
	}
	$private = falcooh_private_keys();
	$data    = array();
	foreach ( falcooh_default_settings() as $key => $default ) {
		if ( in_array( $key, $private, true ) || ! array_key_exists( $key, $in ) ) {
			continue;
		}
		if ( is_scalar( $in[ $key ] ) ) {
			$data[ $key ] = (string) $in[ $key ];
		} elseif ( is_array( $in[ $key ] ) ) {
			$data[ $key ] = $in[ $key ];
		}
	}
	/* the same checks of the settings form: a prepared file cannot save values the form refuses */
	$clean = falcooh_sanitize_settings( $data, $current );
	foreach ( $private as $k ) {
		if ( array_key_exists( $k, $current ) ) {
			$clean[ $k ] = $current[ $k ];
		}
	}
	return $clean;
}

/**
 * Export / import card.
 */
function falcooh_render_transfer() {
	echo '<div class="fk-card"><h2>' . esc_html__( 'Copy the settings to another site', 'falco-opening-hours' ) . '</h2>';
	echo '<p class="fk-sub">' . esc_html__( 'Download a file with the settings of this plugin and load it on your other sites.', 'falco-opening-hours' ) . '</p>';
	echo '<div class="fk-row"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="falcooh_export">';
	wp_nonce_field( 'falcooh_export', 'falcooh_nonce' );
	echo '<button class="button">' . esc_html__( 'Export settings', 'falco-opening-hours' ) . '</button></form>';
	echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="fk-row"><input type="hidden" name="action" value="falcooh_import">';
	wp_nonce_field( 'falcooh_import', 'falcooh_nonce' );
	echo '<label class="screen-reader-text" for="falcooh-file">' . esc_html__( 'Settings file', 'falco-opening-hours' ) . '</label><input id="falcooh-file" type="file" name="falcooh_file" accept=".json,application/json" required> <button class="button">' . esc_html__( 'Import settings', 'falco-opening-hours' ) . '</button></form></div></div>';
}

/**
 * Opening of the settings form (fields go between start and end).
 */
function falcooh_form_start() {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="fk-form">';
	echo '<input type="hidden" name="action" value="falcooh_save">';
	wp_nonce_field( 'falcooh_save', 'falcooh_nonce' );
}

/**
 * End of the settings form with the save button.
 */
function falcooh_form_end() {
	echo '<p class="fk-save"><button type="submit" class="button button-primary button-hero">' . esc_html__( 'Save', 'falco-opening-hours' ) . '</button></p></form>';
}

/**
 * Falco apps shown in the box (local images, simple links to the catalog).
 *
 * @return array
 */
function falcooh_apps() {
	return array(
		array( 'configo', 'Configo', __( 'Calculators for money, home, car and work.', 'falco-opening-hours' ) ),
		array( 'falcopdf', 'FalcoPDF', __( 'Merge, split and fix PDF files.', 'falco-opening-hours' ) ),
		array( 'falcoconverti', 'FalcoConverti', __( 'Convert images, audio, video and documents.', 'falco-opening-hours' ) ),
		array( 'falcoservice', 'FalcoService', __( 'Find professionals near you.', 'falco-opening-hours' ) ),
		array( 'falcosuitefood', 'FalcoSuiteFood', __( 'Tables and orders for bars and restaurants.', 'falco-opening-hours' ) ),
		array( 'falcojob', 'FalcoJob', __( 'Job offers near you.', 'falco-opening-hours' ) ),
	);
}

/**
 * "Falco apps" box, only on the plugin page, can be closed.
 */
function falcooh_render_apps() {
	$hidden  = (bool) get_user_meta( get_current_user_id(), 'falcooh_apps_hidden', true );
	$catalog = 'https://id.falcolab.net/app.html';
	echo '<div class="fk-card fk-apps" id="falcooh-apps"' . ( $hidden ? ' hidden' : '' ) . '>';
	echo '<button type="button" class="fk-x" data-fk-hide aria-label="' . esc_attr__( 'Close', 'falco-opening-hours' ) . '">&times;</button>';
	echo '<h2>' . esc_html__( 'Falco apps', 'falco-opening-hours' ) . '</h2>';
	echo '<p class="fk-sub">' . esc_html__( 'Free apps made by the same team as this plugin.', 'falco-opening-hours' ) . '</p><div class="fk-apps-grid">';
	foreach ( falcooh_apps() as $app ) {
		echo '<a class="fk-app" href="' . esc_url( $catalog ) . '" target="_blank" rel="noopener"><img src="' . esc_url( FALCOOH_URL . 'assets/img/apps/' . $app[0] . '.png' ) . '" width="48" height="48" alt=""><span><b>' . esc_html( $app[1] ) . '</b><small>' . esc_html( $app[2] ) . '</small></span></a>';
	}
	echo '</div><p><a href="' . esc_url( $catalog ) . '" target="_blank" rel="noopener">' . esc_html__( 'See all Falco apps', 'falco-opening-hours' ) . ' &rarr;</a></p></div>';
	echo '<p class="fk-foot"' . ( $hidden ? '' : ' hidden' ) . ' id="falcooh-apps-again"><button type="button" class="button-link" data-fk-show>' . esc_html__( 'Show Falco apps', 'falco-opening-hours' ) . '</button></p>';
}

/**
 * Small Falco logo.
 *
 * @return string
 */
function falcooh_logo_svg() {
	return '<svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M3 13c3-1 5-3 7-7 1 3 3 4 6 4l5-3-3 6c-2 3-5 5-9 5H5l2-2c-2 0-3-1-4-3z"/></svg>';
}

/**
 * Menu icon (same logo, as data URI).
 *
 * @return string
 */
function falcooh_menu_icon() {
	return 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="#a7aaad" d="M3 13c3-1 5-3 7-7 1 3 3 4 6 4l5-3-3 6c-2 3-5 5-9 5H5l2-2c-2 0-3-1-4-3z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- menu icon as data URI, as WordPress requires.
}

/**
 * Helpers for fields (label + input) used by every plugin page.
 *
 * @param string $name  Field name.
 * @param string $label Label.
 * @param string $value Value.
 * @param string $type  Input type.
 * @param string $help  Help text.
 * @param array  $attrs Extra attributes.
 */
function falcooh_field( $name, $label, $value, $type = 'text', $help = '', $attrs = array() ) {
	$id = 'falcooh-' . $name;
	echo '<p class="fk-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	if ( 'textarea' === $type ) {
		echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3"';
		foreach ( $attrs as $k => $v ) {
			echo ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
		}
		echo '>' . esc_textarea( $value ) . '</textarea>';
	} else {
		echo '<input id="' . esc_attr( $id ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"';
		foreach ( $attrs as $k => $v ) {
			echo ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
		}
		echo '>';
	}
	if ( '' !== $help ) {
		echo '<small>' . esc_html( $help ) . '</small>';
	}
	echo '</p>';
}

/**
 * Checkbox helper.
 *
 * @param string $name    Field name.
 * @param string $label   Label.
 * @param bool   $checked Checked.
 * @param string $help    Help text.
 */
function falcooh_checkbox( $name, $label, $checked, $help = '' ) {
	echo '<p class="fk-field fk-check"><label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( $checked, true, false ) . '> ' . esc_html( $label ) . '</label>';
	if ( '' !== $help ) {
		echo '<small>' . esc_html( $help ) . '</small>';
	}
	echo '</p>';
}

/**
 * Select helper.
 *
 * @param string $name    Field name.
 * @param string $label   Label.
 * @param string $value   Current value.
 * @param array  $options value => label.
 * @param string $help    Help text.
 */
function falcooh_select( $name, $label, $value, $options, $help = '' ) {
	$id = 'falcooh-' . $name;
	echo '<p class="fk-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
	foreach ( $options as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select>';
	if ( '' !== $help ) {
		echo '<small>' . esc_html( $help ) . '</small>';
	}
	echo '</p>';
}

/**
 * Checkbox value from posted data.
 *
 * @param array  $data Posted data.
 * @param string $key  Key.
 * @return int
 */
function falcooh_posted_bool( $data, $key ) {
	return ( isset( $data[ $key ] ) && '1' === (string) $data[ $key ] ) ? 1 : 0;
}

/**
 * Address of the visitor. Behind Cloudflare its header is used by itself, but only when the request really
 * comes from a server of Cloudflare (anybody else can write that header). One function for every Falco plugin.
 *
 * @return string Valid address or ''.
 */
function falcooh_visitor_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && falcooh_is_cloudflare( $ip ) ) {
		$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
	}
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * The address is one of the servers of Cloudflare (fixed list of their public ranges).
 *
 * @param string $ip Address.
 * @return bool
 */
function falcooh_is_cloudflare( $ip ) {
	$ranges = array( '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22', '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32' );
	$bin    = @inet_pton( (string) $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a bad address only means "not Cloudflare".
	if ( false === $bin ) {
		return false;
	}
	foreach ( $ranges as $r ) {
		list( $net, $bits ) = explode( '/', $r );
		$nb                 = inet_pton( $net );
		if ( strlen( $nb ) !== strlen( $bin ) ) {
			continue;
		}
		$bytes = intdiv( (int) $bits, 8 );
		$rest  = (int) $bits % 8;
		if ( substr( $bin, 0, $bytes ) !== substr( $nb, 0, $bytes ) ) {
			continue;
		}
		if ( 0 === $rest ) {
			return true;
		}
		$mask = ( 0xFF << ( 8 - $rest ) ) & 0xFF;
		if ( ( ord( $bin[ $bytes ] ) & $mask ) === ( ord( $nb[ $bytes ] ) & $mask ) ) {
			return true;
		}
	}
	return false;
}