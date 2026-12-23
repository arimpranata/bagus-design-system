<?php
/**
 * Admin: menu, form editor, request list (status, filters, CSV) and request view.
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Booking Forms', 'bagus-forms' ), __( 'Booking Forms', 'bagus-forms' ), BAGUS_FORMS_CAP, 'bagus-forms', '__return_null', 'dashicons-calendar-alt', 26 );
		add_submenu_page( 'bagus-forms', __( 'Settings', 'bagus-forms' ), __( 'Settings', 'bagus-forms' ), 'manage_options', 'bagus-forms-settings', 'bagus_forms_settings_page' );
		remove_submenu_page( 'bagus-forms', 'bagus-forms' );
	},
	9
);

/** Unread badge on the menu. */
add_action(
	'admin_menu',
	function () {
		global $menu;
		$new = (int) ( new WP_Query( array( 'post_type' => 'bagus_entry', 'post_status' => 'publish', 'meta_key' => '_bf_status', 'meta_value' => 'new', 'fields' => 'ids', 'posts_per_page' => 1, 'no_found_rows' => false ) ) )->found_posts; // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( ! $new ) {
			return;
		}
		foreach ( (array) $menu as $i => $m ) {
			if ( isset( $m[2] ) && 'bagus-forms' === $m[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod">' . $new . '</span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	},
	99
);

/* ---------------------------------------------------------------- Settings */

function bagus_forms_settings_page() {
	if ( isset( $_POST['bagus_forms'] ) && check_admin_referer( 'bagus_forms_settings' ) ) {
		$in = wp_unslash( $_POST['bagus_forms'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		update_option(
			'bagus_forms',
			array(
				'email'     => implode( ', ', array_filter( array_map( 'sanitize_email', explode( ',', (string) ( $in['email'] ?? '' ) ) ) ) ),
				'retention' => max( 1, min( 120, (int) ( $in['retention'] ?? 24 ) ) ),
				'reply'     => empty( $in['reply'] ) ? 0 : 1,
				'prefix'    => strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $in['prefix'] ?? '' ) ), 0, 6 ) ),
				'from'      => sanitize_email( (string) ( $in['from'] ?? '' ) ),
			),
			false
		);
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Saved.', 'bagus-forms' ) . '</p></div>';
	}
	if ( isset( $_POST['bagus_forms_test'] ) && check_admin_referer( 'bagus_forms_settings' ) ) {
		$to = bagus_forms_option( 'email' ) ? bagus_forms_option( 'email' ) : get_option( 'admin_email' );
		$r  = bagus_forms_send( $to, '[' . get_bloginfo( 'name' ) . '] Booking Forms test e-mail', "This is a test from Bagus Booking Forms.\nIf you can read this, requests will reach this address.\n\nSent from: " . home_url( '/' ), wp_get_current_user()->user_email );
		echo '<div class="notice notice-' . ( $r['ok'] ? 'success' : 'error' ) . '"><p>' . esc_html( $r['ok'] ? sprintf( 'Test e-mail sent to %1$s (via %2$s). Check the inbox and spam folder.', $to, $r['via'] ) : sprintf( 'Test e-mail to %1$s failed: %2$s. Install an SMTP plugin (e.g. WP Mail SMTP) with the hosting e-mail account.', $to, $r['error'] ) ) . '</p></div>';
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Booking Forms — Settings', 'bagus-forms' ); ?></h1>
		<form method="post">
			<?php wp_nonce_field( 'bagus_forms_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><label for="bf-email"><?php esc_html_e( 'Send requests to', 'bagus-forms' ); ?></label></th><td><input id="bf-email" class="regular-text" name="bagus_forms[email]" value="<?php echo esc_attr( bagus_forms_option( 'email' ) ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"><p class="description"><?php esc_html_e( 'One or more e-mails, comma separated. A form can override this.', 'bagus-forms' ); ?></p></td></tr>
				<tr><th><label for="bf-from"><?php esc_html_e( 'Send from (From e-mail)', 'bagus-forms' ); ?></label></th><td><input id="bf-from" class="regular-text" name="bagus_forms[from]" value="<?php echo esc_attr( bagus_forms_option( 'from' ) ); ?>" placeholder="<?php echo esc_attr( bagus_forms_from() ); ?>"><p class="description"><?php esc_html_e( 'An address on this website’s own domain (e.g. reservation@…) so mail is not marked as spam. Replies go to the guest / to your team automatically.', 'bagus-forms' ); ?></p></td></tr>
				<tr><th><label for="bf-prefix"><?php esc_html_e( 'Request number prefix', 'bagus-forms' ); ?></label></th><td><input id="bf-prefix" name="bagus_forms[prefix]" value="<?php echo esc_attr( bagus_forms_option( 'prefix' ) ); ?>" size="8" placeholder="BJ"></td></tr>
				<tr><th><?php esc_html_e( 'Guest confirmation', 'bagus-forms' ); ?></th><td><label><input type="checkbox" name="bagus_forms[reply]" value="1" <?php checked( bagus_forms_option( 'reply' ) ); ?>> <?php esc_html_e( 'E-mail the guest a copy with the request number', 'bagus-forms' ); ?></label></td></tr>
				<tr><th><label for="bf-ret"><?php esc_html_e( 'Keep requests for', 'bagus-forms' ); ?></label></th><td><input id="bf-ret" type="number" min="1" max="120" name="bagus_forms[retention]" value="<?php echo esc_attr( (string) bagus_forms_option( 'retention' ) ); ?>" class="small-text"> <?php esc_html_e( 'months, then delete automatically (UU PDP retention).', 'bagus-forms' ); ?></td></tr>
			</table>
			<?php submit_button(); ?>
			<p><button class="button" name="bagus_forms_test" value="1"><?php esc_html_e( 'Send a test e-mail', 'bagus-forms' ); ?></button></p>
		</form>
		<?php bagus_forms_stock_settings(); ?>
		<h2><?php esc_html_e( 'How to use', 'bagus-forms' ); ?></h2>
		<p><?php esc_html_e( 'Put a form on any page with a Shortcode block:', 'bagus-forms' ); ?> <code>[bagus_form id="123"]</code> <?php esc_html_e( 'or a built-in template:', 'bagus-forms' ); ?> <code>[bagus_form template="retreat"]</code> <code>wedding</code> <code>meeting</code> <code>event</code> <code>stay</code>.</p>
		<p><?php esc_html_e( 'The Bagus migration plugin turns old Elementor forms into Booking Forms automatically, with the same fields.', 'bagus-forms' ); ?></p>
	</div>
	<?php
}

/* ------------------------------------------------------------- Form editor */

add_action(
	'add_meta_boxes_bagus_form',
	function ( $post ) {
		add_meta_box( 'bf-fields', __( 'Fields', 'bagus-forms' ), 'bagus_forms_fields_box', 'bagus_form', 'normal', 'high' );
		add_meta_box( 'bf-use', __( 'Use this form', 'bagus-forms' ), function ( $post ) {
			echo '<p>' . esc_html__( 'Paste in a Shortcode block:', 'bagus-forms' ) . '</p><input type="text" readonly class="widefat code" onclick="this.select()" value="' . esc_attr( '[bagus_form id="' . $post->ID . '"]' ) . '">';
		}, 'bagus_form', 'side' );
	}
);

function bagus_forms_fields_box( $post ) {
	wp_nonce_field( 'bf_save', '_bf_nonce' );
	$fields = json_decode( (string) get_post_meta( $post->ID, '_bf_fields', true ), true );
	$text   = is_array( $fields ) ? bagus_forms_fields_to_text( $fields ) : '';
	$tpl    = isset( $_GET['bf_tpl'] ) ? bagus_forms_template( sanitize_key( $_GET['bf_tpl'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $text && $tpl ) {
		$text = bagus_forms_fields_to_text( $tpl['fields'] );
	}
	?>
	<p><?php esc_html_e( 'One field per line:', 'bagus-forms' ); ?> <code>type* | Label | width | option 1; option 2</code> — <?php esc_html_e( '* = required, width = 25, 33, 50 or 100.', 'bagus-forms' ); ?><br>
	<?php esc_html_e( 'Types:', 'bagus-forms' ); ?> <code><?php echo esc_html( implode( ', ', bagus_forms_types() ) ); ?></code>. <?php esc_html_e( 'A "heading" starts a new step or a sub-title.', 'bagus-forms' ); ?></p>
	<textarea name="bf_fields" class="widefat code" rows="22"><?php echo esc_textarea( $text ); ?></textarea>
	<p><label><?php esc_html_e( 'Button text', 'bagus-forms' ); ?><br><input class="regular-text" name="bf_button" value="<?php echo esc_attr( get_post_meta( $post->ID, '_bf_button', true ) ?: ( $tpl['button'] ?? '' ) ); ?>" placeholder="Send Request"></label></p>
	<p><label><?php esc_html_e( 'Send requests to (optional)', 'bagus-forms' ); ?><br><input class="regular-text" name="bf_email" value="<?php echo esc_attr( get_post_meta( $post->ID, '_bf_email', true ) ); ?>" placeholder="<?php echo esc_attr( bagus_forms_option( 'email' ) ?: get_option( 'admin_email' ) ); ?>"></label></p>
	<p><label><?php esc_html_e( 'Thank-you text (optional)', 'bagus-forms' ); ?><br><input class="large-text" name="bf_success" value="<?php echo esc_attr( get_post_meta( $post->ID, '_bf_success', true ) ); ?>"></label></p>
	<?php
}

add_action(
	'save_post_bagus_form',
	function ( $id ) {
		if ( ! isset( $_POST['_bf_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_bf_nonce'] ) ), 'bf_save' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		update_post_meta( $id, '_bf_fields', wp_slash( wp_json_encode( bagus_forms_text_to_fields( wp_unslash( $_POST['bf_fields'] ?? '' ) ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		update_post_meta( $id, '_bf_button', sanitize_text_field( wp_unslash( $_POST['bf_button'] ?? '' ) ) );
		update_post_meta( $id, '_bf_email', implode( ', ', array_filter( array_map( 'sanitize_email', explode( ',', (string) wp_unslash( $_POST['bf_email'] ?? '' ) ) ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		update_post_meta( $id, '_bf_success', sanitize_text_field( wp_unslash( $_POST['bf_success'] ?? '' ) ) );
	}
);

/** "Add from template" links above the forms list. */
add_action(
	'admin_notices',
	function () {
		$s = get_current_screen();
		if ( ! $s || 'edit-bagus_form' !== $s->id ) {
			return;
		}
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Add from template:', 'bagus-forms' ) . '</strong> ';
		foreach ( bagus_forms_templates() as $slug => $t ) {
			echo '<a class="button" href="' . esc_url( admin_url( 'post-new.php?post_type=bagus_form&bf_tpl=' . $slug . '&post_title=' . rawurlencode( $t['title'] ) ) ) . '">' . esc_html( $t['title'] ) . '</a> ';
		}
		echo '</p></div>';
	}
);
add_filter(
	'default_title',
	function ( $title, $post ) {
		return 'bagus_form' === $post->post_type && isset( $_GET['post_title'] ) ? sanitize_text_field( wp_unslash( $_GET['post_title'] ) ) : $title; // phpcs:ignore WordPress.Security.NonceVerification
	},
	10,
	2
);

/* ------------------------------------------------------------ Request list */

add_filter(
	'manage_bagus_entry_posts_columns',
	function () {
		return array(
			'cb'        => '<input type="checkbox">',
			'title'     => __( 'Request', 'bagus-forms' ),
			'bf_ref'    => __( 'Number', 'bagus-forms' ),
			'bf_email'  => __( 'E-mail', 'bagus-forms' ),
			'bf_dates'  => __( 'Dates', 'bagus-forms' ),
			'bf_status' => __( 'Status', 'bagus-forms' ),
			'date'      => __( 'Received', 'bagus-forms' ),
		);
	}
);
add_action(
	'manage_bagus_entry_posts_custom_column',
	function ( $col, $id ) {
		switch ( $col ) {
			case 'bf_ref':
				echo '<code>' . esc_html( get_post_meta( $id, '_bf_ref', true ) ) . '</code>';
				break;
			case 'bf_email':
				$e = get_post_meta( $id, '_bf_email', true );
				echo '<a href="mailto:' . esc_attr( $e ) . '">' . esc_html( $e ) . '</a>';
				break;
			case 'bf_dates':
				$labels = (array) get_post_meta( $id, '_bf_labels', true );
				$d      = array();
				foreach ( (array) get_post_meta( $id, '_bf_values', true ) as $k => $v ) {
					if ( isset( $labels[ $k ] ) && 'date' === $labels[ $k ][1] ) {
						$d[] = wp_date( 'j M Y', strtotime( $v ) );
					}
				}
				echo esc_html( implode( ' – ', array_slice( $d, 0, 2 ) ) );
				break;
			case 'bf_status':
				$s = get_post_meta( $id, '_bf_status', true ) ?: 'new';
				echo '<span class="bf-badge bf-badge--' . esc_attr( $s ) . '">' . esc_html( bagus_forms_statuses()[ $s ] ?? $s ) . '</span>';
				break;
		}
	},
	10,
	2
);

/** Query part: everything but spam (also entries without a status). */
function bagus_forms_not_spam() {
	return array( 'relation' => 'OR', array( 'key' => '_bf_status', 'value' => 'spam', 'compare' => '!=' ), array( 'key' => '_bf_status', 'compare' => 'NOT EXISTS' ) );
}

/** Status + form filters and CSV export button. */
add_action(
	'restrict_manage_posts',
	function ( $type ) {
		if ( 'bagus_entry' !== $type ) {
			return;
		}
		$cur = isset( $_GET['bf_status'] ) ? sanitize_key( $_GET['bf_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<select name="bf_status"><option value="">' . esc_html__( 'All except spam', 'bagus-forms' ) . '</option>';
		foreach ( bagus_forms_statuses() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bagus_forms_csv' . ( $cur ? '&bf_status=' . $cur : '' ) ), 'bagus_forms_csv' ) ) . '">' . esc_html__( 'Export CSV', 'bagus-forms' ) . '</a>';
	}
);
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && 'bagus_entry' === $q->get( 'post_type' ) && ! empty( $_GET['bf_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$q->set( 'meta_query', array( array( 'key' => '_bf_status', 'value' => sanitize_key( $_GET['bf_status'] ) ) ) ); // phpcs:ignore
		}
		if ( is_admin() && $q->is_main_query() && 'bagus_entry' === $q->get( 'post_type' ) && empty( $_GET['bf_status'] ) && ! $q->is_search() ) { // phpcs:ignore WordPress.Security.NonceVerification
			$q->set( 'meta_query', array( bagus_forms_not_spam() ) ); // phpcs:ignore
		}
		if ( is_admin() && $q->is_main_query() && 'bagus_entry' === $q->get( 'post_type' ) && $q->is_search() ) {
			// Also search the e-mail and request number.
			$s = $q->get( 's' );
			$q->set( 's', '' );
			$q->set( 'meta_query', array( 'relation' => 'OR', array( 'key' => '_bf_email', 'value' => $s, 'compare' => 'LIKE' ), array( 'key' => '_bf_ref', 'value' => $s, 'compare' => 'LIKE' ), array( 'key' => '_bf_name', 'value' => $s, 'compare' => 'LIKE' ) ) ); // phpcs:ignore
		}
	}
);
add_filter( 'post_row_actions', fn( $a, $p ) => 'bagus_entry' === $p->post_type ? array_intersect_key( $a, array_flip( array( 'edit', 'trash' ) ) ) : $a, 10, 2 );

add_action(
	'admin_post_bagus_forms_csv',
	function () {
		if ( ! current_user_can( BAGUS_FORMS_CAP ) || ! check_admin_referer( 'bagus_forms_csv' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'bagus-forms' ) );
		}
		$args = array( 'post_type' => 'bagus_entry', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC' );
		if ( ! empty( $_GET['bf_status'] ) ) {
			$args['meta_query'] = array( array( 'key' => '_bf_status', 'value' => sanitize_key( $_GET['bf_status'] ) ) ); // phpcs:ignore
		} else {
			$args['meta_query'] = array( bagus_forms_not_spam() ); // phpcs:ignore
		}
		$rows = array();
		$cols = array();
		foreach ( get_posts( $args ) as $p ) {
			$labels = (array) get_post_meta( $p->ID, '_bf_labels', true );
			$row    = array(
				'Number'   => get_post_meta( $p->ID, '_bf_ref', true ),
				'Received' => $p->post_date,
				'Form'     => get_post_meta( $p->ID, '_bf_form_title', true ),
				'Status'   => get_post_meta( $p->ID, '_bf_status', true ),
				'Name'     => get_post_meta( $p->ID, '_bf_name', true ),
				'E-mail'   => get_post_meta( $p->ID, '_bf_email', true ),
			);
			foreach ( (array) get_post_meta( $p->ID, '_bf_values', true ) as $k => $v ) {
				$label         = $labels[ $k ][0] ?? $k;
				$row[ $label ] = is_array( $v ) ? implode( ', ', $v ) : $v;
			}
			$c                = (array) get_post_meta( $p->ID, '_bf_consent', true );
			$row['Consent']   = implode( ' ', (array) ( $c['purposes'] ?? array() ) ) . ' (' . ( $c['version'] ?? '' ) . ', ' . ( $c['time'] ?? '' ) . ')';
			$cols             = array_unique( array_merge( $cols, array_keys( $row ) ) );
			$rows[]           = $row;
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=booking-requests-' . wp_date( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions — Excel UTF-8.
		fputcsv( $out, $cols );
		foreach ( $rows as $r ) {
			$line = array();
			foreach ( $cols as $c ) {
				$v      = (string) ( $r[ $c ] ?? '' );
				$line[] = preg_match( '/^[=+\-@]/', $v ) ? "'" . $v : $v; // No spreadsheet formulas.
			}
			fputcsv( $out, $line );
		}
		exit;
	}
);

/* ------------------------------------------------------------ Request view */

add_action(
	'add_meta_boxes_bagus_entry',
	function () {
		remove_meta_box( 'submitdiv', 'bagus_entry', 'side' );
		add_meta_box( 'bf-entry', __( 'Request details', 'bagus-forms' ), 'bagus_forms_entry_box', 'bagus_entry', 'normal', 'high' );
		add_meta_box( 'bf-entry-status', __( 'Status', 'bagus-forms' ), 'bagus_forms_entry_status_box', 'bagus_entry', 'side', 'high' );
	}
);

function bagus_forms_entry_box( $post ) {
	$labels = (array) get_post_meta( $post->ID, '_bf_labels', true );
	$values = (array) get_post_meta( $post->ID, '_bf_values', true );
	$c      = (array) get_post_meta( $post->ID, '_bf_consent', true );
	echo '<table class="widefat striped bf-entry"><tbody>';
	printf( '<tr><th>%s</th><td><code>%s</code></td></tr>', esc_html__( 'Request number', 'bagus-forms' ), esc_html( get_post_meta( $post->ID, '_bf_ref', true ) ) );
	printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html__( 'Form', 'bagus-forms' ), esc_html( get_post_meta( $post->ID, '_bf_form_title', true ) ) );
	foreach ( $labels as $id => $l ) {
		if ( 'heading' === $l[1] ) {
			printf( '<tr><th colspan="2"><strong>%s</strong></th></tr>', esc_html( $l[0] ) );
			continue;
		}
		if ( ! isset( $values[ $id ] ) ) {
			continue;
		}
		$v = is_array( $values[ $id ] ) ? implode( ', ', $values[ $id ] ) : $values[ $id ];
		if ( 'email' === $l[1] ) {
			$v = '<a href="mailto:' . esc_attr( $v ) . '">' . esc_html( $v ) . '</a>';
		} elseif ( 'tel' === $l[1] ) {
			$v = '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $v ) ) . '">' . esc_html( $v ) . '</a>';
		} elseif ( 'date' === $l[1] ) {
			$v = esc_html( wp_date( 'l, j F Y', strtotime( $v ) ) );
		} else {
			$v = nl2br( esc_html( $v ) );
		}
		printf( '<tr><th style="width:38%%">%s%s</th><td>%s</td></tr>', esc_html( $l[0] ), ! empty( $l[2] ) ? ' <span title="' . esc_attr__( 'Health / diet data — sensitive (UU PDP Art. 4)', 'bagus-forms' ) . '">🔒</span>' : '', $v ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	printf( '<tr><th>%s</th><td><a href="%2$s" target="_blank" rel="noopener">%2$s</a></td></tr>', esc_html__( 'Sent from', 'bagus-forms' ), esc_url( get_post_meta( $post->ID, '_bf_page', true ) ) );
	printf(
		'<tr><th>%s</th><td>%s</td></tr>',
		esc_html__( 'Consent record (UU PDP Art. 24)', 'bagus-forms' ),
		esc_html( sprintf( '%s · basis: %s · notice %s (%s) · %s', implode( ', ', (array) ( $c['purposes'] ?? array() ) ), $c['basis'] ?? '', $c['version'] ?? '', $c['lang'] ?? '', $c['time'] ?? '' ) )
	);
	$taken = (array) get_post_meta( $post->ID, '_bf_stock_taken', true );
	if ( $taken ) {
		$list = array();
		foreach ( $taken as $k => $q ) {
			$list[] = (int) $q . ' × ' . ucwords( $k );
		}
		printf( '<tr><th>%s</th><td>%s%s</td></tr>', esc_html__( 'Taken from availability', 'bagus-forms' ), esc_html( implode( ', ', $list ) ), get_post_meta( $post->ID, '_bf_stock_restored', true ) ? ' ' . esc_html__( '(given back)', 'bagus-forms' ) : '' );
	}
	$mail = (array) get_post_meta( $post->ID, '_bf_mail', true );
	if ( $mail ) {
		$fmt = function ( $r ) {
			$r = (array) $r;
			if ( 'off' === ( $r['via'] ?? '' ) ) {
				return 'off';
			}
			return ! empty( $r['ok'] ) ? '✓ sent (' . ( $r['via'] ?? '' ) . ')' : '✗ not sent' . ( ! empty( $r['error'] ) ? ': ' . $r['error'] : '' );
		};
		printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html__( 'E-mails', 'bagus-forms' ), esc_html( 'Team (' . ( $mail['to'] ?? '' ) . '): ' . $fmt( $mail['team'] ?? array() ) . ' · Guest copy: ' . $fmt( $mail['guest'] ?? array() ) ) );
	}
	echo '</tbody></table>';
	$email = get_post_meta( $post->ID, '_bf_email', true );
	echo '<p><a class="button button-primary" href="mailto:' . esc_attr( $email ) . '?subject=' . rawurlencode( get_post_meta( $post->ID, '_bf_ref', true ) . ' — ' . get_bloginfo( 'name' ) ) . '">' . esc_html__( 'Reply by e-mail', 'bagus-forms' ) . '</a></p>';
}

function bagus_forms_entry_status_box( $post ) {
	wp_nonce_field( 'bf_entry', '_bf_entry_nonce' );
	$cur = get_post_meta( $post->ID, '_bf_status', true ) ?: 'new';
	echo '<p><select name="bf_status" class="widefat">';
	foreach ( bagus_forms_statuses() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></p><p><label>' . esc_html__( 'Internal note', 'bagus-forms' ) . '<textarea name="bf_note" class="widefat" rows="4">' . esc_textarea( get_post_meta( $post->ID, '_bf_note', true ) ) . '</textarea></label></p>';
	echo '<p><button class="button button-primary">' . esc_html__( 'Update', 'bagus-forms' ) . '</button> <a class="submitdelete" style="color:#b32d2e;margin-left:8px" href="' . esc_url( get_delete_post_link( $post->ID, '', true ) ) . '">' . esc_html__( 'Delete permanently', 'bagus-forms' ) . '</a></p>';
	echo '<input type="hidden" name="post_status" value="publish">';
}

add_action(
	'save_post_bagus_entry',
	function ( $id ) {
		if ( ! isset( $_POST['_bf_entry_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_bf_entry_nonce'] ) ), 'bf_entry' ) || ! current_user_can( BAGUS_FORMS_CAP ) ) {
			return;
		}
		$s = sanitize_key( $_POST['bf_status'] ?? 'new' );
		update_post_meta( $id, '_bf_status', isset( bagus_forms_statuses()[ $s ] ) ? $s : 'new' );
		update_post_meta( $id, '_bf_note', sanitize_textarea_field( wp_unslash( $_POST['bf_note'] ?? '' ) ) );
	}
);

add_action(
	'admin_head',
	function () {
		$s = get_current_screen();
		if ( ! $s || 'bagus_entry' !== $s->post_type ) {
			return;
		}
		echo '<style>.bf-badge{display:inline-block;padding:2px 8px;border-radius:99px;font-size:12px;background:#e5e7eb}.bf-badge--new{background:#fde68a}.bf-badge--confirmed{background:#bbf7d0}.bf-badge--cancelled{background:#fecaca}.bf-entry th{font-weight:600}#titlediv #title{pointer-events:none;background:#f6f7f7}</style>';
	}
);
