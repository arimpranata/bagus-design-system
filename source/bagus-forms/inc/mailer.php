<?php
/**
 * Reliable sending: wp_mail() first (so an SMTP plugin such as WP Mail SMTP
 * is used when installed), PHP mail() as a fallback when wp_mail fails.
 * Mail goes out from an address on the site's own domain (better delivery:
 * SPF/DMARC), with Reply-To set to the person who should get the answer.
 *
 * @package BagusForms
 */

defined( 'ABSPATH' ) || exit;

/** From address: setting, else noreply@ the main domain (dev./staging./www. removed). */
function bagus_forms_from() {
	$from = sanitize_email( (string) bagus_forms_option( 'from' ) );
	if ( ! is_email( $from ) ) {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$host = preg_replace( '/^(?:www|dev|staging|stg|stage|test)\d*\./', '', $host );
		$from = 'noreply@' . $host;
	}
	return $from;
}

/** Strip header-injection characters. */
function bagus_forms_header_text( $s ) {
	return trim( str_replace( array( "\r", "\n", '<', '>', '"' ), '', (string) $s ) );
}

/**
 * Send one plain-text message.
 *
 * @param string|array $to       Recipient(s).
 * @param string       $subject  Subject.
 * @param string       $body     Plain text.
 * @param string       $reply_to Reply-To address (optional).
 * @param string       $reply_nm Reply-To name (optional).
 * @return array{ok:bool,via:string,error:string}
 */
function bagus_forms_send( $to, $subject, $body, $reply_to = '', $reply_nm = '' ) {
	$to = array_values( array_filter( array_map( 'sanitize_email', is_array( $to ) ? $to : explode( ',', (string) $to ) ), 'is_email' ) );
	if ( ! $to ) {
		return array( 'ok' => false, 'via' => '', 'error' => 'No valid recipient' );
	}
	$site    = bagus_forms_header_text( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
	$from    = bagus_forms_from();
	$headers = array(
		'From: ' . $site . ' <' . $from . '>',
		'Content-Type: text/plain; charset=UTF-8',
	);
	if ( is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . ( $reply_nm ? bagus_forms_header_text( $reply_nm ) . ' ' : '' ) . '<' . $reply_to . '>';
	}

	// 1. wp_mail (SMTP plugin if any).
	$error = '';
	$catch = function ( $e ) use ( &$error ) {
		$error = is_wp_error( $e ) ? $e->get_error_message() : 'wp_mail failed';
	};
	add_action( 'wp_mail_failed', $catch );
	$ok = wp_mail( $to, $subject, $body, $headers );
	remove_action( 'wp_mail_failed', $catch );
	if ( $ok ) {
		return array( 'ok' => true, 'via' => 'wp_mail', 'error' => '' );
	}

	// 2. PHP mail() fallback.
	if ( function_exists( 'mail' ) ) {
		$enc_subject = '=?UTF-8?B?' . base64_encode( $subject ) . '?=';
		$raw         = implode( "\r\n", array_merge( $headers, array( 'MIME-Version: 1.0', 'Content-Transfer-Encoding: 8bit', 'X-Mailer: Bagus Booking Forms' ) ) );
		$params      = preg_match( '/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+$/', $from ) ? '-f' . $from : '';
		$sent        = true;
		foreach ( $to as $rcpt ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- deliberate fallback when wp_mail fails.
			$sent = ( $params ? @mail( $rcpt, $enc_subject, $body, $raw, $params ) : @mail( $rcpt, $enc_subject, $body, $raw ) ) && $sent;
		}
		if ( $sent ) {
			return array( 'ok' => true, 'via' => 'php_mail', 'error' => $error );
		}
		$error = trim( $error . ' / PHP mail() failed' );
	}
	return array( 'ok' => false, 'via' => '', 'error' => $error ? $error : 'Mail could not be sent' );
}
