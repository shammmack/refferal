<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ *
 * Brand edit screen: bonus, website and YOUR codes (pinned to the top)
 * ------------------------------------------------------------------ */

add_action( 'add_meta_boxes_rch_brand', function () {
	add_meta_box( 'rch_details', __( 'Referral details & your codes', 'referral-codes' ), 'rch_render_meta_box', 'rch_brand', 'normal', 'high' );
} );

function rch_render_meta_box( $post ) {
	wp_nonce_field( 'rch_save_brand', 'rch_nonce' );
	$bonus   = get_post_meta( $post->ID, '_rch_bonus', true );
	$website = get_post_meta( $post->ID, '_rch_website', true );
	$codes   = array_filter( rch_get_codes( $post->ID ), function ( $c ) {
		return (int) $c->is_owner === 1;
	} );
	?>
	<p>
		<label for="rch_bonus"><strong><?php esc_html_e( 'Bonus headline', 'referral-codes' ); ?></strong></label><br>
		<input type="text" id="rch_bonus" name="rch_bonus" class="widefat" maxlength="120" value="<?php echo esc_attr( $bonus ); ?>" placeholder="<?php esc_attr_e( 'e.g. Get a free share worth up to £100', 'referral-codes' ); ?>">
		<span class="description"><?php esc_html_e( 'Shown in the heading and in search results. Keep it accurate.', 'referral-codes' ); ?></span>
	</p>
	<p>
		<label for="rch_website"><strong><?php esc_html_e( 'Official website', 'referral-codes' ); ?></strong></label><br>
		<input type="url" id="rch_website" name="rch_website" class="widefat" value="<?php echo esc_attr( $website ); ?>" placeholder="https://">
	</p>

	<h4><?php esc_html_e( 'Your codes (always shown first, marked "Featured")', 'referral-codes' ); ?></h4>
	<?php if ( $codes ) : ?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Code', 'referral-codes' ); ?></th><th><?php esc_html_e( 'Link', 'referral-codes' ); ?></th><th><?php esc_html_e( 'Note', 'referral-codes' ); ?></th><th><?php esc_html_e( 'Remove', 'referral-codes' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $codes as $c ) : ?>
				<tr>
					<td><code><?php echo esc_html( $c->code ); ?></code></td>
					<td><?php echo $c->link ? '<a href="' . esc_url( $c->link ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( $c->link, PHP_URL_HOST ) ) . '</a>' : '—'; ?></td>
					<td><?php echo esc_html( $c->note ); ?></td>
					<td><input type="checkbox" name="rch_remove[]" value="<?php echo (int) $c->id; ?>"></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<p><strong><?php esc_html_e( 'Add one of your codes', 'referral-codes' ); ?></strong></p>
	<p style="display:flex;gap:8px;flex-wrap:wrap">
		<input type="text" name="rch_new_code" placeholder="<?php esc_attr_e( 'Code', 'referral-codes' ); ?>" maxlength="64">
		<input type="url" name="rch_new_link" placeholder="<?php esc_attr_e( 'Referral link (optional)', 'referral-codes' ); ?>" style="flex:1;min-width:220px">
		<input type="text" name="rch_new_note" placeholder="<?php esc_attr_e( 'Note (optional)', 'referral-codes' ); ?>" maxlength="200" style="flex:1;min-width:180px">
	</p>
	<p class="description"><?php esc_html_e( 'Saved when you click Update / Publish. The main text editor above is the page description: aim for 300+ unique words, as it matters most for SEO.', 'referral-codes' ); ?></p>
	<?php
}

add_action( 'save_post_rch_brand', function ( $post_id ) {
	if ( ! isset( $_POST['rch_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rch_nonce'] ), 'rch_save_brand' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, '_rch_bonus', sanitize_text_field( wp_unslash( $_POST['rch_bonus'] ?? '' ) ) );
	update_post_meta( $post_id, '_rch_website', esc_url_raw( wp_unslash( $_POST['rch_website'] ?? '' ) ) );

	global $wpdb;
	foreach ( array_map( 'absint', (array) ( $_POST['rch_remove'] ?? array() ) ) as $id ) {
		$wpdb->delete( rch_table(), array( 'id' => $id, 'brand_id' => $post_id, 'is_owner' => 1 ) );
	}

	$code = wp_unslash( $_POST['rch_new_code'] ?? '' );
	$link = wp_unslash( $_POST['rch_new_link'] ?? '' );
	if ( '' !== trim( $code ) || '' !== trim( $link ) ) {
		$valid = rch_validate_code_input( $code, $link );
		if ( is_wp_error( $valid ) ) {
			set_transient( 'rch_notice_' . get_current_user_id(), $valid->get_error_message(), 60 );
		} elseif ( rch_is_duplicate( $post_id, $valid[0], $valid[1] ) ) {
			set_transient( 'rch_notice_' . get_current_user_id(), __( 'That code is already listed for this brand.', 'referral-codes' ), 60 );
		} else {
			rch_insert_code( $post_id, $valid[0], $valid[1], sanitize_text_field( wp_unslash( $_POST['rch_new_note'] ?? '' ) ), true );
		}
	}
} );

