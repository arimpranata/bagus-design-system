<?php
/**
 * Spam protection shared by the Bagus theme and Bagus Booking Forms.
 *
 * The same file ships with both; whichever loads first is used. No outside
 * service is involved: nothing about the visitor leaves this website.
 *
 *  1. A signed one-time token, fetched by the page's own script. Programs that
 *     post straight to the site have none.
 *  2. Limits per IP address and per e-mail address (stored hashed, 24 hours at most).
 *  3. A look at the content. What seems to be spam is kept apart for staff to
 *     check, never mailed and never answered.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/** Hashed key for a short-lived counter. */
function bagus_guard_key( $kind, $value ) {
	return 'bagus_g' . $kind . '_' . substr( hash_hmac( 'sha256', strtolower( (string) $value ), wp_salt( 'nonce' ) ), 0, 32 );
}

/** New token: time.random.signature. */
function bagus_guard_issue() {
	$body = time() . '.' . wp_generate_password( 16, false );
	return $body . '.' . hash_hmac( 'sha256', 'bagus-guard|' . $body, wp_salt( 'nonce' ) );
}

/** Is the posted token ours, old enough for a person, not expired and not used before? */
function bagus_guard_token_ok( $token ) {
	$p = explode( '.', (string) $token );
	if ( 3 !== count( $p ) || ! hash_equals( hash_hmac( 'sha256', 'bagus-guard|' . $p[0] . '.' . $p[1], wp_salt( 'nonce' ) ), $p[2] ) ) {
		return false;
	}
	$age = time() - (int) $p[0];
	return $age >= 2 && $age <= 2 * HOUR_IN_SECONDS && ! get_transient( bagus_guard_key( 't', $p[1] ) );
}

/** The token sent with this request. */
function bagus_guard_posted() {
	return isset( $_POST['bagus_gt'] ) && is_string( $_POST['bagus_gt'] ) ? sanitize_text_field( wp_unslash( $_POST['bagus_gt'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
}

/** Use up the token: one token, one message. */
function bagus_guard_spend() {
	$p = explode( '.', bagus_guard_posted() );
	if ( 3 === count( $p ) ) {
		set_transient( bagus_guard_key( 't', $p[1] ), 1, 2 * HOUR_IN_SECONDS );
	}
}

/** Sent from a page of another website? (Browsers always name the origin of a POST.) */
function bagus_guard_foreign() {
	$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : '';
	$bare   = fn( $u ) => preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $u, PHP_URL_HOST ) ) );
	return $origin && ! in_array( $bare( $origin ), array( $bare( home_url() ), $bare( site_url() ) ), true );
}

/** Raise a counter; true once it is over the limit. */
function bagus_guard_over( $kind, $value, $limit, $seconds ) {
	$key = bagus_guard_key( $kind, $value );
	$n   = (int) get_transient( $key );
	if ( $n >= $limit ) {
		return true;
	}
	set_transient( $key, $n + 1, $seconds );
	return false;
}

/**
 * First gate, before the fields are read. Empty string = pass, else a message for the visitor.
 */
function bagus_guard_gate() {
	if ( bagus_guard_foreign() || ! bagus_guard_token_ok( bagus_guard_posted() ) ) {
		return __( 'The security check did not complete. Please reload the page (JavaScript must be on) and send again, or e-mail us directly.', 'bagus' );
	}
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( bagus_guard_over( 'a', $ip, 20, HOUR_IN_SECONDS ) ) { // Every attempt, corrections included.
		return __( 'Too many attempts, please try again later or e-mail us directly.', 'bagus' );
	}
	return '';
}

/** Can this address receive mail at all? Unknown (no DNS on the server) counts as yes. */
function bagus_guard_mail_domain_ok( $email ) {
	$domain = substr( (string) strrchr( (string) $email, '@' ), 1 );
	if ( ! $domain || ! function_exists( 'checkdnsrr' ) ) {
		return true;
	}
	$cache = bagus_guard_key( 'd', $domain );
	$known = get_transient( $cache );
	if ( false === $known ) {
		$found = checkdnsrr( $domain . '.', 'MX' ) || checkdnsrr( $domain . '.', 'A' ) || checkdnsrr( $domain . '.', 'AAAA' );
		$known = $found || ! checkdnsrr( 'gmail.com.', 'MX' ) ? 'yes' : 'no'; // The second look-up tells "no such domain" from "DNS is down".
		set_transient( $cache, $known, HOUR_IN_SECONDS );
	}
	return 'yes' === $known;
}

