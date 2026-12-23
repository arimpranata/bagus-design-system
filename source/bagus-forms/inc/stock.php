<?php
/**
 * Availability for counted items (rooms, villas …).
 *
 * The same room type appears in several forms (retreat, wedding, meeting,
 * event), so stock is kept per item name, shared by all forms:
 * "Number of rooms requested (Superior chalet)" and "Superior Chalet" are the
 * same item. Booking Forms → Settings → Availability sets how many are left;
 * every request takes its numbers off, a cancelled or deleted request gives
 * them back. Forms show what is left (fetched live, so page caches don't show
 * old numbers) and don't accept more than that.
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

/** Item key from a field label. */
function bagus_forms_stock_key( $label ) {
	$l = (string) $label;
	if ( preg_match( '/\(([^()]+)\)\s*$/', $l, $m ) ) {
		$l = $m[1];
	}
	return trim( preg_replace( '/\s+/', ' ', strtolower( wp_strip_all_tags( $l ) ) ) );
}

/** Remaining stock: key => int. Keys without a number are not tracked. */
function bagus_forms_stock() {
	$s = get_option( 'bagus_forms_stock', array() );
	return is_array( $s ) ? array_map( 'intval', $s ) : array();
}

/** Every counted item used by the saved forms: key => display name. */
function bagus_forms_stock_items() {
	$items = array();
	foreach ( get_posts( array( 'post_type' => 'bagus_form', 'post_status' => 'publish', 'posts_per_page' => 100 ) ) as $p ) {
		$fields = json_decode( (string) get_post_meta( $p->ID, '_bf_fields', true ), true );
		$room   = false;
		foreach ( (array) $fields as $f ) {
			if ( 'heading' === ( $f['type'] ?? '' ) ) {
				$room = (bool) preg_match( '/room|villa|kamar|accommodation/i', $f['label'] );
				continue;
			}
			if ( 'number' !== ( $f['type'] ?? '' ) ) {
				continue;
			}
			// Rooms / villas: under a "rooms" heading or named like one.
			if ( $room || preg_match( '/room|villa|chalet|suite|kamar|cottage|bungalow/i', $f['label'] ) ) {
				$k = bagus_forms_stock_key( $f['label'] );
				if ( $k && ! isset( $items[ $k ] ) ) {
					$items[ $k ] = ucwords( $k );
				}
			}
		}
	}
	ksort( $items );
	return $items;
}

/** Short lock so two requests at the same moment can't both take the last room. */
function bagus_forms_stock_lock( $on ) {
	if ( ! $on ) {
		delete_option( 'bagus_forms_stock_lock' );
		return true;
	}
	for ( $i = 0; $i < 20; $i++ ) {
		if ( add_option( 'bagus_forms_stock_lock', time(), '', 'no' ) ) {
			return true;
		}
		if ( (int) get_option( 'bagus_forms_stock_lock' ) < time() - 10 ) {
			delete_option( 'bagus_forms_stock_lock' ); // Stale lock.
		}
		usleep( 150000 );
	}
	return false;
}

/**
 * Check and take stock for a request.
 *
 * @param array $fields Form fields.
 * @param array $values Submitted values.
 * @return array|WP_Error Taken: key => qty.
 */
function bagus_forms_stock_take( $fields, $values ) {
	$want = array();
	foreach ( $fields as $f ) {
		if ( 'number' === $f['type'] && ! empty( $values[ $f['id'] ] ) ) {
			$k = bagus_forms_stock_key( $f['label'] );
			if ( (int) $values[ $f['id'] ] > 0 ) {
				$want[ $k ] = ( $want[ $k ] ?? 0 ) + (int) $values[ $f['id'] ];
			}
		}
	}
	if ( ! $want || ! array_intersect_key( $want, bagus_forms_stock() ) ) {
		return array(); // Nothing counted in this request.
	}
	if ( ! bagus_forms_stock_lock( true ) ) {
		return new WP_Error( 'bagus_stock_busy', __( 'Please try again in a moment.', 'bagus-forms' ) );
	}
	$stock = bagus_forms_stock();
	$taken = array();
	foreach ( $want as $k => $q ) {
		if ( ! array_key_exists( $k, $stock ) ) {
			continue; // Not tracked.
		}
		if ( $stock[ $k ] < $q ) {
			bagus_forms_stock_lock( false );
			/* translators: 1: number left, 2: item */
			return new WP_Error( 'bagus_stock', $stock[ $k ] > 0 ? sprintf( __( 'Only %1$d %2$s left. Please lower the number.', 'bagus-forms' ), $stock[ $k ], ucwords( $k ) ) : sprintf( __( '%s is fully booked. Please choose another option.', 'bagus-forms' ), ucwords( $k ) ) );
		}
		$taken[ $k ] = $q;
	}
	foreach ( $taken as $k => $q ) {
		$stock[ $k ] -= $q;
	}
	update_option( 'bagus_forms_stock', $stock, false );
	bagus_forms_stock_lock( false );
	return $taken;
}

