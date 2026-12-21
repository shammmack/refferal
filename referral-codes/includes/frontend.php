<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function rch_enqueue_assets() {
	wp_enqueue_style( 'rch', RCH_URL . 'assets/style.css', array(), RCH_VERSION );
	wp_enqueue_script( 'rch', RCH_URL . 'assets/copy.js', array(), RCH_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( is_singular( 'rch_brand' ) || is_post_type_archive( 'rch_brand' ) || is_tax( 'rch_category' ) ) {
		rch_enqueue_assets();
	}
} );

/** "%brand% Referral Code" etc. with placeholders filled in. */
function rch_heading( $post_id, $format = null ) {
	$s      = rch_settings();
	$format = $format ? $format : $s['heading_format'];
	$bonus  = (string) get_post_meta( $post_id, '_rch_bonus', true );
	$out    = strtr( $format, array(
		'%brand%' => get_post_field( 'post_title', $post_id ),
		'%bonus%' => $bonus,
		'%month%' => wp_date( 'F' ),
		'%year%'  => wp_date( 'Y' ),
	) );
	$out = preg_replace( '/\s*[:\-–|(]\s*[)]?\s*$/u', '', trim( $out ) ); // Tidy a dangling ":" if %bonus% was empty.
	return trim( preg_replace( '/\s+/', ' ', $out ) );
}

function rch_faqs( $post_id ) {
	$name  = rch_name( $post_id );
	$codes = rch_get_codes( $post_id );
	$top   = $codes ? $codes[0] : null;
	$best  = $top
		? ( $top->code
			/* translators: 1: code, 2: brand */
			? sprintf( __( 'The top code right now is %1$s. Copy it and enter it when you sign up to %2$s.', 'referral-codes' ), $top->code, $name )
			/* translators: %s: brand */
			: sprintf( __( 'Use the referral link at the top of this page when you sign up to %s.', 'referral-codes' ), $name ) )
		/* translators: %s: brand */
		: sprintf( __( 'No %s codes have been shared yet. Be the first to add one below.', 'referral-codes' ), $name );
	$faqs = array(
		/* translators: %s: brand */
		array( sprintf( __( 'What is the best %s referral code?', 'referral-codes' ), $name ), $best ),
		array(
			/* translators: %s: brand */
			sprintf( __( 'How do I use a %s referral code?', 'referral-codes' ), $name ),
			/* translators: %s: brand */
			sprintf( __( 'Copy a code from this page (or open a referral link), then enter it during %1$s sign-up. The bonus is usually paid once you meet %1$s\'s qualifying conditions.', 'referral-codes' ), $name ),
		),
		array(
			/* translators: %s: brand */
			sprintf( __( 'Can I share my own %s referral code here?', 'referral-codes' ), $name ),
			__( 'Yes. Use the form on this page to add your code for free.', 'referral-codes' ),
		),
	);
	return apply_filters( 'rch_faqs', $faqs, $post_id );
}

function rch_render_codes( $post_id ) {
	$codes = rch_get_codes( $post_id );
	$name  = rch_name( $post_id );
	ob_start();
	if ( ! $codes ) {
		/* translators: %s: brand */
		echo '<p class="rch-empty">' . esc_html( sprintf( __( 'No %s codes yet. Share yours below!', 'referral-codes' ), $name ) ) . '</p>';
	}
	echo '<ol class="rch-codes">';
	foreach ( $codes as $c ) {
		$owner = (int) $c->is_owner === 1;
		echo '<li class="rch-code' . ( $owner ? ' rch-featured' : '' ) . '">';
		if ( $owner ) {
			echo '<span class="rch-badge">' . esc_html__( 'Featured', 'referral-codes' ) . '</span>';
		}
		echo '<div class="rch-code-main">';
		if ( $c->code ) {
			echo '<code class="rch-the-code">' . esc_html( $c->code ) . '</code>';
			echo '<button type="button" class="rch-btn rch-copy" data-code="' . esc_attr( $c->code ) . '" data-done="' . esc_attr__( 'Copied!', 'referral-codes' ) . '">' . esc_html__( 'Copy', 'referral-codes' ) . '</button>';
		}
		if ( $c->link ) {
			echo '<a class="rch-btn rch-alt" href="' . esc_url( $c->link ) . '" target="_blank" rel="nofollow sponsored noopener">' . esc_html__( 'Open link', 'referral-codes' ) . '</a>';
		}
		echo '</div>';
		if ( $c->note ) {
			echo '<p class="rch-note">' . esc_html( $c->note ) . '</p>';
		}
		echo '<p class="rch-small">' . ( $owner
			? esc_html__( 'Verified by us', 'referral-codes' )
			/* translators: %s: date */
			: esc_html( sprintf( __( 'Shared %s', 'referral-codes' ), get_date_from_gmt( $c->created_at, get_option( 'date_format' ) ) ) ) ) . '</p>';
		echo '</li>';
	}
	echo '</ol>';
	return ob_get_clean();
}

