<?php
/**
 * Falco Opening Hours: delete the locations.
 *
 * @package FalcoOpeningHours
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'falcooh_locations' );