/** Give a request's rooms back (once). */
function bagus_forms_stock_restore( $entry_id ) {
	$taken = (array) get_post_meta( $entry_id, '_bf_stock_taken', true );
	if ( ! $taken || get_post_meta( $entry_id, '_bf_stock_restored', true ) ) {
		return;
	}
	bagus_forms_stock_lock( true );
	$stock = bagus_forms_stock();
	foreach ( $taken as $k => $q ) {
		if ( array_key_exists( $k, $stock ) ) {
			$stock[ $k ] += (int) $q;
		}
	}
	update_option( 'bagus_forms_stock', $stock, false );
	bagus_forms_stock_lock( false );
	update_post_meta( $entry_id, '_bf_stock_restored', 1 );
}

/** Cancelled → back in stock; set back from cancelled → taken again. */
add_action(
	'updated_post_meta',
	function ( $meta_id, $post_id, $key, $value ) {
		if ( '_bf_status' !== $key || 'bagus_entry' !== get_post_type( $post_id ) ) {
			return;
		}
		if ( in_array( $value, array( 'cancelled', 'spam' ), true ) ) {
			bagus_forms_stock_restore( $post_id );
		} elseif ( get_post_meta( $post_id, '_bf_stock_restored', true ) ) {
			$taken = (array) get_post_meta( $post_id, '_bf_stock_taken', true );
			bagus_forms_stock_lock( true );
			$stock = bagus_forms_stock();
			foreach ( $taken as $k => $q ) {
				if ( array_key_exists( $k, $stock ) ) {
					$stock[ $k ] = max( 0, $stock[ $k ] - (int) $q );
				}
			}
			update_option( 'bagus_forms_stock', $stock, false );
			bagus_forms_stock_lock( false );
			delete_post_meta( $post_id, '_bf_stock_restored' );
		}
	},
	10,
	4
);
add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( 'bagus_entry' === get_post_type( $post_id ) && ! in_array( get_post_meta( $post_id, '_bf_status', true ), array( 'cancelled', 'spam' ), true ) ) {
			bagus_forms_stock_restore( $post_id );
		}
	}
);

/** Live numbers for the form (page caches keep the HTML; this is fetched fresh). */
function bagus_forms_stock_ajax() {
	nocache_headers();
	wp_send_json( array( 'stock' => bagus_forms_stock() ) );
}
add_action( 'wp_ajax_bagus_form_stock', 'bagus_forms_stock_ajax' );
add_action( 'wp_ajax_nopriv_bagus_form_stock', 'bagus_forms_stock_ajax' );

/** Settings → Availability table. */
function bagus_forms_stock_settings() {
	if ( isset( $_POST['bagus_forms_stock'] ) && check_admin_referer( 'bagus_forms_settings' ) ) {
		$in    = (array) wp_unslash( $_POST['bagus_forms_stock'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$stock = array();
		foreach ( $in as $k => $v ) {
			$k = sanitize_text_field( $k );
			if ( '' !== trim( (string) $v ) ) {
				$stock[ $k ] = max( 0, (int) $v );
			}
		}
		update_option( 'bagus_forms_stock', $stock, false );
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Availability saved.', 'bagus-forms' ) . '</p></div>';
	}
	$items = bagus_forms_stock_items();
	$stock = bagus_forms_stock();
	foreach ( array_keys( $stock ) as $k ) {
		$items[ $k ] = $items[ $k ] ?? ucwords( $k );
	}
	echo '<h2>' . esc_html__( 'Availability (rooms left)', 'bagus-forms' ) . '</h2>';
	echo '<p class="description">' . esc_html__( 'How many of each are still available. Every request takes its numbers off; a cancelled or deleted request gives them back. Leave empty to not count an item. The forms show what is left.', 'bagus-forms' ) . '</p>';
	if ( ! $items ) {
		echo '<p>' . esc_html__( 'No room fields found in the forms yet.', 'bagus-forms' ) . '</p>';
		return;
	}
	echo '<form method="post">';
	wp_nonce_field( 'bagus_forms_settings' );
	echo '<table class="widefat striped" style="max-width:520px"><thead><tr><th>' . esc_html__( 'Room / item', 'bagus-forms' ) . '</th><th>' . esc_html__( 'Left', 'bagus-forms' ) . '</th></tr></thead><tbody>';
	foreach ( $items as $k => $name ) {
		printf( '<tr><td><label for="bfs-%1$s">%2$s</label></td><td><input id="bfs-%1$s" type="number" min="0" class="small-text" name="bagus_forms_stock[%3$s]" value="%4$s"></td></tr>', esc_attr( md5( $k ) ), esc_html( $name ), esc_attr( $k ), isset( $stock[ $k ] ) ? (int) $stock[ $k ] : '' );
	}
	echo '</tbody></table>';
	submit_button( __( 'Save availability', 'bagus-forms' ) );
	echo '</form>';
}
