<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** True when an SEO plugin is handling titles and meta descriptions. */
function rch_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
}

// Browser/Google title, e.g. "Revolut Referral Code (December 2026): Get a free share".
add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_singular( 'rch_brand' ) && ! rch_seo_plugin_active() ) {
		$id             = get_queried_object_id();
		$parts['title'] = rch_heading( $id, '%brand% Referral Code (%month% %year%): %bonus%' );
	}
	return $parts;
} );

add_action( 'wp_head', function () {
	if ( ! is_singular( 'rch_brand' ) ) {
		return;
	}
	$id = get_queried_object_id();

	if ( ! rch_seo_plugin_active() ) {
		$name  = rch_name( $id );
		$bonus = get_post_meta( $id, '_rch_bonus', true );
		$desc  = has_excerpt( $id ) ? get_the_excerpt( $id ) : sprintf(
			/* translators: 1: brand, 2: bonus sentence, 3: month year */
			__( 'Working %1$s referral codes%2$s. Verified codes plus codes shared by the community, updated %3$s.', 'referral-codes' ),
			$name,
			$bonus ? ': ' . $bonus : '',
			wp_date( 'F Y' )
		);
		echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $desc ) ) . "\">\n";
		echo '<meta property="og:title" content="' . esc_attr( rch_heading( $id ) ) . "\">\n";
		echo '<meta property="og:description" content="' . esc_attr( wp_strip_all_tags( $desc ) ) . "\">\n";
		echo '<meta property="og:url" content="' . esc_url( get_permalink( $id ) ) . "\">\n";
		echo '<meta property="og:type" content="article">' . "\n";
	}

	if ( rch_settings()['show_faq'] ) {
		$schema = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => array_map( function ( $f ) {
				return array( '@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f[1] ) );
			}, rch_faqs( $id ) ),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
	}
}, 5 );

// Yoast / Rank Math: offer %%rch_bonus%% and %rch_bonus% variables for title templates.
add_action( 'wpseo_register_extra_replacements', function () {
	wpseo_register_var_replacement( '%%rch_bonus%%', function () {
		return is_singular( 'rch_brand' ) ? get_post_meta( get_queried_object_id(), '_rch_bonus', true ) : '';
	}, 'advanced', 'Referral bonus headline' );
} );
add_action( 'rank_math/vars/register_extra_replacements', function () {
	rank_math_register_var_replacement( 'rch_bonus', array( 'name' => 'Referral bonus', 'description' => 'Bonus headline of the brand', 'variable' => 'rch_bonus', 'example' => 'Get £20' ), function () {
		return is_singular( 'rch_brand' ) ? get_post_meta( get_queried_object_id(), '_rch_bonus', true ) : '';
	} );
} );
