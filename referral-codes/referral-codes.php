<?php
/**
 * Plugin Name:       Referral Codes Hub
 * Description:       SEO-friendly referral code pages. Your own codes are pinned to the top; visitors can submit theirs.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * Text Domain:       referral-codes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RCH_VERSION', '1.0.0' );
define( 'RCH_FILE', __FILE__ );
define( 'RCH_DIR', plugin_dir_path( __FILE__ ) );
define( 'RCH_URL', plugin_dir_url( __FILE__ ) );

require_once RCH_DIR . 'includes/db.php';
require_once RCH_DIR . 'includes/post-types.php';
require_once RCH_DIR . 'includes/admin.php';
require_once RCH_DIR . 'includes/frontend.php';
require_once RCH_DIR . 'includes/seo.php';

/** Default settings, merged with what's saved. */
function rch_settings() {
	$defaults = array(
		'base_slug'       => 'referral-codes',
		'heading_format'  => '%brand% Referral Code',
		'moderate'        => 0,   // 1 = user codes need approval before they show.
		'daily_limit'     => 5,   // Max submissions per visitor per day.
		'show_faq'        => 1,
		'delete_on_uninstall' => 0,
	);
	return wp_parse_args( (array) get_option( 'rch_settings', array() ), $defaults );
}

register_activation_hook( __FILE__, function () {
	rch_install_db();
	rch_register_types();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action( 'plugins_loaded', function () {
	if ( get_option( 'rch_db_version' ) !== RCH_VERSION ) {
		rch_install_db();
	}
} );
