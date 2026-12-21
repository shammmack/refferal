<?php
// Runs when the plugin is deleted from Plugins → Installed Plugins.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
$settings = (array) get_option( 'rch_settings', array() );
if ( ! empty( $settings['delete_on_uninstall'] ) ) {
	global $wpdb;
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}rch_codes" ); // phpcs:ignore
	delete_option( 'rch_settings' );
	delete_option( 'rch_db_version' );
}
