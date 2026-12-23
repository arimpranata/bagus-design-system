<?php
/**
 * Submission: validate, store as a bagus_entry, notify the team, confirm to the guest.
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

/** Resolve the form posted in bf_form ("12" or "tpl:wedding"). */
function bagus_forms_posted_form() {
	$key = isset( $_POST['bf_form'] ) ? sanitize_text_field( wp_unslash( $_POST['bf_form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 0 === strpos( $key, 'tpl:' ) ) {
		return bagus_forms_template( sanitize_key( substr( $key, 4 ) ) );
	}
	return $key ? bagus_forms_get( absint( $key ) ) : null;
}

/** Find the guest's e-mail / name among the fields. */
function bagus_forms_pick( $fields, $values, $type, $re = '' ) {
	foreach ( $fields as $f ) {
		if ( ( $type && $f['type'] === $type ) || ( $re && preg_match( $re, strtolower( $f['label'] ) ) ) ) {
			if ( ! empty( $values[ $f['id'] ] ) ) {
				return is_array( $values[ $f['id'] ] ) ? implode( ', ', $values[ $f['id'] ] ) : $values[ $f['id'] ];
			}
		}
	}
	return '';
}

/**
 * Handle a request. Returns [ok, message, ref, retry]; retry = a new token is needed.
 *
 * Visitors are protected by inc/guard.php (one-time token, limits, content check)
 * and a honeypot; nonces would break behind page caches.
 *
 * @return array
 */
function bagus_forms_handle() {
	// phpcs:disable WordPress.Security.NonceVerification
	$form = bagus_forms_posted_form();
	if ( ! $form ) {
		return array( false, __( 'This form is no longer available. Please reload the page.', 'bagus-forms' ), '' );
	}
	if ( ! empty( $_POST['bf_website'] ) ) {
		return array( true, '', '' ); // Honeypot: pretend success.
	}
	$stop = bagus_guard_gate();
	if ( $stop ) {
		return array( false, $stop, '', true );
	}

	$in     = isset( $_POST['bf'] ) && is_array( $_POST['bf'] ) ? wp_unslash( $_POST['bf'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$values = array();
	$errors = array();
	$free   = array(); // Free text as sent, for the spam check.
	foreach ( $form['fields'] as $f ) {
		if ( 'heading' === $f['type'] ) {
			continue;
		}
		$raw = $in[ $f['id'] ] ?? '';
		if ( is_array( $raw ) && 'checkbox' !== $f['type'] ) {
			$raw = '';
		}
		if ( in_array( $f['type'], array( 'text', 'textarea' ), true ) ) {
			$free[] = mb_substr( (string) $raw, 0, 3000 );
		}
		switch ( $f['type'] ) {
			case 'email':
				$v = sanitize_email( (string) $raw );
				if ( '' !== $raw && ! is_email( $v ) ) {
					$errors[] = $f['label'];
				}
				break;
			case 'url':
				$v = esc_url_raw( (string) $raw );
				break;
			case 'number':
				$v = (string) max( (int) ( $f['min'] ?? 0 ), min( 999, (int) $raw ) ); // Empty = the minimum (0 rooms).
				break;
			case 'date':
				$v = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $raw ) ? (string) $raw : '';
				break;
			case 'time':
				$v = preg_match( '/^\d{2}:\d{2}$/', (string) $raw ) ? (string) $raw : '';
				break;
			case 'select':
			case 'radio':
				$v = in_array( (string) $raw, $f['options'], true ) ? (string) $raw : '';
				break;
			case 'checkbox':
				$v = array_values( array_intersect( (array) $raw, $f['options'] ) );
				break;
			case 'textarea':
				$v = mb_substr( sanitize_textarea_field( (string) $raw ), 0, 3000 );
				break;
			default:
				$v = mb_substr( sanitize_text_field( (string) $raw ), 0, 200 );
		}
		if ( ! empty( $f['required'] ) && ( '' === $v || array() === $v ) ) {
			$errors[] = $f['label'];
		}
		if ( '' !== $v && array() !== $v ) {
			$values[ $f['id'] ] = $v;
		}
	}
	if ( $errors ) {
		/* translators: %s: field labels */
		return array( false, sprintf( __( 'Please fill in: %s', 'bagus-forms' ), implode( ', ', array_slice( array_unique( $errors ), 0, 6 ) ) ), '' );
	}

	// End date must not be before start date.
	$dates = array();
	foreach ( $form['fields'] as $f ) {
		if ( 'date' === $f['type'] && ! empty( $values[ $f['id'] ] ) ) {
			$dates[] = $values[ $f['id'] ];
		}
	}
	if ( count( $dates ) >= 2 && $dates[1] < $dates[0] ) {
		return array( false, __( 'The end date is before the start date.', 'bagus-forms' ), '' );
	}

	// Health / diet details need explicit consent (UU PDP Pasal 20 (2) a; data spesifik Pasal 4 (2) a).
	$health = ! empty( $_POST['pdp_consent_health'] );
	foreach ( $form['fields'] as $f ) {
		if ( ! empty( $f['sensitive'] ) && isset( $values[ $f['id'] ] ) && ! $health ) {
			return array( false, __( 'Please tick the box to allow us to use your health / diet details, or leave that field empty. / Centang persetujuan data kesehatan/diet, atau kosongkan kolom tersebut.', 'bagus-forms' ), '' );
		}
	}

	$email = bagus_forms_pick( $form['fields'], $values, 'email' );
	$name  = bagus_forms_pick( $form['fields'], $values, '', '/person in charge|leader|^(full )?name$|contact person|^nama/' );
	$name  = $name ? $name : bagus_forms_pick( $form['fields'], $values, '', '/bride|groom/' );
	$name  = $name ? $name : bagus_forms_pick( $form['fields'], $values, '', '/company|group|name/' );
	if ( ! $email || ! bagus_guard_mail_domain_ok( $email ) ) {
		return array( false, __( 'Please enter a valid e-mail address.', 'bagus-forms' ), '' );
	}
	// At most 6 requests an hour from one connection.
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( bagus_guard_over( 'l', $ip, 6, HOUR_IN_SECONDS ) ) {
		return array( false, __( 'Too many requests, please try again later or e-mail us.', 'bagus-forms' ), '' );
	}
	$spam = bagus_guard_spam_reason( $email, $name, $free );
	// Rooms: take them from the availability (error if not enough left). Spam takes none.
	$taken = $spam ? array() : bagus_forms_stock_take( $form['fields'], $values );
	if ( is_wp_error( $taken ) ) {
		return array( false, $taken->get_error_message(), '' );
	}
	bagus_guard_spend();

	$purposes = array( 'request' );
	if ( $health ) {
		$purposes[] = 'health';
	}
	if ( ! empty( $_POST['pdp_consent_marketing'] ) ) {
		$purposes[] = 'marketing';
	}
	$consent = array(
		'context'  => 'booking',
		'basis'    => 'contract',
		'version'  => isset( $_POST['pdp_notice_version'] ) ? sanitize_text_field( wp_unslash( $_POST['pdp_notice_version'] ) ) : BAGUS_FORMS_NOTICE_VERSION,
		'lang'     => isset( $_POST['pdp_lang'] ) && 'id' === $_POST['pdp_lang'] ? 'id' : 'en',
		'time'     => current_time( 'mysql' ),
		'purposes' => $purposes,
	);
	$page  = isset( $_POST['bf_back'] ) ? esc_url_raw( wp_unslash( $_POST['bf_back'] ) ) : '';
	$entry = wp_insert_post(
		array(
			'post_type'   => 'bagus_entry',
			'post_status' => 'publish',
			'post_title'  => $form['title'] . ' — ' . ( $name ? $name : $email ),
		),
		true
	);
	if ( is_wp_error( $entry ) ) {
		if ( $taken ) { // Give the rooms back.
			$stock = bagus_forms_stock();
			foreach ( $taken as $k => $q ) {
				$stock[ $k ] = ( $stock[ $k ] ?? 0 ) + $q;
			}
			update_option( 'bagus_forms_stock', $stock, false );
		}
		return array( false, __( 'Sorry, something went wrong. Please e-mail us directly.', 'bagus-forms' ), '' );
	}
	if ( $taken ) {
		update_post_meta( $entry, '_bf_stock_taken', $taken );
	}
	$prefix = bagus_forms_option( 'prefix' );
	if ( ! $prefix ) {
		$prefix = strtoupper( implode( '', array_map( fn( $w ) => $w[0], array_slice( preg_split( '/\s+/', preg_replace( '/[^A-Za-z ]/', '', get_bloginfo( 'name' ) ) ) ?: array( 'B' ), 0, 3 ) ) ) );
	}
	$ref = $prefix . '-' . wp_date( 'ymd' ) . '-' . str_pad( (string) $entry, 4, '0', STR_PAD_LEFT );
	// Field definitions are kept with the entry, so it stays readable if the form changes.
	$labels = array();
	foreach ( $form['fields'] as $f ) {
		$labels[ $f['id'] ] = array( $f['label'], $f['type'], ! empty( $f['sensitive'] ) );
	}
	update_post_meta( $entry, '_bf_ref', $ref );
	update_post_meta( $entry, '_bf_form', $form['id'] ? (int) $form['id'] : 'tpl:' . $form['slug'] );
	update_post_meta( $entry, '_bf_form_title', $form['title'] );
	update_post_meta( $entry, '_bf_values', $values );
	update_post_meta( $entry, '_bf_labels', $labels );
	update_post_meta( $entry, '_bf_email', strtolower( $email ) );
	update_post_meta( $entry, '_bf_name', $name );
	update_post_meta( $entry, '_bf_page', $page );
	update_post_meta( $entry, '_bf_status', $spam ? 'spam' : 'new' );
	update_post_meta( $entry, '_bf_consent', $consent );

	if ( $spam ) { // Kept under Requests → Spam; no e-mail to anyone.
		update_post_meta( $entry, '_bf_note', 'Spam check: ' . $spam );
		return array( true, $form['success'], $ref );
	}
	bagus_forms_mail( $entry, $form, $ref, $values, $labels, $email, $name, $page );

	return array( true, $form['success'], $ref );
	// phpcs:enable
}

/** Plain-text list of answers; health / diet values are not put in e-mails (UU PDP Pasal 36). */
function bagus_forms_text( $values, $labels, $hide_sensitive = true ) {
	$out = '';
	foreach ( $values as $id => $v ) {
		if ( ! isset( $labels[ $id ] ) ) {
			continue;
		}
		list( $label, , $sensitive ) = $labels[ $id ];
		$v    = is_array( $v ) ? implode( ', ', $v ) : $v;
		$out .= $label . ': ' . ( $sensitive && $hide_sensitive ? '[provided — see the request in WordPress]' : $v ) . "\n";
	}
	return $out;
}

/** Team notification + guest confirmation. */
function bagus_forms_mail( $entry, $form, $ref, $values, $labels, $email, $name, $page ) {
	$to = $form['email'] ? $form['email'] : bagus_forms_option( 'email' );
	if ( ! $to && function_exists( 'get_theme_mod' ) ) {
		$to = get_theme_mod( 'bagus_leads_email', '' );
	}
	$to   = $to ? $to : get_option( 'admin_email' );
	$site = get_bloginfo( 'name' );
	$body = sprintf( "New %s request %s\n\n", $form['title'], $ref ) . bagus_forms_text( $values, $labels )
		. "\nPage: " . $page . "\nOpen in WordPress: " . admin_url( 'post.php?post=' . (int) $entry . '&action=edit' ) . "\n";
	$team = bagus_forms_send(
		$to,
		sprintf( '[%1$s] %2$s request %3$s — %4$s', $site, $form['title'], $ref, $name ? $name : $email ),
		$body,
		$email,
		$name
	);
	// The sender always gets a copy with the request number (can be switched off in Settings).
	$guest = array( 'ok' => false, 'via' => 'off', 'error' => '' );
	if ( bagus_forms_option( 'reply' ) && bagus_guard_may_answer( $email ) ) {
		$copy  = bagus_forms_text( $values, $labels );
		$copy  = bagus_guard_links( $copy ) ? '' : $copy; // Links are never mailed on to an unchecked address.
		$ctrl  = bagus_forms_controller();
		$guest = bagus_forms_send(
			$email,
			sprintf( '%1$s — we received your %2$s request (%3$s)', $site, strtolower( $form['title'] ), $ref ),
			sprintf( "Dear %s,\n\nThank you for your %s request. Our team will reply within 24 hours with availability and an offer.\n\nYour request number: %s\n\n", $name ? $name : 'guest', strtolower( $form['title'] ), $ref )
				. $copy
				. sprintf( "\nTo correct or delete your details, reply to this e-mail or write to %s.\n\nWarm regards,\n%s\n", $ctrl['email'], $site ),
			$ctrl['email'],
			$site
		);
	}
	update_post_meta( $entry, '_bf_mail', array( 'team' => $team, 'guest' => $guest, 'to' => $to, 'time' => current_time( 'mysql' ) ) );
}

/** No-JS submit. */
function bagus_forms_post() {
	list( $ok, , $ref ) = bagus_forms_handle();
	$back = isset( $_POST['bf_back'] ) ? esc_url_raw( wp_unslash( $_POST['bf_back'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.NonceVerification
	$uid  = isset( $_POST['bf_uid'] ) ? sanitize_key( $_POST['bf_uid'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	wp_safe_redirect( add_query_arg( array_filter( array( 'bagus_form' => $ok ? 'ok' : 'error', 'bf_ref' => $ref, 'bf_id' => $uid ) ), $back ) . ( $uid ? '#' . $uid : '' ) );
	exit;
}
add_action( 'admin_post_bagus_form', 'bagus_forms_post' );
add_action( 'admin_post_nopriv_bagus_form', 'bagus_forms_post' );

/** fetch() submit. */
function bagus_forms_ajax() {
	list( $ok, $msg, $ref, $retry ) = array_pad( bagus_forms_handle(), 4, false );
	wp_send_json( array( 'ok' => $ok, 'message' => $msg, 'ref' => $ref, 'retry' => $retry ), $ok ? 200 : 400 );
}
add_action( 'wp_ajax_bagus_form', 'bagus_forms_ajax' );
add_action( 'wp_ajax_nopriv_bagus_form', 'bagus_forms_ajax' );
