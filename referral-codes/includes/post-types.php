<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'rch_register_types' );

function rch_register_types() {
	$s = rch_settings();

	register_post_type( 'rch_brand', array(
		'labels'        => array(
			'name'          => __( 'Referral Brands', 'referral-codes' ),
			'singular_name' => __( 'Brand', 'referral-codes' ),
			'menu_name'     => __( 'Referral Codes', 'referral-codes' ),
			'add_new'       => __( 'Add brand', 'referral-codes' ),
			'add_new_item'  => __( 'Add new brand', 'referral-codes' ),
			'edit_item'     => __( 'Edit brand', 'referral-codes' ),
			'all_items'     => __( 'All brands', 'referral-codes' ),
			'search_items'  => __( 'Search brands', 'referral-codes' ),
		),
		'public'        => true,
		'has_archive'   => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-tickets-alt',
		'menu_position' => 20,
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		'rewrite'       => array( 'slug' => sanitize_title( $s['base_slug'] ), 'with_front' => false ),
	) );

	register_taxonomy( 'rch_category', 'rch_brand', array(
		'labels'            => array(
			'name'          => __( 'Brand categories', 'referral-codes' ),
			'singular_name' => __( 'Brand category', 'referral-codes' ),
		),
		'hierarchical'      => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => sanitize_title( $s['base_slug'] ) . '-category', 'with_front' => false ),
	) );

	foreach ( array( '_rch_bonus', '_rch_website' ) as $key ) {
		register_post_meta( 'rch_brand', $key, array(
			'type'          => 'string',
			'single'        => true,
			'show_in_rest'  => false,
			'auth_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
		) );
	}
}
