<?php
/**
 * Removes everything the plugin saved when it is deleted (on a network: on every site).
 *
 * @package FalcoOpeningHours
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$falcooh_sites = is_multisite() ? get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) : array( 0 );
foreach ( $falcooh_sites as $falcooh_site ) {
	if ( $falcooh_site ) {
		switch_to_blog( (int) $falcooh_site );
	}
	delete_option( 'falcooh_settings' );
	if ( file_exists( __DIR__ . '/includes/uninstall-extra.php' ) ) {
		include __DIR__ . '/includes/uninstall-extra.php';
	}
	if ( $falcooh_site ) {
		restore_current_blog();
	}
}
delete_metadata( 'user', 0, 'falcooh_apps_hidden', '', true );
