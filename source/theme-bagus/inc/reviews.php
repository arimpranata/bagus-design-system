<?php
/**
 * Guest reviews from Google and Tripadvisor (official APIs).
 *
 * Each day the newest reviews are fetched (Google Places API: up to 5,
 * Tripadvisor Content API: up to 5) and added to a store, so the list grows
 * over time. The homepage shows the newest positive reviews (4–5 stars),
 * at most 20, with the source and a link to the original. Without API keys,
 * or until enough reviews are stored, the preset reviews are shown.
 *
 * Settings: Customizer → Guest reviews. Status + "Fetch now": Tools → Bagus: Reviews.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/** Tripadvisor location id from the review link in the preset (…-d307182-…). */
function bagus_reviews_ta_location() {
	$id = trim( (string) get_theme_mod( 'bagus_rev_ta_location', '' ) );
	if ( $id ) {
		return preg_replace( '/\D/', '', $id );
	}
	foreach ( (array) bagus_data( 'review_sites' ) as $s ) {
		if ( preg_match( '/-d(\d+)-/', (string) ( $s['url'] ?? '' ), $m ) ) {
			return $m[1];
		}
	}
	return '';
}

/** Fetch Google reviews. @return array|WP_Error */
function bagus_reviews_fetch_google() {
	$place = trim( (string) get_theme_mod( 'bagus_rev_google_place', '' ) );
	$key   = trim( (string) get_theme_mod( 'bagus_rev_google_key', '' ) );
	if ( ! $place || ! $key ) {
		return array();
	}
	$out = array();
	foreach ( array( 'newest', 'relevant' ) as $sort ) {
		$r = wp_remote_get(
			'https://places.googleapis.com/v1/places/' . rawurlencode( $place ) . '?languageCode=en',
			array(
				'timeout' => 15,
				'headers' => array(
					'X-Goog-Api-Key'   => $key,
					'X-Goog-FieldMask' => 'reviews,googleMapsUri',
					'Referer'          => home_url( '/' ),
				),
			)
		);
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$body = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( 200 !== wp_remote_retrieve_response_code( $r ) ) {
			return new WP_Error( 'bagus_google', 'Google: ' . ( $body['error']['message'] ?? wp_remote_retrieve_response_code( $r ) ) );
		}
		foreach ( (array) ( $body['reviews'] ?? array() ) as $v ) {
			$text = (string) ( $v['originalText']['text'] ?? $v['text']['text'] ?? '' );
			if ( '' === trim( $text ) ) {
				continue;
			}
			$id         = 'g_' . md5( (string) ( $v['name'] ?? $text ) );
			$out[ $id ] = array(
				'source' => 'google',
				'rating' => (int) ( $v['rating'] ?? 0 ),
				'title'  => '',
				'text'   => $text,
				'lang'   => (string) ( $v['originalText']['languageCode'] ?? $v['text']['languageCode'] ?? '' ),
				'author' => (string) ( $v['authorAttribution']['displayName'] ?? 'Google user' ),
				'date'   => substr( (string) ( $v['publishTime'] ?? '' ), 0, 10 ),
				'url'    => (string) ( $v['authorAttribution']['uri'] ?? $body['googleMapsUri'] ?? '' ),
			);
		}
		break; // The Places API returns its own selection; one call is enough.
	}
	return $out;
}

/** Fetch Tripadvisor reviews. @return array|WP_Error */
function bagus_reviews_fetch_tripadvisor() {
	$loc = bagus_reviews_ta_location();
	$key = trim( (string) get_theme_mod( 'bagus_rev_ta_key', '' ) );
	if ( ! $loc || ! $key ) {
		return array();
	}
	$out = array();
	foreach ( array( 'en', 'id', 'ja', 'de' ) as $lang ) {
		$r = wp_remote_get(
			add_query_arg( array( 'key' => $key, 'language' => $lang ), 'https://api.content.tripadvisor.com/api/v1/location/' . rawurlencode( $loc ) . '/reviews' ),
			array( 'timeout' => 15, 'headers' => array( 'Accept' => 'application/json', 'Referer' => home_url( '/' ) ) )
		);
		if ( is_wp_error( $r ) ) {
			return $out ? $out : $r;
		}
		$body = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( 200 !== wp_remote_retrieve_response_code( $r ) ) {
			if ( $out ) {
				break;
			}
			return new WP_Error( 'bagus_tripadvisor', 'Tripadvisor: ' . ( $body['error']['message'] ?? $body['message'] ?? wp_remote_retrieve_response_code( $r ) ) );
		}
		foreach ( (array) ( $body['data'] ?? array() ) as $v ) {
			$id         = 't_' . ( $v['id'] ?? md5( (string) ( $v['text'] ?? '' ) ) );
			$out[ $id ] = array(
				'source' => 'tripadvisor',
				'rating' => (int) ( $v['rating'] ?? 0 ),
				'title'  => (string) ( $v['title'] ?? '' ),
				'text'   => (string) ( $v['text'] ?? '' ),
				'lang'   => (string) ( $v['lang'] ?? $lang ),
				'author' => (string) ( $v['user']['username'] ?? 'Tripadvisor traveller' ),
				'date'   => substr( (string) ( $v['published_date'] ?? '' ), 0, 10 ),
				'url'    => (string) ( $v['url'] ?? '' ),
			);
		}
	}
	return $out;
}