function rch_render_form( $post_id, $return_url ) {
	$name = rch_name( $post_id );
	$msg  = '';
	if ( isset( $_GET['rch_msg'], $_GET['rch_for'] ) && absint( $_GET['rch_for'] ) === (int) $post_id ) {
		$map = array(
			'ok'        => array( 'ok', __( 'Thanks! Your code is now listed.', 'referral-codes' ) ),
			'pending'   => array( 'ok', __( 'Thanks! Your code will appear once it has been approved.', 'referral-codes' ) ),
			'empty'     => array( 'err', __( 'Enter a referral code or a referral link.', 'referral-codes' ) ),
			'format'    => array( 'err', __( 'Codes can only contain letters, numbers, - _ and . (3 to 64 characters).', 'referral-codes' ) ),
			'link'      => array( 'err', __( 'The link must be a full web address starting with https://', 'referral-codes' ) ),
			'duplicate' => array( 'err', __( 'That code is already listed.', 'referral-codes' ) ),
			'limit'     => array( 'err', __( 'You have submitted a lot of codes today. Please try again tomorrow.', 'referral-codes' ) ),
		);
		$key = sanitize_key( $_GET['rch_msg'] );
		if ( isset( $map[ $key ] ) ) {
			$msg = '<p class="rch-msg rch-' . $map[ $key ][0] . '" role="' . ( 'ok' === $map[ $key ][0] ? 'status' : 'alert' ) . '">' . esc_html( $map[ $key ][1] ) . '</p>';
		}
	}
	ob_start();
	?>
	<form class="rch-form" id="rch-form-<?php echo (int) $post_id; ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php echo $msg; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>
		<input type="hidden" name="action" value="rch_submit">
		<input type="hidden" name="brand_id" value="<?php echo (int) $post_id; ?>">
		<input type="hidden" name="return" value="<?php echo esc_url( $return_url ); ?>">
		<input type="hidden" name="t" value="<?php echo (int) time(); ?>">
		<div class="rch-hp" aria-hidden="true"><label>Leave empty<input type="text" name="rch_website_hp" tabindex="-1" autocomplete="off"></label></div>
		<p><label><?php /* translators: %s: brand */ echo esc_html( sprintf( __( 'Your %s referral code', 'referral-codes' ), $name ) ); ?>
			<input type="text" name="code" maxlength="64" placeholder="<?php esc_attr_e( 'e.g. JOHN123', 'referral-codes' ); ?>"></label></p>
		<p><label><?php esc_html_e( 'or referral link', 'referral-codes' ); ?>
			<input type="url" name="link" maxlength="500" placeholder="https://"></label></p>
		<p><label><?php esc_html_e( 'Note (optional)', 'referral-codes' ); ?>
			<input type="text" name="note" maxlength="200" placeholder="<?php esc_attr_e( 'Anything people should know', 'referral-codes' ); ?>"></label></p>
		<p><button type="submit" class="rch-btn"><?php esc_html_e( 'Submit code', 'referral-codes' ); ?></button></p>
	</form>
	<?php
	return ob_get_clean();
}