/** Number of web links in a text. */
function bagus_guard_links( $text ) {
	return (int) preg_match_all( '#(?:https?://|www\.)\S+#i', (string) $text );
}

/**
 * Does the content look like spam? Returns the reason, or '' when it looks fine.
 *
 * @param string   $email E-mail.
 * @param string   $name  Name.
 * @param string[] $texts Free text as sent (not sanitised), without fields meant for a web address.
 */
function bagus_guard_spam_reason( $email, $name, $texts ) {
	$all   = trim( implode( "\n", array_map( 'strval', $texts ) ) );
	$links = bagus_guard_links( $all );
	$why   = '';
	$score = 0;
	$add   = function ( $points, $reason ) use ( &$score, &$why ) {
		$score += $points;
		$why   .= ( $why ? ', ' : '' ) . $reason;
	};
	if ( $links ) {
		$add( min( 3, $links ), 'links' ); // One or two (a website, an Instagram page) are normal.
	}
	if ( preg_match( '#<a\s|\[(?:url|link)\b#i', $all ) ) {
		$add( 3, 'link code' );
	}
	if ( bagus_guard_links( $name ) ) {
		$add( 3, 'link in the name' );
	}
	if ( preg_match( '/\b(?:casino|viagra|cialis|porn\w*|sex dating|payday loans?|slot gacor|judi online|togel|pinjaman online|backlinks?|guest post(?:ing)?|link building)\b/i', $all . ' ' . $name ) ) {
		$add( 3, 'spam words' );
	}
	if ( preg_match( '/\b(?:bitcoin|crypto(?:currency)?|forex|seo (?:services?|agency|expert|company)|(?:first|top) (?:page|of) (?:of |on )?google|website traffic|passive income)\b/i', $all ) ) {
		$add( 2, 'advertising words' );
	}
	foreach ( preg_split( '/\s+/', $name . ' ' . $all ) as $word ) {
		if ( preg_match( '/^[A-Za-z]{10,}$/', $word ) && preg_match_all( '/[a-z][A-Z]/', $word ) >= 3 ) { // "HkjTsdfKJwqLpz"
			$add( 3, 'random letters' );
			break;
		}
	}
	if ( preg_match( '/^([^@]+)@(?:gmail|googlemail)\.com$/i', (string) $email, $m ) && substr_count( $m[1], '.' ) >= 4 ) {
		$add( 3, 'scattered dots in the address' );
	}
	return (string) apply_filters( 'bagus_guard_spam_reason', $score >= 3 ? $why : '', $email, $name, $texts );
}

/** The same message from the same address within a day (double click, or a repeating program). */
function bagus_guard_repeat( $email, $what ) {
	$key = bagus_guard_key( 'r', $email . '|' . $what );
	if ( get_transient( $key ) ) {
		return true;
	}
	set_transient( $key, 1, DAY_IN_SECONDS );
	return false;
}

/** May an automatic answer go to this address? Keeps the forms from being used to flood other people's inboxes. */
function bagus_guard_may_answer( $email ) {
	return ! bagus_guard_over( 'm', $email, 3, DAY_IN_SECONDS ) && ! bagus_guard_over( 's', 'site', 40, HOUR_IN_SECONDS );
}

/** Token for the page's script (pages come from a cache, so it cannot be printed in the page). */
function bagus_guard_ajax() {
	nocache_headers();
	header( 'X-LiteSpeed-Cache-Control: no-cache' );
	wp_send_json( array( 't' => bagus_guard_issue() ) );
}
add_action( 'wp_ajax_bagus_guard', 'bagus_guard_ajax' );
add_action( 'wp_ajax_nopriv_bagus_guard', 'bagus_guard_ajax' );