/** Fetch both, merge into the store, record the status. */
function bagus_reviews_refresh() {
	$store  = (array) get_option( 'bagus_reviews_store', array() );
	$status = array( 'time' => current_time( 'mysql' ), 'added' => 0, 'errors' => array() );
	foreach ( array( 'bagus_reviews_fetch_google', 'bagus_reviews_fetch_tripadvisor' ) as $fn ) {
		$got = $fn();
		if ( is_wp_error( $got ) ) {
			$status['errors'][] = $got->get_error_message();
			continue;
		}
		foreach ( $got as $id => $rev ) {
			if ( ! isset( $store[ $id ] ) ) {
				$status['added']++;
			}
			$store[ $id ] = $rev;
		}
	}
	// Keep two years, newest first, at most 300.
	$limit = gmdate( 'Y-m-d', strtotime( '-24 months' ) );
	$store = array_filter( $store, fn( $r ) => ( $r['date'] ?? '' ) >= $limit );
	uasort( $store, fn( $a, $b ) => strcmp( (string) $b['date'], (string) $a['date'] ) );
	update_option( 'bagus_reviews_store', array_slice( $store, 0, 300, true ), false );
	update_option( 'bagus_reviews_status', $status, false );
	return $status;
}

add_action(
	'init',
	function () {
		if ( ( get_theme_mod( 'bagus_rev_google_key', '' ) || get_theme_mod( 'bagus_rev_ta_key', '' ) ) && ! wp_next_scheduled( 'bagus_reviews_fetch' ) ) {
			wp_schedule_event( time() + 300, 'daily', 'bagus_reviews_fetch' );
		}
	}
);
add_action( 'bagus_reviews_fetch', 'bagus_reviews_refresh' );
add_action( 'switch_theme', fn() => wp_clear_scheduled_hook( 'bagus_reviews_fetch' ) );

/** Homepage: newest positive reviews replace the preset ones once there are enough. */
add_filter(
	'bagus_data',
	function ( $data ) {
		$min   = max( 1, min( 5, (int) get_theme_mod( 'bagus_rev_min_rating', 4 ) ) );
		$max   = max( 3, min( 40, (int) get_theme_mod( 'bagus_rev_max', 20 ) ) );
		$store = array_filter( (array) get_option( 'bagus_reviews_store', array() ), fn( $r ) => (int) ( $r['rating'] ?? 0 ) >= $min && '' !== trim( (string) ( $r['text'] ?? '' ) ) );
		if ( count( $store ) < 3 ) {
			return $data;
		}
		$items = array();
		foreach ( array_slice( $store, 0, $max ) as $r ) {
			$title = $r['title'] ? $r['title'] : wp_trim_words( $r['text'], 8, '…' );
			$items[] = array(
				'title'  => mb_strtoupper( $title ),
				'date'   => $r['date'],
				'author' => $r['author'],
				'text'   => $r['text'],
				'lang'   => $r['lang'],
				'rating' => (int) $r['rating'],
				'source' => $r['source'],
				'url'    => $r['url'],
			);
		}
		$data['reviews']          = (array) ( $data['reviews'] ?? array() );
		$data['reviews']['items'] = $items;
		return $data;
	},
	20
);