add_action( 'admin_notices', function () {
	$key = 'rch_notice_' . get_current_user_id();
	$msg = get_transient( $key );
	if ( $msg ) {
		delete_transient( $key );
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Your code was not added:', 'referral-codes' ) . ' ' . esc_html( $msg ) . '</p></div>';
	}
} );

// "Codes" column in the brand list.
add_filter( 'manage_rch_brand_posts_columns', function ( $cols ) {
	$cols['rch_codes'] = __( 'Codes', 'referral-codes' );
	return $cols;
} );
add_action( 'manage_rch_brand_posts_custom_column', function ( $col, $post_id ) {
	if ( 'rch_codes' === $col ) {
		echo (int) rch_count_codes( $post_id );
	}
}, 10, 2 );

/* ------------------------------------------------------------------ *
 * Submitted codes (moderation) + Settings pages
 * ------------------------------------------------------------------ */

add_action( 'admin_menu', function () {
	global $wpdb;
	$pending = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . rch_table() . " WHERE status = 'pending'" );
	$badge   = $pending ? ' <span class="awaiting-mod">' . $pending . '</span>' : '';
	add_submenu_page( 'edit.php?post_type=rch_brand', __( 'Submitted codes', 'referral-codes' ), __( 'Submitted codes', 'referral-codes' ) . $badge, 'edit_posts', 'rch-codes', 'rch_render_codes_page' );
	add_submenu_page( 'edit.php?post_type=rch_brand', __( 'Referral Codes settings', 'referral-codes' ), __( 'Settings', 'referral-codes' ), 'manage_options', 'rch-settings', 'rch_render_settings_page' );
} );

function rch_render_codes_page() {
	global $wpdb;
	$table  = rch_table();
	$status = ( isset( $_GET['status'] ) && 'pending' === $_GET['status'] ) ? 'pending' : 'publish';
	$paged  = max( 1, absint( $_GET['paged'] ?? 1 ) );
	$per    = 50;
	$total  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE is_owner = 0 AND status = %s", $status ) );
	$rows   = $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM $table WHERE is_owner = 0 AND status = %s ORDER BY created_at DESC LIMIT %d OFFSET %d",
		$status, $per, ( $paged - 1 ) * $per
	) );
	$base   = admin_url( 'edit.php?post_type=rch_brand&page=rch-codes' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Codes submitted by visitors', 'referral-codes' ); ?></h1>
		<ul class="subsubsub">
			<li><a href="<?php echo esc_url( $base ); ?>" <?php echo 'publish' === $status ? 'class="current"' : ''; ?>><?php esc_html_e( 'Live', 'referral-codes' ); ?></a> |</li>
			<li><a href="<?php echo esc_url( add_query_arg( 'status', 'pending', $base ) ); ?>" <?php echo 'pending' === $status ? 'class="current"' : ''; ?>><?php esc_html_e( 'Awaiting approval', 'referral-codes' ); ?></a></li>
		</ul>
		<table class="widefat striped" style="margin-top:12px">
			<thead><tr>
				<th><?php esc_html_e( 'Brand', 'referral-codes' ); ?></th><th><?php esc_html_e( 'Code / link', 'referral-codes' ); ?></th>
				<th><?php esc_html_e( 'Note', 'referral-codes' ); ?></th><th><?php esc_html_e( 'Submitted', 'referral-codes' ); ?></th><th></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'Nothing here.', 'referral-codes' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( get_permalink( $r->brand_id ) ); ?>"><?php echo esc_html( get_the_title( $r->brand_id ) ); ?></a></td>
					<td><code><?php echo esc_html( $r->code ); ?></code> <?php echo $r->link ? '<a href="' . esc_url( $r->link ) . '" rel="nofollow noopener" target="_blank">' . esc_html( $r->link ) . '</a>' : ''; ?></td>
					<td><?php echo esc_html( $r->note ); ?></td>
					<td><?php echo esc_html( get_date_from_gmt( $r->created_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></td>
					<td style="white-space:nowrap">
						<?php if ( 'pending' === $status ) : ?>
							<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rch_moderate&do=approve&id=' . $r->id ), 'rch_moderate_' . $r->id ) ); ?>"><?php esc_html_e( 'Approve', 'referral-codes' ); ?></a>
						<?php endif; ?>
						<a class="button" style="color:#b32d2e" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rch_moderate&do=delete&id=' . $r->id ), 'rch_moderate_' . $r->id ) ); ?>"><?php esc_html_e( 'Delete', 'referral-codes' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( paginate_links( array(
			'base'    => add_query_arg( 'paged', '%#%' ),
			'format'  => '',
			'current' => $paged,
			'total'   => max( 1, (int) ceil( $total / $per ) ),
		) ) ?? '' ) . '</div></div>';
		?>
	</div>
	<?php
}