/** Full brand page: codes on top, your description, submit form, FAQ, related brands. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || ! is_singular( 'rch_brand' ) || ! is_main_query() || get_the_ID() !== get_queried_object_id()
		|| doing_action( 'wp_head' ) || doing_filter( 'get_the_excerpt' ) ) {
		return $content;
	}
	$id    = get_the_ID();
	$name  = rch_name( $id );
	$s     = rch_settings();
	$count = rch_count_codes( $id );

	$html  = '<div class="rch">';
	$html .= '<p class="rch-small">' . sprintf(
		/* translators: 1: date, 2: number of codes */
		esc_html( _n( 'Updated %1$s · %2$d code', 'Updated %1$s · %2$d codes', $count, 'referral-codes' ) ),
		'<time datetime="' . esc_attr( get_the_modified_date( 'c', $id ) ) . '">' . esc_html( get_the_modified_date( '', $id ) ) . '</time>',
		$count
	) . '</p>';
	$html .= rch_render_codes( $id );
	$html .= '</div>';

	$html .= $content;

	$website = get_post_meta( $id, '_rch_website', true );
	if ( $website ) {
		$html .= '<p class="rch-small">' . esc_html__( 'Official site:', 'referral-codes' ) . ' <a href="' . esc_url( $website ) . '" target="_blank" rel="nofollow noopener">' . esc_html( wp_parse_url( $website, PHP_URL_HOST ) ) . '</a></p>';
	}

	$html .= '<div class="rch">';
	/* translators: %s: brand */
	$html .= '<h2>' . esc_html( sprintf( __( 'Share your %s referral code', 'referral-codes' ), $name ) ) . '</h2>';
	$html .= rch_render_form( $id, get_permalink( $id ) );

	if ( $s['show_faq'] ) {
		/* translators: %s: brand */
		$html .= '<h2>' . esc_html( sprintf( __( '%s referral code FAQ', 'referral-codes' ), $name ) ) . '</h2>';
		foreach ( rch_faqs( $id ) as $f ) {
			$html .= '<h3>' . esc_html( $f[0] ) . '</h3><p>' . esc_html( $f[1] ) . '</p>';
		}
	}

	$terms = wp_get_post_terms( $id, 'rch_category', array( 'fields' => 'ids' ) );
	if ( $terms && ! is_wp_error( $terms ) ) {
		$related = get_posts( array(
			'post_type'      => 'rch_brand',
			'posts_per_page' => 6,
			'post__not_in'   => array( $id ),
			'tax_query'      => array( array( 'taxonomy' => 'rch_category', 'terms' => $terms ) ),
		) );
		if ( $related ) {
			$html .= '<h2>' . esc_html__( 'More referral codes', 'referral-codes' ) . '</h2>' . rch_render_grid( $related );
		}
	}
	$html .= '<p class="rch-small rch-disclosure">' . esc_html__( 'Codes marked "Featured" belong to the site owner, who may earn a reward when you use them. Other codes are shared by visitors.', 'referral-codes' ) . '</p>';
	$html .= '</div>';
	return $html;
}, 20 );

/** The on-page heading (H1) becomes e.g. "Revolut Referral Code". Menus, admin and <title> are untouched. */
add_filter( 'the_title', function ( $title, $id = 0 ) {
	if ( is_admin() || ! $id || ! is_singular( 'rch_brand' ) || (int) $id !== get_queried_object_id()
		|| doing_action( 'wp_head' ) || doing_filter( 'wp_nav_menu_objects' ) || doing_filter( 'document_title_parts' ) ) {
		return $title;
	}
	return esc_html( rch_heading( $id ) );
}, 10, 2 );

function rch_render_grid( $posts ) {
	$html = '<ul class="rch-grid">';
	foreach ( $posts as $p ) {
		$bonus = get_post_meta( $p->ID, '_rch_bonus', true );
		$n     = rch_count_codes( $p->ID );
		$html .= '<li><a class="rch-tile" href="' . esc_url( get_permalink( $p ) ) . '">'
			/* translators: %s: brand */
			. '<strong>' . esc_html( sprintf( __( '%s referral code', 'referral-codes' ), rch_name( $p->ID ) ) ) . '</strong>'
			. ( $bonus ? '<span class="rch-bonus">' . esc_html( $bonus ) . '</span>' : '' )
			/* translators: %d: number of codes */
			. '<span class="rch-small">' . esc_html( sprintf( _n( '%d code', '%d codes', $n, 'referral-codes' ), $n ) ) . '</span>'
			. '</a></li>';
	}
	return $html . '</ul>';
}

