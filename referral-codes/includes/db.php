<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function rch_table() {
	global $wpdb;
	return $wpdb->prefix . 'rch_codes';
}

function rch_install_db() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = rch_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		brand_id bigint(20) unsigned NOT NULL,
		code varchar(64) NOT NULL DEFAULT '',
		link varchar(500) NOT NULL DEFAULT '',
		note varchar(200) NOT NULL DEFAULT '',
		is_owner tinyint(1) NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'publish',
		ip_hash char(64) NOT NULL DEFAULT '',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY brand_order (brand_id,status,is_owner,created_at)
	) $charset;" );
	update_option( 'rch_db_version', RCH_VERSION );
}

/**
 * Codes for a brand. Your (owner) codes always come first, then visitor codes newest first.
 */
function rch_get_codes( $brand_id, $status = 'publish' ) {
	global $wpdb;
	$table = rch_table();
	return $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM $table WHERE brand_id = %d AND status = %s ORDER BY is_owner DESC, created_at DESC, id DESC",
		$brand_id,
		$status
	) );
}

function rch_count_codes( $brand_id ) {
	global $wpdb;
	$table = rch_table();
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE brand_id = %d AND status = 'publish'", $brand_id ) );
}

function rch_insert_code( $brand_id, $code, $link, $note, $is_owner, $status = 'publish', $ip_hash = '' ) {
	global $wpdb;
	$wpdb->insert( rch_table(), array(
		'brand_id'   => (int) $brand_id,
		'code'       => $code,
		'link'       => $link,
		'note'       => $note,
		'is_owner'   => $is_owner ? 1 : 0,
		'status'     => $status,
		'ip_hash'    => $ip_hash,
		'created_at' => current_time( 'mysql', true ),
	) );
	if ( 'publish' === $status ) {
		rch_touch_brand( $brand_id );
	}
	return (int) $wpdb->insert_id;
}

/** Bump the brand's "last modified" date: fresher dates help SEO and the sitemap. */
function rch_touch_brand( $brand_id ) {
	global $wpdb;
	$wpdb->update(
		$wpdb->posts,
		array( 'post_modified' => current_time( 'mysql' ), 'post_modified_gmt' => current_time( 'mysql', true ) ),
		array( 'ID' => (int) $brand_id )
	);
	clean_post_cache( $brand_id );
}

/** Validates a code and/or link. Returns array( code, link ) or WP_Error. */
function rch_validate_code_input( $code, $link ) {
	$code = trim( sanitize_text_field( $code ) );
	$link = trim( $link );
	if ( '' === $code && '' === $link ) {
		return new WP_Error( 'empty', __( 'Enter a referral code or a referral link.', 'referral-codes' ) );
	}
	if ( '' !== $code && ! preg_match( '/^[\w\-.]{3,64}$/u', $code ) ) {
		return new WP_Error( 'format', __( 'Codes can only contain letters, numbers, - _ and . (3 to 64 characters).', 'referral-codes' ) );
	}
	if ( '' !== $link ) {
		$link = esc_url_raw( $link, array( 'http', 'https' ) );
		if ( ! $link || ! wp_http_validate_url( $link ) ) {
			return new WP_Error( 'link', __( 'The link must be a full web address starting with https://', 'referral-codes' ) );
		}
	}
	return array( substr( $code, 0, 64 ), substr( $link, 0, 500 ) );
}

function rch_is_duplicate( $brand_id, $code, $link ) {
	global $wpdb;
	$table = rch_table();
	return (bool) $wpdb->get_var( $wpdb->prepare(
		"SELECT 1 FROM $table WHERE brand_id = %d AND ( ( %s <> '' AND LOWER(code) = LOWER(%s) ) OR ( %s <> '' AND link = %s ) ) LIMIT 1",
		$brand_id, $code, $code, $link, $link
	) );
}

/** The brand's plain name ("Revolut"), unaffected by the heading filter. */
function rch_name( $post_id ) {
	return wp_strip_all_tags( get_post_field( 'post_title', $post_id ) );
}