add_action( 'admin_post_rch_moderate', function () {
	$id = absint( $_GET['id'] ?? 0 );
	if ( ! current_user_can( 'edit_posts' ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'rch_moderate_' . $id ) ) {
		wp_die( esc_html__( 'Not allowed.', 'referral-codes' ) );
	}
	global $wpdb;
	$brand_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT brand_id FROM ' . rch_table() . ' WHERE id = %d', $id ) );
	if ( 'approve' === ( $_GET['do'] ?? '' ) ) {
		$wpdb->update( rch_table(), array( 'status' => 'publish' ), array( 'id' => $id ) );
		rch_touch_brand( $brand_id );
	} else {
		$wpdb->delete( rch_table(), array( 'id' => $id ) );
		clean_post_cache( $brand_id );
	}
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=rch_brand&page=rch-codes' ) );
	exit;
} );

add_action( 'admin_init', function () {
	register_setting( 'rch_settings', 'rch_settings', array(
		'sanitize_callback' => function ( $in ) {
			$old = rch_settings();
			$out = array(
				'base_slug'           => sanitize_title( $in['base_slug'] ?? '' ) ?: 'referral-codes',
				'heading_format'      => sanitize_text_field( $in['heading_format'] ?? '' ) ?: '%brand% Referral Code',
				'moderate'            => empty( $in['moderate'] ) ? 0 : 1,
				'daily_limit'         => max( 1, min( 100, absint( $in['daily_limit'] ?? 5 ) ) ),
				'show_faq'            => empty( $in['show_faq'] ) ? 0 : 1,
				'delete_on_uninstall' => empty( $in['delete_on_uninstall'] ) ? 0 : 1,
			);
			if ( $out['base_slug'] !== $old['base_slug'] ) {
				update_option( 'rch_flush_rewrite', 1 );
			}
			return $out;
		},
	) );
	if ( get_option( 'rch_flush_rewrite' ) ) {
		delete_option( 'rch_flush_rewrite' );
		flush_rewrite_rules();
	}
} );

function rch_render_settings_page() {
	$s = rch_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Referral Codes settings', 'referral-codes' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'rch_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><label for="rch_base"><?php esc_html_e( 'URL base', 'referral-codes' ); ?></label></th>
					<td><code><?php echo esc_html( home_url( '/' ) ); ?></code><input id="rch_base" name="rch_settings[base_slug]" value="<?php echo esc_attr( $s['base_slug'] ); ?>"><code>/revolut/</code>
					<p class="description"><?php esc_html_e( 'Pick this before launch. Changing it later changes every URL (bad for SEO).', 'referral-codes' ); ?></p></td></tr>
				<tr><th><label for="rch_h"><?php esc_html_e( 'Page heading format', 'referral-codes' ); ?></label></th>
					<td><input id="rch_h" class="regular-text" name="rch_settings[heading_format]" value="<?php echo esc_attr( $s['heading_format'] ); ?>">
					<p class="description"><?php esc_html_e( 'Placeholders: %brand%, %bonus%, %month%, %year%. Used for the on-page heading and, when no SEO plugin is active, the browser title.', 'referral-codes' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Visitor submissions', 'referral-codes' ); ?></th>
					<td><label><input type="checkbox" name="rch_settings[moderate]" value="1" <?php checked( $s['moderate'] ); ?>> <?php esc_html_e( 'Hold new visitor codes for my approval', 'referral-codes' ); ?></label><br>
					<label><?php esc_html_e( 'Max submissions per visitor per day', 'referral-codes' ); ?> <input type="number" min="1" max="100" name="rch_settings[daily_limit]" value="<?php echo (int) $s['daily_limit']; ?>" style="width:70px"></label></td></tr>
				<tr><th><?php esc_html_e( 'FAQ section', 'referral-codes' ); ?></th>
					<td><label><input type="checkbox" name="rch_settings[show_faq]" value="1" <?php checked( $s['show_faq'] ); ?>> <?php esc_html_e( 'Show an FAQ with FAQ schema on each brand page', 'referral-codes' ); ?></label></td></tr>
				<tr><th><?php esc_html_e( 'Uninstall', 'referral-codes' ); ?></th>
					<td><label><input type="checkbox" name="rch_settings[delete_on_uninstall]" value="1" <?php checked( $s['delete_on_uninstall'] ); ?>> <?php esc_html_e( 'Delete all codes and settings when the plugin is deleted (brand pages are kept)', 'referral-codes' ); ?></label></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2><?php esc_html_e( 'Shortcodes', 'referral-codes' ); ?></h2>
		<p><code>[referral_brands]</code> <?php esc_html_e( 'grid of all brands (add category="banking" to filter).', 'referral-codes' ); ?><br>
		<code>[referral_codes brand="revolut"]</code> <?php esc_html_e( 'codes list and submit form for one brand, inside any page or post.', 'referral-codes' ); ?></p>
	</div>
	<?php
}