/* ---------------- Shortcodes ---------------- */

add_shortcode( 'referral_brands', function ( $atts ) {
	$atts = shortcode_atts( array( 'category' => '', 'limit' => 100 ), $atts );
	$args = array( 'post_type' => 'rch_brand', 'posts_per_page' => (int) $atts['limit'], 'orderby' => 'title', 'order' => 'ASC' );
	if ( $atts['category'] ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'rch_category', 'field' => 'slug', 'terms' => array_map( 'trim', explode( ',', $atts['category'] ) ) ) );
	}
	rch_enqueue_assets();
	$posts = get_posts( $args );
	return $posts ? '<div class="rch">' . rch_render_grid( $posts ) . '</div>' : '';
} );

add_shortcode( 'referral_codes', function ( $atts ) {
	$atts  = shortcode_atts( array( 'brand' => '', 'form' => 'yes' ), $atts );
	$brand = get_page_by_path( sanitize_title( $atts['brand'] ), OBJECT, 'rch_brand' );
	if ( ! $brand ) {
		return current_user_can( 'edit_posts' ) ? '<p><em>[referral_codes]: brand "' . esc_html( $atts['brand'] ) . '" not found.</em></p>' : '';
	}
	rch_enqueue_assets();
	$html = '<div class="rch">' . rch_render_codes( $brand->ID );
	if ( 'no' !== $atts['form'] ) {
		$html .= rch_render_form( $brand->ID, get_permalink() );
	}
	return $html . '</div>';
} );

/* ---------------- Visitor submissions ---------------- */

add_action( 'admin_post_nopriv_rch_submit', 'rch_handle_submit' );
add_action( 'admin_post_rch_submit', 'rch_handle_submit' );

function rch_handle_submit() {
	$brand_id = absint( $_POST['brand_id'] ?? 0 );
	$return   = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['return'] ?? '' ) ), home_url( '/' ) );
	$back     = function ( $msg ) use ( $return, $brand_id ) {
		wp_safe_redirect( add_query_arg( array( 'rch_msg' => $msg, 'rch_for' => $brand_id ), $return ) . '#rch-form-' . $brand_id );
		exit;
	};

	// Bots: filled the hidden field, or submitted faster than a human could.
	if ( ! empty( $_POST['rch_website_hp'] ) || ( time() - absint( $_POST['t'] ?? 0 ) ) < 3 ) {
		$back( 'ok' );
	}
	if ( 'rch_brand' !== get_post_type( $brand_id ) || 'publish' !== get_post_status( $brand_id ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}

	$valid = rch_validate_code_input( wp_unslash( $_POST['code'] ?? '' ), wp_unslash( $_POST['link'] ?? '' ) );
	if ( is_wp_error( $valid ) ) {
		$back( $valid->get_error_code() );
	}
	list( $code, $link ) = $valid;

	$s       = rch_settings();
	$ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip_hash = hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	$rl_key  = 'rch_rl_' . substr( $ip_hash, 0, 32 );
	$count   = (int) get_transient( $rl_key );
	if ( $count >= (int) $s['daily_limit'] && ! current_user_can( 'edit_posts' ) ) {
		$back( 'limit' );
	}
	if ( rch_is_duplicate( $brand_id, $code, $link ) ) {
		$back( 'duplicate' );
	}

	$status = $s['moderate'] && ! current_user_can( 'edit_posts' ) ? 'pending' : 'publish';
	rch_insert_code( $brand_id, $code, $link, sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) ), false, $status, $ip_hash );
	set_transient( $rl_key, $count + 1, DAY_IN_SECONDS );
	do_action( 'rch_code_submitted', $brand_id, $code, $link, $status );
	$back( 'publish' === $status ? 'ok' : 'pending' );
}