/* Customizer → Guest reviews */
add_action(
	'customize_register',
	function ( $wp ) {
		$wp->add_section( 'bagus_reviews', array( 'title' => __( 'Guest reviews (Google & Tripadvisor)', 'bagus' ), 'priority' => 160, 'description' => __( 'Newest positive reviews are fetched once a day with the official APIs and shown on the homepage. Keys stay on this site. Status and “Fetch now”: Tools → Bagus: Reviews.', 'bagus' ) ) );
		$fields = array(
			'bagus_rev_google_place' => array( __( 'Google Place ID', 'bagus' ), 'text', __( 'From the Google Place ID Finder (starts with ChIJ…).', 'bagus' ) ),
			'bagus_rev_google_key'   => array( __( 'Google Places API key', 'bagus' ), 'password', __( 'Google Cloud key with “Places API (New)” enabled; restrict it to this server.', 'bagus' ) ),
			'bagus_rev_ta_location'  => array( __( 'Tripadvisor location ID', 'bagus' ), 'text', __( 'Leave empty to use the number after “-d” in the Tripadvisor link.', 'bagus' ) ),
			'bagus_rev_ta_key'       => array( __( 'Tripadvisor Content API key', 'bagus' ), 'password', __( 'From the Tripadvisor Content API portal; add this domain to the key.', 'bagus' ) ),
			'bagus_rev_min_rating'   => array( __( 'Minimum stars', 'bagus' ), 'number', '' ),
			'bagus_rev_max'          => array( __( 'Reviews shown', 'bagus' ), 'number', '' ),
		);
		foreach ( $fields as $id => $f ) {
			$wp->add_setting( $id, array( 'default' => 'bagus_rev_min_rating' === $id ? 4 : ( 'bagus_rev_max' === $id ? 20 : '' ), 'sanitize_callback' => 'number' === $f[1] ? 'absint' : 'sanitize_text_field' ) );
			$wp->add_control( $id, array( 'label' => $f[0], 'section' => 'bagus_reviews', 'type' => $f[1], 'description' => $f[2], 'input_attrs' => 'number' === $f[1] ? array( 'min' => 1, 'max' => 'bagus_rev_max' === $id ? 40 : 5 ) : array( 'autocomplete' => 'off' ) ) );
		}
	}
);

/* Tools → Bagus: Reviews (status + fetch now) */
add_action(
	'admin_menu',
	function () {
		add_management_page(
			__( 'Bagus: Reviews', 'bagus' ),
			__( 'Bagus: Reviews', 'bagus' ),
			'manage_options',
			'bagus-reviews',
			function () {
				if ( isset( $_POST['bagus_reviews_fetch'] ) && check_admin_referer( 'bagus_reviews' ) ) {
					bagus_reviews_refresh();
				}
				$st    = (array) get_option( 'bagus_reviews_status', array() );
				$store = (array) get_option( 'bagus_reviews_store', array() );
				$by    = array_count_values( array_map( fn( $r ) => $r['source'], $store ) );
				echo '<div class="wrap"><h1>' . esc_html__( 'Bagus: Reviews', 'bagus' ) . '</h1>';
				echo '<p>' . esc_html( sprintf( 'Stored: %d (Google %d, Tripadvisor %d). Last fetch: %s, new: %d.', count( $store ), $by['google'] ?? 0, $by['tripadvisor'] ?? 0, $st['time'] ?? '—', $st['added'] ?? 0 ) ) . '</p>';
				foreach ( (array) ( $st['errors'] ?? array() ) as $e ) {
					echo '<div class="notice notice-error inline"><p>' . esc_html( $e ) . '</p></div>';
				}
				if ( ! get_theme_mod( 'bagus_rev_google_key' ) && ! get_theme_mod( 'bagus_rev_ta_key' ) ) {
					echo '<div class="notice notice-warning inline"><p>' . wp_kses_post( sprintf( __( 'Add the API keys in <a href="%s">Customizer → Guest reviews</a>.', 'bagus' ), esc_url( admin_url( 'customize.php?autofocus[section]=bagus_reviews' ) ) ) ) . '</p></div>';
				}
				echo '<form method="post">';
				wp_nonce_field( 'bagus_reviews' );
				echo '<p><button class="button button-primary" name="bagus_reviews_fetch" value="1">' . esc_html__( 'Fetch now', 'bagus' ) . '</button></p></form>';
				echo '<table class="widefat striped"><thead><tr><th>Date</th><th>Source</th><th>★</th><th>Author</th><th>Review</th></tr></thead><tbody>';
				foreach ( array_slice( $store, 0, 60 ) as $r ) {
					printf( '<tr><td>%s</td><td>%s</td><td>%d</td><td>%s</td><td>%s</td></tr>', esc_html( $r['date'] ), esc_html( $r['source'] ), (int) $r['rating'], esc_html( $r['author'] ), esc_html( wp_trim_words( $r['title'] . ' ' . $r['text'], 24 ) ) );
				}
				echo '</tbody></table></div>';
			}
		);
	}
);
