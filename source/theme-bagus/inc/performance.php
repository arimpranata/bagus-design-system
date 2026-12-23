<?php
/**
 * Faster pages: no emoji script, and the next page is fetched while the visitor
 * is still pointing at its link.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/* Emoji are drawn by the device; WordPress' own script and style only add requests. */
add_action(
	'init',
	function () {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	}
);

/* WordPress 6.8+ prefetches a page on click; "moderate" starts on hover. It skips wp-admin, query and nofollow links. */
add_filter(
	'wp_speculation_rules_configuration',
	fn( $config ) => is_array( $config ) ? array( 'mode' => 'prefetch', 'eagerness' => 'moderate' ) : $config
);

/**
 * After an update, empty the LiteSpeed page cache once: cached pages would keep
 * old scripts and forms (the forms' security check needs the new script).
 */
add_action(
	'init',
	function () {
		if ( BAGUS_VERSION !== get_option( 'bagus_version_seen' ) ) {
			update_option( 'bagus_version_seen', BAGUS_VERSION );
			do_action( 'litespeed_purge_all' ); // Does nothing without the LiteSpeed Cache plugin.
		}
	}
);
